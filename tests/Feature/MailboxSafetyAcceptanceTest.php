<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\MailboxSafety;
use App\Mail\MailboxReadiness;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MailboxSafetyAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_credential_pauses_only_its_workspace_mailbox_without_network_access(): void
    {
        $now = CarbonImmutable::parse('2026-12-21 12:00:00', 'UTC');
        foreach ([17, 18] as $workspace) {
            DB::table('mailbox_connections')->insert([
                'workspace_id' => $workspace, 'email_service_id' => 7, 'provider' => 'gmail',
                'address' => 'sender@example.org', 'label' => 'Sender', 'daily_limit' => 100,
                'minute_limit' => 5, 'credential_expires_at' => $workspace === 17 ? $now->subMinute() : $now->addDay(),
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $this->assertSame('mailbox_paused', app(MailboxSafety::class)->check(17, 7, 'sender@example.org', $now)['reason']);
        $this->assertSame('credential_expired', DB::table('mailbox_connections')->where('workspace_id', 17)->value('pause_reason'));
        $this->assertSame(1, DB::table('mailbox_alerts')->where('workspace_id', 17)->where('kind', 'credential_expired')->count());
        $this->assertNull(app(MailboxSafety::class)->check(18, 7, 'sender@example.org', $now));
        $this->assertNull(DB::table('mailbox_connections')->where('workspace_id', 18)->value('pause_reason'));
    }

    public function test_gradual_limits_and_credential_reminder_are_idempotent(): void
    {
        $now = CarbonImmutable::parse('2026-12-22 12:00:00', 'UTC');
        $safety = app(MailboxSafety::class);
        $mailbox = (object) ['daily_limit' => 100, 'minute_limit' => 12, 'ramp_started_at' => $now->toDateTimeString()];
        $this->assertSame(['daily' => 25, 'minute' => 3], $safety->limits($mailbox, $now));
        $this->assertSame(['daily' => 50, 'minute' => 6], $safety->limits($mailbox, $now->addDays(8)));
        $this->assertSame(['daily' => 100, 'minute' => 12], $safety->limits($mailbox, $now->addDays(15)));

        $id = DB::table('mailbox_connections')->insertGetId([
            'workspace_id' => 23, 'email_service_id' => 8, 'provider' => 'gmail',
            'address' => 'sender@example.org', 'label' => 'Sender', 'daily_limit' => 100,
            'minute_limit' => 12, 'credential_expires_at' => $now->addDays(3),
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $saved = DB::table('mailbox_connections')->where('id', $id)->first();
        $safety->expiry($saved, $now);
        $safety->expiry($saved, $now);
        $this->assertSame(1, DB::table('mailbox_alerts')->where('mailbox_id', $id)->where('kind', 'credential_expiring')->count());
    }

    public function test_offline_readiness_does_not_report_a_connection_as_verified(): void
    {
        $now = CarbonImmutable::parse('2026-12-21 12:00:00', 'UTC');
        DB::table('mailbox_connections')->insert([
            'workspace_id' => 23, 'email_service_id' => 999999, 'provider' => 'custom',
            'address' => 'sender@example.org', 'label' => 'Sender', 'daily_limit' => 100,
            'minute_limit' => 5, 'imap_host' => 'imap.example.org', 'imap_port' => 993,
            'imap_tls' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $mailbox = DB::table('mailbox_connections')->where('workspace_id', 23)->first();
        $status = app(MailboxReadiness::class)->inspect($mailbox);
        $this->assertSame('settings incomplete', $status['smtp']);
        $this->assertSame('settings present', $status['imap']);
        $this->assertSame('not checked', $status['dns']);
    }
}
