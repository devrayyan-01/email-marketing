<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\MailboxSafety;
use App\Mail\MailboxReadiness;
use App\Mail\DeliveryPolicy;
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
        $mailbox = (object) ['daily_limit' => 100, 'minute_limit' => 12, 'ramp_started_at' => $now->toDateTimeString(),
            'warmup_days' => 0, 'warmup_last_day' => null];
        $this->assertSame(['daily' => 25, 'minute' => 3], $safety->limits($mailbox, $now));
        $this->assertSame(['daily' => 25, 'minute' => 3], $safety->limits($mailbox, $now->addDays(60)));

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

    public function test_only_completed_active_days_advance_the_correct_mailbox(): void
    {
        [$workspace, $owner] = $this->createUserAndWorkspace();
        $now = CarbonImmutable::parse('2026-12-01 12:00:00', 'UTC');
        $safety = app(MailboxSafety::class);
        foreach ([7, 8] as $service) {
            DB::table('mailbox_connections')->insert([
                'workspace_id' => $workspace->id, 'email_service_id' => $service, 'provider' => 'custom',
                'address' => 'sender@example.org', 'label' => 'Sender', 'daily_limit' => 100, 'minute_limit' => 12,
                'ramp_started_at' => $now,
            ]);
        }
        $mailbox = fn ($service = 7) => DB::table('mailbox_connections')->where('email_service_id', $service)->sole();
        $sent = fn ($at) => $safety->recordSubmission($workspace->id, 7, 'Sender@example.org', $at);
        $sent($now);
        config(['delivery.external' => true]);
        DB::table('workspaces')->where('id', $workspace->id)->update(['delivery_mode' => 'pilot']);
        $sent($now);
        $this->assertSame(0, $mailbox()->warmup_days);
        DB::table('workspaces')->where('id', $workspace->id)->update(['delivery_mode' => 'live']);
        for ($day = 1; $day <= 14; $day++) {
            $at = $now->addDays($day * 2);
            $sent($at);
            $sent($at->addMinutes(5));
            $this->assertSame($day, $mailbox()->warmup_days);
            $this->assertSame($day <= 7 ? 25 : 50, $safety->limits($mailbox(), $at)['daily']);
        }
        $this->assertSame(['daily' => 100, 'minute' => 12], $safety->limits($mailbox(), $at->addDay()));
        $this->assertSame(0, $mailbox(8)->warmup_days);
        $this->assertSame(14, $safety->progress($mailbox(), $at->addDay())['completed']);
    }

    public function test_stopping_warmup_freezes_new_credits_and_starting_keeps_existing_limits_and_holds(): void
    {
        [$workspace, $owner] = $this->createUserAndWorkspace();
        $id = DB::table('mailbox_connections')->insertGetId([
            'workspace_id' => $workspace->id, 'email_service_id' => 7, 'provider' => 'custom',
            'address' => 'sender@example.org', 'label' => 'Sender', 'daily_limit' => 100, 'minute_limit' => 12,
            'warmup_days' => 8, 'warmup_last_day' => '2026-10-09',
        ]);
        $get = fn () => DB::table('mailbox_connections')->find($id);
        $payload = ['workspace_id' => $workspace->id];
        $stop = route('mailboxes.warmup.stop', $id);
        $start = route('mailboxes.warmup.start', $id);
        [, $other] = $this->createUserAndWorkspace();
        $this->actingAs($other)->post($stop, ['workspace_id' => $other->currentWorkspaceId()])->assertNotFound();
        $this->actingAs($owner)->post($stop, [])->assertStatus(409);
        $this->post($stop, $payload)->assertRedirect();
        $this->get(route('mailboxes.index'))->assertOk()->assertSee('Start warm-up')->assertSee('8 of 14');
        $this->get(route('sendportal.email_services.operations.index'))->assertOk()->assertSee('Start warm-up');
        config(['delivery.external' => true]);
        DB::table('workspaces')->where('id', $workspace->id)->update(['delivery_mode' => 'live']);
        $safety = app(MailboxSafety::class);
        $day = CarbonImmutable::parse('2026-10-11 12:00 UTC');
        $credit = fn () => $safety->recordSubmission($workspace->id, 7, 'sender@example.org', $day);
        $credit();
        $this->assertSame(8, $get()->warmup_days);
        $this->assertSame(['daily' => 50, 'minute' => 6], $safety->limits($get(), $day));
        DB::table('mailbox_connections')->where('id', $id)->update(['pause_reason' => 'manual']);
        $this->post($start, $payload)->assertRedirect();
        $credit();
        $this->assertSame('manual', $get()->pause_reason);
        $this->assertSame(8, $get()->warmup_days);
        DB::table('mailbox_connections')->where('id', $id)->update(['pause_reason' => null]);
        $credit();
        $this->post($stop, $payload)->assertRedirect();
        $this->post($start, $payload)->assertRedirect();
        $credit();
        $this->assertSame(9, $get()->warmup_days);
        $this->get(route('mailboxes.index'))->assertOk()->assertSee('Stop warm-up');
    }

    public function test_campaign_permissions_never_grant_mailbox_control(): void
    {
        [$workspace] = $this->createUserAndWorkspace();
        $scope = ['workspace_id' => $workspace->id];
        $id = DB::table('mailbox_connections')->insertGetId($scope + [
            'email_service_id' => 7, 'provider' => 'custom', 'address' => 'sender@example.org',
            'label' => 'Sender', 'warmup_days' => 8,
        ]);
        foreach ([['member', false], ['member', true], ['reviewer', false]] as [$role, $manager]) {
            $user = \App\Models\User::factory()->create([
                'current_workspace_id' => $workspace->id, 'email_verified_at' => now(),
            ]);
            DB::table('workspace_users')->insert($scope + [
                'user_id' => $user->id, 'role' => $role, 'automation_manager' => $manager,
            ]);
            $this->actingAs($user);
            foreach (['warmup.stop', 'warmup.start', 'restart'] as $action) {
                // The reviewer policy rejects writes before the owner-only route guard.
                $this->post(route('mailboxes.'.$action, $id), $scope)->assertStatus($role === 'reviewer' ? 403 : 404);
            }
        }
        $this->assertSame(8, DB::table('mailbox_connections')->find($id)->warmup_days);
    }

    public function test_restart_is_workspace_scoped_and_preserves_a_safety_pause(): void
    {
        [$workspace, $owner] = $this->createUserAndWorkspace();
        $id = DB::table('mailbox_connections')->insertGetId([
            'workspace_id' => $workspace->id, 'email_service_id' => 7, 'provider' => 'custom',
            'address' => 'sender@example.org', 'label' => 'Sender', 'daily_limit' => 100, 'minute_limit' => 12,
            'warmup_days' => 9, 'warmup_last_day' => '2026-10-09', 'pause_reason' => 'feedback_threshold',
        ]);
        $url = route('mailboxes.restart', $id);
        [, $otherOwner] = $this->createUserAndWorkspace();
        $this->actingAs($otherOwner)->post($url, ['workspace_id' => $otherOwner->currentWorkspaceId()])->assertNotFound();
        $this->actingAs($owner)->post($url, ['workspace_id' => $workspace->id])->assertRedirect();
        $row = DB::table('mailbox_connections')->find($id);
        $this->assertSame(0, $row->warmup_days);
        $this->assertNull($row->warmup_last_day);
        $this->assertSame('feedback_threshold', $row->pause_reason);
        $this->get(route('mailboxes.index'))->assertOk()->assertSee('Restart warm-up')->assertSee('25%');
    }

    public function test_owner_can_control_limits_without_clearing_the_stop_or_changing_progress(): void
    {
        [$workspace, $owner] = $this->createUserAndWorkspace();
        $id = DB::table('mailbox_connections')->insertGetId([
            'workspace_id' => $workspace->id, 'email_service_id' => 7, 'provider' => 'custom',
            'address' => 'sender@example.org', 'label' => 'Sender', 'daily_limit' => 100, 'minute_limit' => 12,
            'warmup_days' => 9, 'warmup_last_day' => '2026-10-09', 'pause_reason' => 'manual',
        ]);
        $this->actingAs($owner)->get('/operations')->assertOk()->assertSee('External sending off')
            ->assertSee('sender@example.org')->assertSee('Restart warm-up')->assertSee('Save limits');
        $url = route('mailboxes.limits', $id);
        $payload = ['daily_limit' => 80, 'minute_limit' => 8, 'workspace_id' => $workspace->id];
        $this->post($url, ['workspace_id' => $workspace->id + 1] + $payload)->assertStatus(409);
        $this->post($url, ['minute_limit' => 0] + $payload)->assertSessionHasErrors('minute_limit');
        $this->post($url, $payload)->assertRedirect();
        $row = DB::table('mailbox_connections')->find($id);
        $this->assertSame('manual', $row->pause_reason);
        $this->assertSame(9, $row->warmup_days);
        $this->assertSame(['daily' => 40, 'minute' => 4], app(MailboxSafety::class)->limits(
            $row, CarbonImmutable::parse('2026-10-10', 'UTC')));
        $this->post(route('delivery.mode'), ['mode' => 'live', 'workspace_id' => $workspace->id])->assertForbidden();
    }

    public function test_mailbox_panel_stays_open_and_rejects_a_stale_resume(): void
    {
        [$workspace, $owner] = $this->createUserAndWorkspace();
        $id = DB::table('mailbox_connections')->insertGetId([
            'workspace_id' => $workspace->id, 'email_service_id' => 7, 'provider' => 'custom',
            'address' => 'sender@example.org', 'label' => 'Sender',
        ]);
        $this->actingAs($owner)->from('/operations')
            ->post(route('mailboxes.pause', $id), ['workspace_id' => $workspace->id])
            ->assertRedirect('/operations')->assertSessionHas('mailbox_changed', $id);
        $this->post(route('mailboxes.resume', $id), ['workspace_id' => $workspace->id + 1])->assertStatus(409);
        $this->assertDatabaseHas('mailbox_connections', ['id' => $id, 'pause_reason' => 'manual']);
    }

    public function test_emergency_stop_and_frequency_are_bound_to_the_selected_workspace(): void
    {
        [$workspace, $owner] = $this->createUserAndWorkspace();
        $this->actingAs($owner);
        $data = ['workspace_id' => $workspace->id];
        $this->post('/operations/stop', $data)->assertRedirect();
        $this->post('/operations/frequency', $data + ['cap' => 2])->assertRedirect();
        $this->post('/operations/resume', ['workspace_id' => $workspace->id + 1])->assertStatus(409);
        $this->assertDatabaseHas('workspace_send_controls', $data + ['paused' => true, 'daily_cap' => 2]);
        $this->post('/operations/resume', $data)->assertRedirect();
        $this->assertDatabaseHas('workspace_send_controls', $data + ['paused' => false, 'daily_cap' => 2]);
    }

    public function test_mode_explanations_follow_the_actual_server_policy(): void
    {
        $rules = ['mode' => 'live', 'workspaces' => [7 => ['endpoints' => ['mail.example.test:587'],
            'from' => ['sender@example.test']]], 'pilot' => ['test@example.test']];
        $policy = new DeliveryPolicy($rules);
        $this->assertTrue($policy->permitsMode(7, 'pilot'));
        $this->assertFalse($policy->permitsMode(7, 'live'));
        $this->assertStringContainsString('authentication', $policy->modeBlocker(7, 'live'));
        $verified = new DeliveryPolicy($rules + ['authentication_verified' => true, 'feedback_verified' => true]);
        $this->assertTrue($verified->permitsMode(7, 'live'));
        $this->assertFalse($verified->permitsMode(8, 'live'));
        $this->assertTrue($verified->permitsMode(8, 'disabled'));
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
