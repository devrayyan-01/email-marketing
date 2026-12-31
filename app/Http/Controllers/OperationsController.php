<?php

namespace App\Http\Controllers;

use App\Mail\SendControl;
use Sendportal\Base\Models\Campaign;
use App\Mail\MailboxSafety;
use Carbon\CarbonImmutable;
use App\Services\CampaignWorkbench;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Facades\Sendportal;

final class OperationsController
{
    public function index(Request $request)
    {
        return $this->queue($request);
    }

    public function campaign(Request $request, int $id)
    {
        abort_unless(AutomationController::allowed($request->user()), 403);
        $campaign = Campaign::where('workspace_id', Sendportal::currentWorkspaceId())->findOrFail($id);
        return $this->queue($request, $campaign);
    }

    public function pauseCampaign(Request $request, int $id)
    {
        return $this->setCampaignPause($request, $id, true);
    }

    public function resumeCampaign(Request $request, int $id)
    {
        return $this->setCampaignPause($request, $id, false);
    }

    private function setCampaignPause(Request $request, int $id, bool $pause)
    {
        abort_unless(AutomationController::allowed($request->user()), 403);
        $workspace = Sendportal::currentWorkspaceId();
        abort_unless($request->integer('workspace_id') === $workspace, 409);
        DB::transaction(function () use ($workspace, $id, $pause) {
            Campaign::where('workspace_id', $workspace)->lockForUpdate()->findOrFail($id);
            $scope = ['workspace_id'=>$workspace, 'campaign_id'=>$id];
            if ($pause) {
                DB::table('campaign_send_pauses')->insertOrIgnore($scope + ['paused_at'=>now('UTC')]);
                return;
            }
            DB::table('campaign_send_pauses')->where($scope)->delete();
            // Wake only this campaign's holds. The dispatcher rechecks every other limit.
            DB::table('outreach_deferred_messages')->where('reason', 'campaign_paused')
                ->whereIn('message_id', DB::table('sendportal_messages')->where('workspace_id', $workspace)
                    ->where('source_type', Campaign::class)->where('source_id', $id)
                    ->whereNull('sent_at')->select('id'))
                ->update(['retry_at'=>now('UTC'), 'updated_at'=>now('UTC')]);
        });
        return back()->with('success', $pause
            ? 'Campaign paused. Emails already being submitted may finish.'
            : 'Campaign pause cleared. Queued emails still need to pass all sending checks.');
    }

