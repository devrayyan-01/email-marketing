<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Automation\Engine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class AutomationControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_resuming_one_lead_only_retries_their_pending_message(): void
    {
        [$workspace, $owner] = $this->createUserAndWorkspace();
        $flow = DB::table('automations')->insertGetId([
            'workspace_id' => $workspace->id, 'name' => 'Reminder', 'active' => true, 'definition' => '[]',
        ]);
        foreach ([1, 2] as $id) {
            $runs[$id] = DB::table('automation_runs')->insertGetId([
                'automation_id' => $flow, 'subscriber_id' => $id, 'email' => "lead{$id}@example.test",
                'status' => 'queued', 'remaining' => '[]', 'initial_tags' => '[]', 'revision' => 5,
                'pending_message' => $id, 'lead_paused' => $id === 1,
            ]);
        }
        $this->actingAs($owner)->post(route('automations.decision', [$flow, $runs[1]]), [
            'action' => 'resume', 'workspace_id' => $workspace->id, 'revision' => 5,
        ])->assertRedirect();
        $this->assertSame([1], DB::table('outreach_deferred_messages')->pluck('message_id')->all());
    }

    public function test_resuming_a_lead_keeps_the_original_wait_and_records_each_decision_once(): void
    {
        [$workspace, $owner] = $this->createUserAndWorkspace();
        $this->actingAs($owner);
        $flow = DB::table('automations')->insertGetId([
            'workspace_id' => $workspace->id, 'name' => 'Reminder', 'active' => true, 'definition' => '[]',
        ]);
        $due = now('UTC')->addDays(3)->toDateTimeString();
        $run = DB::table('automation_runs')->insertGetId([
            'automation_id' => $flow, 'subscriber_id' => 1, 'email' => 'lead@example.test',
            'status' => 'waiting', 'remaining' => '[]', 'initial_tags' => '[]', 'due_at' => $due,
        ]);
        $url = route('automations.decision', [$flow, $run]);
        $current = fn () => DB::table('automation_runs')->find($run);
        $decision = fn ($action) => [
            'action' => $action, 'workspace_id' => $workspace->id, 'revision' => $current()->revision,
        ];
        $pause = $decision('pause');
        $this->post($url, $pause)->assertRedirect();
        $this->assertTrue($current()->lead_paused);
        $this->post($url, $pause)->assertStatus(409);
        $this->post($url, $decision('resume'))->assertRedirect();
        $this->assertFalse($current()->lead_paused);
        $this->assertSame($due, $current()->due_at);
        Engine::tick($run);
        $this->assertSame('waiting', $current()->status);
        $this->post($url, $decision('pause'))->assertRedirect();
        $this->post($url, $decision('stop'))->assertRedirect();
        $this->assertFalse($current()->lead_paused);
        $this->assertSame('stopped', $current()->status);
        $this->assertNull($current()->due_at);
        $this->assertSame(['pause', 'resume', 'pause', 'stop'],
            DB::table('automation_run_events')->where('run_id', $run)->orderBy('id')->pluck('outcome')->all());
    }
}
