<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\MailboxReadiness;
use App\Mail\MailboxSafety;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Models\EmailServiceType;
use Sendportal\Base\Facades\Sendportal;

final class MailboxController extends Controller
{
    public const PROVIDERS = ['gmail' => 'Gmail / Google Workspace', 'microsoft' => 'Microsoft 365',
        'hostinger' => 'Hostinger Email', 'titan' => 'Titan Email',
        'custom' => 'Custom SMTP / IMAP', 'ses' => 'Amazon SES', 'sendgrid' => 'SendGrid',
        'mailgun' => 'Mailgun', 'brevo' => 'Brevo', 'postmark' => 'Postmark'];

    public function domains(): View
    {
        return view('mailboxes.domains', [
            'domainTrends' => app(\App\Mail\DeliverabilityMonitor::class)
                ->trends(Sendportal::currentWorkspaceId(), CarbonImmutable::now('UTC')),
        ]);
    }

    public function index(): View
    {
        $workspace = Sendportal::currentWorkspaceId();
        $mailboxes = DB::table('mailbox_connections')->where('workspace_id', $workspace)->orderBy('address')->orderBy('id')->paginate(50);
        $readiness = $mailboxes->mapWithKeys(fn ($mailbox) => [$mailbox->id => app(MailboxReadiness::class)->inspect($mailbox)]);
        $limits = $mailboxes->mapWithKeys(fn ($mailbox) => [$mailbox->id => app(MailboxSafety::class)->limits($mailbox, CarbonImmutable::now('UTC'))]);
        return view('mailboxes.index', [
            'providers' => self::PROVIDERS,
            'mailboxes' => $mailboxes, 'readiness' => $readiness, 'limits' => $limits,
        ]);
    }

    public function create(): View
    {
        $workspace = Sendportal::currentWorkspaceId();
        return view('mailboxes.create', [
            'providers' => self::PROVIDERS,
            'services' => DB::table('sendportal_email_services')->where('workspace_id', $workspace)
                ->where('type_id', EmailServiceType::SMTP)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'provider' => ['required', 'in:'.implode(',', array_keys(self::PROVIDERS))],
            'email_service_id' => ['required', 'integer'], 'address' => ['required', 'email', 'max:255'],
            'label' => ['required', 'string', 'max:120'], 'daily_limit' => ['required', 'integer', 'min:1', 'max:100000'],
            'minute_limit' => ['required', 'integer', 'min:1', 'max:1000'],
            'credential_expires_at' => ['nullable', 'date'],
            'imap_host' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9.-]+$/'],
            'imap_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'oauth_profile' => ['nullable', 'regex:/^[a-z0-9-]{1,48}$/'],
        ]);
        $workspace = Sendportal::currentWorkspaceId();
        $service = DB::table('sendportal_email_services')->where('id', $data['email_service_id'])
            ->where('workspace_id', $workspace)->where('type_id', EmailServiceType::SMTP)->exists();
        if (!$service) throw ValidationException::withMessages(['email_service_id' => 'Choose a workspace SMTP service.']);
        $address = strtolower(trim($data['address']));
        $existing = DB::table('mailbox_connections')->where('workspace_id', $workspace)
            ->where('email_service_id', $data['email_service_id'])->where('address', $address)->first();
        DB::table('mailbox_connections')->updateOrInsert(
            ['workspace_id' => $workspace, 'email_service_id' => $data['email_service_id'], 'address' => $address],
            ['provider' => $data['provider'], 'label' => $data['label'], 'daily_limit' => $data['daily_limit'],
                'minute_limit' => $data['minute_limit'], 'credential_expires_at' => $data['credential_expires_at'] ?? null,
                'imap_host' => $data['imap_host'] ?? null, 'imap_port' => $data['imap_port'] ?? null,
                'imap_tls' => true, 'oauth_profile' => $data['oauth_profile'] ?? null,
                'ramp_started_at' => $existing?->ramp_started_at ?? now('UTC'),
                'updated_at' => now('UTC'), 'created_at' => $existing?->created_at ?? now('UTC')]
        );
        return redirect()->route('mailboxes.index')->with('success', 'Mailbox settings saved. Connection and delivery remain unverified.');
    }

    public function limits(Request $request, int $mailbox): RedirectResponse
    {
        abort_unless($request->integer('workspace_id') === Sendportal::currentWorkspaceId(), 409);
        $limits = $request->validate([
            'daily_limit' => ['required', 'integer', 'min:1', 'max:100000'],
            'minute_limit' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);
        abort_unless($this->owned($mailbox)->update($limits + ['updated_at' => now('UTC')]), 404);
        return back()->with('mailbox_changed', $mailbox)->with('success', 'Mailbox limits saved. Warm-up and safety holds still apply.');
    }

    public function warmup(Request $request, int $mailbox): RedirectResponse
    {
        abort_unless($request->integer('workspace_id') === Sendportal::currentWorkspaceId(), 409);
        $stop = $request->routeIs('mailboxes.warmup.stop');
        abort_unless($this->owned($mailbox)->update([
            'warmup_stopped' => $stop, 'updated_at' => now('UTC'),
        ]), 404);

        return back()->with('mailbox_changed', $mailbox)->with('success', $stop
            ? 'Warm-up stopped. Earned days still count. Use Pause to stop mailbox delivery.'
            : 'Warm-up started from saved progress. Delivery settings and safety holds are unchanged.');
    }

    public function restart(Request $request, int $mailbox): RedirectResponse
    {
        abort_unless($request->integer('workspace_id') === Sendportal::currentWorkspaceId(), 409);
        abort_unless($this->owned($mailbox)->update([
            'warmup_stopped' => false, 'warmup_days' => 0, 'warmup_last_day' => null,
            'ramp_started_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]), 404);
        return back()->with('mailbox_changed', $mailbox)->with('success', 'Warm-up restarted at 25%. Existing usage and holds still apply.');
    }

    public function pause(Request $request, int $mailbox): RedirectResponse
    {
        abort_unless($request->integer('workspace_id') === Sendportal::currentWorkspaceId(), 409);
        abort_unless($this->owned($mailbox)->exists(), 404);
        $this->owned($mailbox)->whereNull('pause_reason')->update(['pause_reason' => 'manual', 'paused_at' => now('UTC'), 'updated_at' => now('UTC')]);
        return back()->with('mailbox_changed', $mailbox)->with('success', 'Mailbox paused.');
    }

    public function resume(Request $request, int $mailbox): RedirectResponse
    {
        abort_unless($request->integer('workspace_id') === Sendportal::currentWorkspaceId(), 409);
        $row = $this->owned($mailbox)->firstOrFail();
        if ($row->credential_expires_at && now('UTC')->greaterThanOrEqualTo($row->credential_expires_at)) {
            throw ValidationException::withMessages(['mailbox' => 'Update the expired credential before resuming.']);
        }
        $this->owned($mailbox)->update(['pause_reason' => null, 'paused_at' => null, 'updated_at' => now('UTC')]);
        return back()->with('mailbox_changed', $mailbox)->with('success', 'Mailbox safety pause cleared. Verify delivery readiness before sending.');
    }

    private function owned(int $mailbox): \Illuminate\Database\Query\Builder
    {
        return DB::table('mailbox_connections')->where('id', $mailbox)->where('workspace_id', Sendportal::currentWorkspaceId());
    }
}
