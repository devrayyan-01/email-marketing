<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Outreach\DnsReadiness;
use App\Outreach\EnrollRecipients;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Models\EmailServiceType;

final class OutreachController extends Controller
{
    public function index(): View
    {
        $workspaceId = Sendportal::currentWorkspaceId();
        $sequences = DB::table('outreach_sequences')->where('workspace_id', $workspaceId)->orderByDesc('id')->get();

        return view('outreach.index', [
            'senders' => DB::table('outreach_senders')->where('workspace_id', $workspaceId)->orderBy('email')->get(),
            'campaignSenders' => DB::table('outreach_campaign_senders')->where('workspace_id', $workspaceId)->pluck('sender_id', 'campaign_id'),
            'sequences' => $sequences,
            'steps' => DB::table('outreach_sequence_steps as step')
                ->join('outreach_sequences as sequence', 'step.sequence_id', '=', 'sequence.id')
                ->join('sendportal_campaigns as campaign', 'step.campaign_id', '=', 'campaign.id')
                ->where('sequence.workspace_id', $workspaceId)
                ->select('step.*', 'campaign.name as campaign_name')->orderBy('step.position')->get()->groupBy('sequence_id'),
            'enrollments' => DB::table('outreach_enrollments')->where('workspace_id', $workspaceId)
                ->select('sequence_id', 'status', DB::raw('count(*) as total'))->groupBy('sequence_id', 'status')->get()->groupBy('sequence_id'),
            'campaigns' => DB::table('sendportal_campaigns')->where('workspace_id', $workspaceId)->whereNotNull('email_service_id')->orderByDesc('id')->get(['id', 'name']),
            'tags' => DB::table('sendportal_tags')->where('workspace_id', $workspaceId)->orderBy('name')->get(['id', 'name']),
            'segments' => DB::table('audience_segments')->where('workspace_id', $workspaceId)->orderBy('name')->get(['id', 'name']),
            'recentEvents' => DB::table('outreach_events as event')->join('sendportal_messages as message', 'message.id', '=', 'event.message_id')
                ->where('event.workspace_id', $workspaceId)->orderByDesc('event.id')->limit(30)
                ->get(['event.event_type', 'event.occurred_at', 'message.recipient_email']),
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
        DB::table('outreach_sequences')->insert([
            'workspace_id' => Sendportal::currentWorkspaceId(), 'name' => $input['name'],
            'active' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('success', 'Sequence created. Add campaign steps, then activate it.');
    }

    public function storeStep(Request $request, int $sequence): RedirectResponse
    {
        $this->ownSequence($sequence);
        $input = $request->validate([
            'campaign_id' => ['required', 'integer'],
            'delay_hours' => ['required', 'integer', 'min:0', 'max:2160'],
        ]);
        if (! DB::table('sendportal_campaigns')->where('id', $input['campaign_id'])
            ->where('workspace_id', Sendportal::currentWorkspaceId())->whereNotNull('email_service_id')->exists()) {
            throw ValidationException::withMessages(['campaign_id' => 'Choose a campaign with an email service in this workspace.']);
        }
        DB::transaction(function () use ($sequence, $input): void {
            DB::table('outreach_sequences')->where('id', $sequence)->lockForUpdate()->first();
            $position = (int) DB::table('outreach_sequence_steps')->where('sequence_id', $sequence)->max('position') + 1;
            DB::table('outreach_sequence_steps')->insert([
                'sequence_id' => $sequence, 'campaign_id' => $input['campaign_id'], 'position' => $position,
                'delay_hours' => $input['delay_hours'], 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Step added. Its delay begins after the previous message is sent.');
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
        $count = $enroller->enroll(Sendportal::currentWorkspaceId(), $sequence, $input);

        return back()->with('success', $count.' eligible contact'.($count === 1 ? '' : 's').' enrolled. The scheduler will queue due steps.');
    }

    public function activate(int $sequence): RedirectResponse
    {
        $this->ownSequence($sequence);
        if (! DB::table('outreach_sequence_steps')->where('sequence_id', $sequence)->exists()) {
            throw ValidationException::withMessages(['sequence' => 'Add at least one step before activation.']);
        }
        DB::table('outreach_sequences')->where('id', $sequence)->update(['active' => true, 'updated_at' => now()]);

        return back()->with('success', 'Sequence activated.');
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
}
