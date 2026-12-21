<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Outreach\DnsReadiness;
use App\Outreach\EnrollRecipients;
use App\Outreach\SequenceSchedule;
use App\Support\TableViews;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Models\EmailServiceType;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;

final class OutreachController extends Controller
{
    public function index(): View
    {
        $workspaceId = Sendportal::currentWorkspaceId();
        $tableView = TableViews::active();
        if ($tableView === 'sequences') {
            $sequences = DB::table('outreach_sequences as s')->where('s.workspace_id', $workspaceId)
                ->select('s.id', 's.name', 's.active')
                ->selectSub(DB::table('outreach_sequence_steps')->whereColumn('sequence_id', 's.id')
                    ->selectRaw('count(*)'), 'step_count')
                ->selectSub(DB::table('outreach_enrollments')->whereColumn('sequence_id', 's.id')
                    ->where('workspace_id', $workspaceId)->selectRaw('count(*)'), 'enrollment_count')
                ->orderByDesc('s.id')->get();

            return view('outreach.index', compact('tableView', 'sequences'));
        }
        if ($tableView === 'senders') {
            return view('outreach.index', [
                'tableView' => $tableView,
                'senders' => DB::table('outreach_senders')->where('workspace_id', $workspaceId)->orderBy('email')->get(),
                'campaignSenders' => DB::table('outreach_campaign_senders')->where('workspace_id', $workspaceId)->pluck('sender_id', 'campaign_id'),
                'campaigns' => DB::table('sendportal_campaigns')->where('workspace_id', $workspaceId)
                    ->whereNotNull('email_service_id')->orderByDesc('id')->get(['id', 'name']),
            ]);
        }

        return view('outreach.index', [
            'tableView' => $tableView,
            'recentEvents' => DB::table('outreach_events as event')->join('sendportal_messages as message', 'message.id', '=', 'event.message_id')
                ->where('event.workspace_id', $workspaceId)->where('message.workspace_id', $workspaceId)->orderByDesc('event.id')
                ->paginate(\App\Support\TablePageSize::forRequest(), ['event.id', 'event.message_id', 'event.event_type', 'event.occurred_at', 'message.recipient_email']),
            'dailySent' => (int) DB::table('outreach_daily_usage')->where('usage_date', now('UTC')->format('Y-m-d'))->value('sent_count'),
            'dailyLimit' => (int) config('outreach.daily_limit'),
        ]);
    }