    private function queue(Request $request, ?Campaign $campaign = null)
    {
        $workspace = Sendportal::currentWorkspaceId();
        $settings = DB::table('workspace_send_controls')->where('workspace_id',$workspace)->first();
        $states = ['queued'=>'Queued','scheduled'=>'Scheduled','held'=>'On hold','failed'=>'Needs review','sent'=>'Sent','delivered'=>'Delivered','bounced'=>'Bounced'];
        $state = $request->validate(['state'=>'nullable|in:'.implode(',',array_keys($states))])['state'] ?? 'queued';
        $base = DB::table('sendportal_messages as m')->where('m.workspace_id',$workspace)
            ->leftJoin('outreach_deferred_messages as d','d.message_id','m.id')
            ->leftJoin('marketing_incidents as i','i.message_id','m.id')
            ->leftJoin('smtp_handoffs as h','h.message_id','m.id')
            ->where(fn($q)=>$q->whereNotNull('m.sent_at')->orWhereNotNull('m.queued_at')
                ->orWhereNotNull('i.message_id')->orWhereNotNull('h.message_id')->orWhereNotNull('d.message_id'))
            ->select('m.id','m.recipient_email','m.subject','m.sent_at','m.queued_at','m.delivered_at','m.bounced_at',
                'd.retry_at','d.reason as hold','i.reason','i.retryable','h.attempt')
            ->selectRaw("case when m.bounced_at is not null then 'bounced'
                when m.delivered_at is not null then 'delivered' when m.sent_at is not null then 'sent'
                when h.attempt is not null then 'failed' when d.reason is not null then 'held'
                when i.reason is not null then 'failed' else 'queued' end as state");
        $scheduled = CampaignWorkbench::scheduled($workspace);
        $sender = null;
        if (!$campaign && $request->filled('mailbox')) {
            $sender = DB::table('mailbox_connections')->where('workspace_id', $workspace)
                ->where('id', $request->integer('mailbox'))->firstOrFail(['id', 'address']);
            $base->whereRaw('lower(m.from_email) = ?', [strtolower($sender->address)]);
            // Sender overrides are resolved at handoff. Scheduled campaigns have no message yet.
            unset($states['scheduled']);
            if ($state === 'scheduled') $state = 'queued';
        }
        if ($campaign) {
            $base->where('m.source_type', Campaign::class)->where('m.source_id', $campaign->id);
            $scheduled->whereKey($campaign->id);
        }
        $messages = DB::query()->fromSub($base,'mail');
        $counts = (clone $messages)->selectRaw('state,count(*) as amount')->groupBy('state')->pluck('amount','state');
        if (!$sender) $counts['scheduled'] = (clone $scheduled)->count();
        $items = ($state === 'scheduled' ? $scheduled->orderBy('scheduled_at')->select(['id','name','subject','scheduled_at'])
            : $messages->where('state',$state)->orderByDesc('id'))->paginate(100)->withQueryString();
        if ($campaign) {
            $pause = DB::table('campaign_send_pauses')->where('workspace_id', $workspace)
                ->where('campaign_id', $campaign->id)->first();
            return view('operations.index', compact('campaign','pause','settings','states','state','counts','items'));
        }
        $sending = CampaignWorkbench::active($workspace)->count();
        $mailboxes = DB::table('mailbox_connections')->where('workspace_id', $workspace)
            ->orderBy('address')->orderBy('id')->get(['id','address','label','email_service_id',
                'pause_reason','daily_limit','minute_limit','warmup_days','warmup_last_day','warmup_stopped','workspace_id']);
        $mailbox = $sender ? $mailboxes->firstWhere('id', $sender->id) : $mailboxes->first();
        $limits = $mailbox ? app(MailboxSafety::class)->limits($mailbox, CarbonImmutable::now('UTC')) : null;
        return view('operations.index',compact('settings','states','state','counts','items','sending','mailboxes','mailbox','limits','sender'));
    }

    public function stop(Request $request) { return $this->pause($request, true); }
    public function resume(Request $request) { return $this->pause($request, false); }

    private function pause(Request $request, bool $paused)
    {
        $workspace = Sendportal::currentWorkspaceId();
        abort_unless($request->integer('workspace_id') === $workspace, 409);
        DB::transaction(function () use ($workspace,$paused) {
            DB::table('workspace_send_controls')->upsert([['workspace_id'=>$workspace,'paused'=>$paused,
                'updated_at'=>now('UTC')]],['workspace_id'],['paused','updated_at']);
            if (!$paused) {
                DB::table('outreach_deferred_messages')->where('reason','workspace_paused')
                    ->whereIn('message_id',DB::table('sendportal_messages')->where('workspace_id',$workspace)->select('id'))
                    ->update(['retry_at'=>now('UTC')]);
            }
        });
        return back()->with('success',$paused ? 'New sends stopped. In-flight submissions can finish.' : 'Stop released. Delivery policy and limits still apply.');
    }

    public function frequency(Request $request)
    {
        abort_unless($request->integer('workspace_id') === Sendportal::currentWorkspaceId(), 409);
        $limit = $request->validate(['cap'=>'nullable|integer|min:1|max:500'])['cap'] ?? null;
        DB::table('workspace_send_controls')->upsert([['workspace_id'=>Sendportal::currentWorkspaceId(),
            'daily_cap'=>$limit,'updated_at'=>now('UTC')]],['workspace_id'],['daily_cap','updated_at']);
        return back()->with('success','Contact limit saved.');
    }

    public function retry(int $id)
    {
        $workspace = Sendportal::currentWorkspaceId();
        DB::transaction(function () use ($id,$workspace) {
            $message = DB::table('sendportal_messages')->where('workspace_id',$workspace)->where('id',$id)->lockForUpdate()->first();
            abort_unless($message,404);
            $incident = DB::table('marketing_incidents')->where('workspace_id',$workspace)->where('message_id',$id)
                ->where('retryable',true)->lockForUpdate()->first();
            if (!$incident || !$message->queued_at || $message->sent_at || SendControl::paused($workspace)
                || DB::table('smtp_handoffs')->where('message_id',$id)->exists()
                || DB::table('outreach_deferred_messages')->where('message_id',$id)->exists()) {
                throw ValidationException::withMessages(['retry'=>'Retry blocked. Check the current message and submission state.']);
            }
            DB::table('outreach_deferred_messages')->insert(['message_id'=>$id,'retry_at'=>now('UTC'),
                'reason'=>'operator_retry','created_at'=>now('UTC'),'updated_at'=>now('UTC')]);
            DB::table('marketing_incidents')->where('message_id',$id)->update(['retryable'=>false]);
        });
        return back()->with('success','Retry queued for the next eligibility check.');
    }

    public function audit()
    {
        $items = DB::table('marketing_audit as a')->leftJoin('users as u','u.id','a.user_id')
            ->where('a.workspace_id',Sendportal::currentWorkspaceId())->orderByDesc('a.id')
            ->paginate(100,['a.*','u.name as actor']);
        return view('operations.audit',compact('items'));
    }

    public function health()
    {
        $checks = ['Database'=>DB::selectOne('select 1 as ok')->ok ? 'Connected' : 'Unavailable'];
        try {
            $key = 'marketing.health.'.bin2hex(random_bytes(8));
            Cache::put($key,'ok',15);
            $checks['Cache'] = Cache::pull($key)==='ok' ? 'Read and write passed' : 'Check storage';
            foreach (['worker','scheduler'] as $process) {
                $at = Cache::get('marketing.'.$process);
                $checks[ucfirst($process)] = $at ? (time()-$at).' seconds since heartbeat' : 'No recent heartbeat';
            }
        } catch (\Throwable) { $checks['Cache'] = 'Unavailable'; }
        $checks['Queue'] = DB::table('jobs')->count().' jobs across the server';
        $checks['Failed jobs'] = DB::table('failed_jobs')->count().' across the server';
        $checks['App storage'] = number_format(disk_free_space(storage_path())/1073741824,1).' GB free';
        foreach (DB::table('mailbox_connections')->where('workspace_id',Sendportal::currentWorkspaceId())->get() as $mailbox) {
            $checks['Mailbox · '.$mailbox->address.' #'.$mailbox->id] = $mailbox->pause_reason ?: 'No active hold';
        }
        return view('operations.health',compact('checks'));
    }
}