    public function storeSender(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'reply_to' => ['required', 'email', 'max:255'],
            'dkim_selector' => ['nullable', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]{0,79}$/'],
        ]);
        $email = strtolower(trim($input['email']));
        $domain = substr(strrchr($email, '@'), 1);
        DB::table('outreach_senders')->updateOrInsert(
            ['workspace_id' => Sendportal::currentWorkspaceId(), 'email' => $email],
            ['name' => $input['name'], 'reply_to' => strtolower(trim($input['reply_to'])), 'domain' => $domain,
                'dkim_selector' => $input['dkim_selector'] ?? null, 'dns_status' => 'unverified',
                'spf_status' => 'unchecked', 'dkim_status' => 'unchecked', 'dmarc_status' => 'unchecked',
                'dns_checked_at' => null, 'dns_error' => null, 'created_at' => now(), 'updated_at' => now()]
        );

        return back()->with('success', 'Sender profile saved. Verify domain authentication and mailbox ownership with your mail provider before use.');
    }

    public function checkDns(int $sender): RedirectResponse
    {
        $profile = DB::table('outreach_senders')->where('id', $sender)
            ->where('workspace_id', Sendportal::currentWorkspaceId())->first();
        abort_unless($profile, 404);
        $status = app(DnsReadiness::class)->check($profile->domain, $profile->dkim_selector);
        DB::table('outreach_senders')->where('id', $sender)->update([
            'spf_status' => $status['spf'], 'dkim_status' => $status['dkim'],
            'dmarc_status' => $status['dmarc'], 'dns_error' => $status['error'],
            'dns_checked_at' => now('UTC'),
            'dns_status' => $status['spf'] === 'present' && $status['dkim'] === 'present' && in_array($status['dmarc'], ['none', 'quarantine', 'reject'], true)
                ? 'records_present' : 'needs_attention',
            'updated_at' => now('UTC'),
        ]);

        return back()->with('success', 'DNS lookup completed. These checks show TXT record presence; confirm alignment with your mailbox provider.');
    }

    public function bindSender(Request $request): RedirectResponse
    {
        $input = $request->validate(['campaign_id' => ['required', 'integer'], 'sender_id' => ['required', 'integer']]);
        $workspaceId = Sendportal::currentWorkspaceId();
        $sender = DB::table('outreach_senders')->where('id', $input['sender_id'])->where('workspace_id', $workspaceId)->first();
        $campaign = DB::table('sendportal_campaigns as campaign')
            ->join('sendportal_email_services as service', 'campaign.email_service_id', '=', 'service.id')
            ->where('campaign.id', $input['campaign_id'])->where('campaign.workspace_id', $workspaceId)
            ->where('service.workspace_id', $workspaceId)->where('service.type_id', EmailServiceType::SMTP)
            ->select('campaign.id')->first();
        if (! $sender || ! $campaign) {
            throw ValidationException::withMessages(['sender_id' => 'Choose a sender profile and an SMTP campaign in this workspace.']);
        }
        DB::transaction(function () use ($sender, $campaign, $workspaceId): void {
            DB::table('outreach_campaign_senders')->updateOrInsert(
                ['campaign_id' => $campaign->id],
                ['workspace_id' => $workspaceId, 'sender_id' => $sender->id,
                    'created_at' => now(), 'updated_at' => now()]
            );
            DB::table('sendportal_campaigns')->where('id', $campaign->id)->where('workspace_id', $workspaceId)
                ->update(['from_name' => $sender->name, 'from_email' => $sender->email, 'updated_at' => now()]);
        });

        return back()->with('success', 'Sender bound to this SMTP campaign. Actual dispatch uses its From and Reply-To.');
    }

    public function storeSequence(Request $request): RedirectResponse
    {
        $input = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $id = DB::table('outreach_sequences')->insertGetId([
            'workspace_id' => Sendportal::currentWorkspaceId(), 'name' => $input['name'],
            'active' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return redirect()->route('outreach.sequences.show', $id)->with('open_sequence', true);
    }

    public function sequence(int $sequence): View
    {
        $workspace = Sendportal::currentWorkspaceId();
        $record = DB::table('outreach_sequences')->where('workspace_id', $workspace)->find($sequence);
        abort_unless($record, 404);
        $tableView = TableViews::active();
        $columns = ['s.id', 's.position', 's.alternate_campaign_id'];
        if ($tableView === 'steps' || $tableView === 'recipients') {
            array_push($columns, 's.delay_hours', 's.scheduled_at', 's.routing', 'alt.subject as alternate_subject', 'c.subject');
        }
        if ($tableView === 'steps') {
            array_push($columns, 'c.id as campaign_id', 'c.content', 'c.from_name', 'c.from_email');
        }
        $steps = DB::table('outreach_sequence_steps as s')->join('sendportal_campaigns as c', 'c.id', '=', 's.campaign_id')
            ->leftJoin('sendportal_campaigns as alt', fn ($join) => $join
                ->on('alt.id','=','s.alternate_campaign_id')->on('alt.workspace_id','=','c.workspace_id'))
            ->where('s.sequence_id', $sequence)->where('c.workspace_id', $workspace)->orderBy('s.position')
            ->get($columns);
        $data = ['sequence' => $record, 'steps' => $steps, 'tableView' => $tableView];

        if ($tableView === 'steps') {
            $data['usedSteps'] = $record->active ? collect() : DB::table('outreach_sequence_messages')
                ->whereIn('step_id', $steps->pluck('id'))->distinct()->pluck('step_id')->flip();
            $data['campaigns'] = DB::table('sendportal_campaigns')->where('workspace_id', $workspace)
                ->whereNotNull('email_service_id')->orderBy('name')->get(['id','name']);
            $data['services'] = DB::table('sendportal_email_services')->where('workspace_id', $workspace)->orderBy('name')->get(['id','name']);
        } elseif ($tableView === 'recipients') {
            $recipients = DB::table('outreach_enrollments as e')->join('sendportal_subscribers as s','s.id','=','e.subscriber_id')
                ->where('e.workspace_id',$workspace)->where('s.workspace_id',$workspace)->where('e.sequence_id',$sequence)
                ->orderBy('s.email')->select('e.id','e.subscriber_id','s.email','e.status','e.started_at')->paginate(\App\Support\TablePageSize::forRequest(25), ['*'], 'contacts');
            SequenceSchedule::describe($record, $recipients->getCollection(), $steps);
            $data['recipients'] = $recipients;
            $data['tags'] = DB::table('sendportal_tags')->where('workspace_id', $workspace)->orderBy('name')->get(['id','name','purpose']);
            $data['segments'] = DB::table('audience_segments')->where('workspace_id', $workspace)->orderBy('name')->get(['id','name']);
        } elseif ($tableView === 'replies') {
            $data['replies'] = DB::table('outreach_sequence_messages as m')->join('outreach_enrollments as e','e.id','=','m.enrollment_id')
                ->join('outreach_events as r','r.message_id','=','m.message_id')->where('r.workspace_id',$workspace)
                ->where('e.workspace_id',$workspace)->where('e.sequence_id',$sequence)->where('r.event_type','reply')
                ->orderByDesc('r.occurred_at')->select('r.id','r.reply_from','r.reply_subject','r.occurred_at')->paginate(\App\Support\TablePageSize::forRequest(25), ['*'], 'responses');
        } elseif ($tableView === 'performance') {
            $data['results'] = DB::table('outreach_sequence_messages as x')
                ->join('outreach_enrollments as e','e.id','=','x.enrollment_id')
                ->join('sendportal_messages as m','m.id','=','x.message_id')
                ->where('e.sequence_id',$sequence)->where('e.workspace_id',$workspace)->where('m.workspace_id',$workspace)
                ->groupBy('x.step_id','x.variant')->select('x.step_id','x.variant')
                ->selectRaw("count(m.sent_at) as sent, count(m.delivered_at) as delivered, count(m.opened_at) as opened, count(m.clicked_at) as clicked,
                    count(case when exists (select 1 from audience_consents a where a.workspace_id=m.workspace_id
                        and a.source_message_id=m.id and a.subscriber_id=m.subscriber_id
                        and a.status='confirmed' and a.confirmed_at is not null) then 1 end) as signups,
                    count(case when exists (select 1 from outreach_events v where v.workspace_id=m.workspace_id and v.message_id=m.id and v.event_type='conversion') then 1 end) as converted")
                ->get()->groupBy('step_id');
        }

        return view('outreach.sequence', $data);
    }

    public function storeStep(Request $request, int $sequence): RedirectResponse
    {
        $this->ownSequence($sequence);
        $compose = $request->input('mode') === 'compose';
        $input = $request->validate([
            'campaign_id' => [$compose ? 'nullable' : 'required', 'integer'],
            'timing_mode' => ['nullable', 'in:delay,fixed'],
            'delay_hours' => ['required_unless:timing_mode,fixed', 'nullable', 'integer', 'min:0', 'max:2160'],
            'scheduled_at' => ['required_if:timing_mode,fixed', 'nullable', 'date_format:Y-m-d\\TH:i'],
        ] + ($compose ? [
            'subject'=>['required','string','max:255'], 'body'=>['required','string','max:100000'],
            'link_url'=>['nullable','url:http,https','max:2048'], 'link_label'=>['nullable','required_with:link_url','string','max:150'],
            'from_name'=>['required','string','max:120'], 'from_email'=>['required','email','max:254'],
            'email_service_id'=>['required','integer'],
        ] : []));
        $scheduledAt = $this->fixedUtcTime($input);
        if ($compose && !DB::table('sendportal_email_services')->where('workspace_id',Sendportal::currentWorkspaceId())->where('id',$input['email_service_id'])->exists()) {
            throw ValidationException::withMessages(['email_service_id' => 'Choose an email service in this workspace.']);
        }
        if (!$compose && ! DB::table('sendportal_campaigns')->where('id', $input['campaign_id'])
            ->where('workspace_id', Sendportal::currentWorkspaceId())->whereNotNull('email_service_id')->exists()) {
            throw ValidationException::withMessages(['campaign_id' => 'Choose a campaign with an email service in this workspace.']);
        }
        DB::transaction(function () use ($sequence, $input, $compose, $scheduledAt): void {
            DB::table('outreach_sequences')->where('id', $sequence)->lockForUpdate()->first();
            $position = (int) DB::table('outreach_sequence_steps')->where('sequence_id', $sequence)->max('position') + 1;
            if ($compose) {
                $cta = empty($input['link_url']) ? '' : '<p><a href="'.e($input['link_url']).'">'.e($input['link_label']).'</a></p>';
                $tracking = (int) DB::table('sendportal_email_services')->where('id',$input['email_service_id'])->value('type_id') !== EmailServiceType::SMTP;
                $campaign = new Campaign();
                $campaign->fill([
                    'workspace_id'=>Sendportal::currentWorkspaceId(), 'name'=>$input['subject'], 'subject'=>$input['subject'],
                    'content'=>'<p>'.nl2br(e($input['body'])).'</p>'.$cta.'<p><a href="{{unsubscribe_url}}">Unsubscribe</a></p>',
                    'from_name'=>$input['from_name'], 'from_email'=>$input['from_email'], 'email_service_id'=>$input['email_service_id'],
                    'status_id'=>CampaignStatus::STATUS_DRAFT, 'send_to_all'=>false, 'save_as_draft'=>true,
                    'is_open_tracking'=>$tracking, 'is_click_tracking'=>$tracking,
                ]);
                $campaign->save();
                $input['campaign_id'] = $campaign->id;
            }
            DB::table('outreach_sequence_steps')->insert([
                'sequence_id' => $sequence, 'campaign_id' => $input['campaign_id'], 'position' => $position,
                'delay_hours' => $input['delay_hours'] ?? 0, 'scheduled_at' => $scheduledAt,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Step added.');
    }

    public function enrollList(Request $request, EnrollRecipients $enroller): RedirectResponse
    {
        $data = $request->validate(['sequence_id'=>['required','integer','min:1'], 'tag_id'=>['required','integer','min:1']]);
        $count = $enroller->enroll(Sendportal::currentWorkspaceId(), (int) $data['sequence_id'], ['tag_id'=>$data['tag_id']]);

        return redirect()->route('outreach.sequences.show', [$data['sequence_id'], 'view'=>'recipients'])
            ->with('success', $count.' leads enrolled.');
    }

    public function enroll(Request $request, int $sequence, EnrollRecipients $enroller): RedirectResponse
    {
        $this->ownSequence($sequence);
        $input = $request->validate([
            'subscriber_id' => ['nullable', 'integer', 'min:1'],
            'email' => ['nullable', 'email', 'max:254'],
            'tag_id' => ['nullable', 'integer', 'min:1'],
            'segment_id' => ['nullable', 'integer', 'min:1'],
        ]);
        if ($request->input('target_kind') === 'outreach' &&
            (!$request->filled('segment_id') || $request->hasAny(['lead_ids','all_matches','filter_tags','filter_lists']))) {
            $input['picker'] = $request->all();
        }
        $count = $enroller->enroll(Sendportal::currentWorkspaceId(), $sequence, $input);

        return back()->with('success', $count.' eligible contact'.($count === 1 ? '' : 's').' enrolled. The scheduler will queue due steps.');
    }

    public function routing(Request $request, int $sequence, int $step): RedirectResponse
    {
        $this->ownSequence($sequence);
        $data = $request->validate([
            'timing_mode'=>['nullable','in:delay,fixed'],
            'delay_hours'=>['required_if:timing_mode,delay','nullable','integer','min:0','max:2160'],
            'scheduled_at'=>['required_if:timing_mode,fixed','nullable','date_format:Y-m-d\\TH:i'],
            'routing'=>['required','in:standard,split,opened,clicked,converted'],
            'alternate_campaign_id'=>['required_unless:routing,standard','nullable','integer'],
        ]);
        $scheduledAt = $this->fixedUtcTime($data);
        DB::transaction(function () use ($sequence,$step,$data,$scheduledAt) {
            $parent = DB::table('outreach_sequences')->where('workspace_id', Sendportal::currentWorkspaceId())
                ->lockForUpdate()->find($sequence);
            abort_unless($parent, 404);
            $row = DB::table('outreach_sequence_steps')->where('sequence_id',$sequence)->lockForUpdate()->find($step);
            abort_unless($row, 404);
            if ($parent->active || DB::table('outreach_sequence_messages')->where('step_id',$step)->exists()) {
                throw ValidationException::withMessages(['routing'=>'Configure routing before this step runs, while the sequence is paused.']);
            }
            if ($row->position == 1 && !in_array($data['routing'],['standard','split'],true)) {
                throw ValidationException::withMessages(['routing'=>'Engagement rules need a previous message.']);
            }
            $alternate = $data['routing'] === 'standard' ? null : $data['alternate_campaign_id'];
            if ($alternate !== null && ((int)$alternate === (int)$row->campaign_id ||
                !Campaign::where('workspace_id',Sendportal::currentWorkspaceId())->whereNotNull('email_service_id')
                    ->whereNotNull('subject')->whereNotNull('content')->whereNotNull('from_email')->whereKey($alternate)->exists())) {
                throw ValidationException::withMessages(['alternate_campaign_id'=>'Choose a different, complete email in this workspace.']);
            }
            DB::table('outreach_sequence_steps')->where('id',$step)->update([
                'routing' => $data['routing'], 'alternate_campaign_id' => $alternate,
                'delay_hours' => $data['delay_hours'] ?? $row->delay_hours,
                'scheduled_at' => array_key_exists('timing_mode', $data) ? $scheduledAt : $row->scheduled_at,
                'updated_at' => now(),
            ]);
        });
        return back()->with('success','Timing and delivery rule saved.');
    }

    public function autoAudience(Request $request, int $sequence): RedirectResponse
    {
        $this->ownSequence($sequence);
        $source = $request->validate(['source'=>['nullable','regex:/^(tag_id|segment_id):[1-9][0-9]*$/']])['source'] ?? '';
        [$type,$id] = $source ? explode(':',$source) : [null,null];
        if ($type && !DB::table($type === 'tag_id' ? 'sendportal_tags' : 'audience_segments')
            ->where('workspace_id',Sendportal::currentWorkspaceId())->where('id',$id)->exists()) {
            throw ValidationException::withMessages(['source'=>'Choose a list or segment in this workspace.']);
        }
        DB::table('outreach_sequences')->where('id',$sequence)->where('workspace_id',Sendportal::currentWorkspaceId())
            ->update(['audience_source_type'=>$type,'audience_source_id'=>$id,'updated_at'=>now()]);
        return back()->with('success','Automatic enrollment updated.');
    }

    public function activate(int $sequence): RedirectResponse
    {
        $this->ownSequence($sequence);
        if (! DB::table('outreach_sequence_steps')->where('sequence_id', $sequence)->exists()) {
            throw ValidationException::withMessages(['sequence' => 'Add at least one step before activation.']);
        }
        DB::transaction(function () use ($sequence): void {
            $workspace = Sendportal::currentWorkspaceId();
            $changed = DB::table('outreach_sequences')->where('workspace_id', $workspace)
                ->where('id', $sequence)->where('active', false)->update(['active' => true, 'updated_at' => now()]);
            if (!$changed) return;

            // A worker may have consumed the original job while this sequence was paused.
            $pending = DB::table('outreach_sequence_messages as mapping')
                ->join('outreach_enrollments as enrollment', 'mapping.enrollment_id', '=', 'enrollment.id')
                ->join('sendportal_messages as message', 'message.id', '=', 'mapping.message_id')
                ->where('enrollment.workspace_id', $workspace)->where('message.workspace_id', $workspace)
                ->where('enrollment.sequence_id', $sequence)->where('enrollment.status', 'active')
                ->whereNull('message.sent_at')->select('message.id');
            $now = now('UTC');
            $pending->chunkById(500, static function ($messages) use ($now): void {
                DB::table('outreach_deferred_messages')->insertOrIgnore($messages->map(static fn ($message) => [
                    'message_id' => $message->id, 'reason' => 'resumed', 'retry_at' => $now,
                    'created_at' => $now, 'updated_at' => $now,
                ])->all());
            }, 'message.id', 'id');
        }, 3);

        return back()->with('success', 'Sequence activated.');
    }

    public function status(Request $request, int $sequence): RedirectResponse
    {
        $status = $request->validate(['status'=>['required','in:active,paused']])['status'];
        return $status === 'active' ? $this->activate($sequence) : $this->pause($sequence);
    }

    public function pause(int $sequence): RedirectResponse
    {
        $this->ownSequence($sequence);
        DB::table('outreach_sequences')->where('id', $sequence)->update(['active' => false, 'updated_at' => now()]);

        return back()->with('success', 'Sequence paused.');
    }

    private function ownSequence(int $id): void
    {
        abort_unless(DB::table('outreach_sequences')->where('id', $id)
            ->where('workspace_id', Sendportal::currentWorkspaceId())->exists(), 404);
    }

    private function fixedUtcTime(array $input): ?string
    {
        if (($input['timing_mode'] ?? 'delay') !== 'fixed') {
            return null;
        }
        $time = CarbonImmutable::createFromFormat('!Y-m-d\\TH:i', $input['scheduled_at'], 'UTC');
        if (!$time || $time->lessThanOrEqualTo(CarbonImmutable::now('UTC'))) {
            throw ValidationException::withMessages(['scheduled_at' => 'Choose a future date and time in UTC.']);
        }
        return $time->format('Y-m-d H:i:s');
    }
}
