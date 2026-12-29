<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\SendControl;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Campaign;
use Tests\TestCase;

final class CampaignControlsTest extends TestCase
{
    use RefreshDatabase;

    private function campaign(int $workspace): int
    {
        return DB::table('sendportal_campaigns')->insertGetId([
            'workspace_id'=>$workspace, 'name'=>'May newsletter', 'subject'=>'May news',
            'status_id'=>2, 'save_as_draft'=>false, 'send_to_all'=>false,
            'created_at'=>now(), 'updated_at'=>now(),
        ]);
    }

    public function test_pause_and_resume_apply_only_to_the_selected_campaign(): void
    {
        [$workspace, $owner] = $this->createUserAndWorkspace();
        $this->actingAs($owner);
        $now = CarbonImmutable::now('UTC');
        $scope = ['workspace_id'=>$workspace->id];
        $first = $this->campaign($workspace->id);
        $other = $this->campaign($workspace->id);
        $url = "/campaign-tools/$first/controls";
        $this->get('/campaigns')->assertOk()->assertSee('May newsletter')
            ->assertDontSee('@include(')->assertDontSee('@if(');
        $messages = [];
        foreach ([$first, $other] as $id) {
            $key = DB::table('sendportal_messages')->insertGetId($scope + [
                'subscriber_id'=>$id, 'from_name'=>'Sender', 'from_email'=>'sender@example.test',
                'source_type'=>Campaign::class, 'source_id'=>$id, 'queued_at'=>$now,
                'hash'=>fake()->uuid(), 'recipient_email'=>"reader$id@example.test", 'subject'=>'News',
                'created_at'=>$now, 'updated_at'=>$now,
            ]);
            $messages[$id] = DB::table('sendportal_messages')->find($key);
        }
        $this->get($url)->assertOk()->assertSee("reader$first@example.test")->assertDontSee("reader$other@example.test");
        $this->post("$url/pause", $scope)->assertRedirect();
        $this->assertSame('campaign_paused', SendControl::hold($messages[$first], $now)['reason']);
        $this->assertNull(SendControl::hold($messages[$other], $now));
        $this->get($url)->assertSee('Resume campaign')->assertDontSee('Stop workspace sending');
        $this->assertDatabaseHas('marketing_audit', $scope + ['campaign_id'=>$first, 'user_id'=>$owner->id]);
        foreach ($messages as $message) {
            DB::table('outreach_deferred_messages')->insert([
                'message_id'=>$message->id, 'reason'=>'campaign_paused', 'retry_at'=>$now->addDay(),
                'created_at'=>$now, 'updated_at'=>$now,
            ]);
        }
        SendControl::configure($workspace->id, true, 2);
        $this->post("$url/resume", $scope)->assertRedirect();
        $this->assertSame('workspace_paused', SendControl::hold($messages[$first], $now)['reason']);
        $this->assertTrue(DB::table('outreach_deferred_messages')->where('message_id',$messages[$first]->id)
            ->where('retry_at','<=',now('UTC'))->exists());
        $this->assertTrue(DB::table('outreach_deferred_messages')->where('message_id',$messages[$other]->id)
            ->where('retry_at','>',now('UTC'))->exists());
        SendControl::configure($workspace->id, false, null);
        $this->assertNull(SendControl::hold($messages[$first], $now));
    }

    public function test_owner_can_inspect_a_sender_queue_without_mixing_other_addresses(): void
    {
        [$workspace, $owner] = $this->createUserAndWorkspace();
        $scope = ['workspace_id'=>$workspace->id];
        $mailbox = DB::table('mailbox_connections')->insertGetId($scope + [
            'address'=>'team@example.test', 'label'=>'Team', 'email_service_id'=>7, 'provider'=>'custom',
        ]);
        $campaign = $this->campaign($workspace->id);
        foreach (['TEAM','other'] as $sender) {
            DB::table('sendportal_messages')->insert($scope + [
                'subscriber_id'=>1, 'source_type'=>Campaign::class, 'source_id'=>$campaign,
                'recipient_email'=>'reader@example.test', 'subject'=>"Message from $sender",
                'hash'=>fake()->uuid(), 'from_email'=>"$sender@example.test", 'from_name'=>'News',
                'queued_at'=>now(), 'created_at'=>now(), 'updated_at'=>now(),
            ]);
        }
        $this->actingAs($owner)->get("/operations?mailbox=$mailbox")
            ->assertOk()->assertSee('Message from TEAM')->assertDontSee('Message from other')
            ->assertSee('All senders');
        $this->get('/operations')->assertSee('Message from other');
        $this->get('/operations?mailbox=12345678')->assertNotFound();
    }

    public function test_designated_manager_can_control_only_their_campaigns(): void
    {
        [$workspace, $owner] = $this->createUserAndWorkspace();
        [$other] = $this->createUserAndWorkspace();
        $scope = ['workspace_id'=>$workspace->id];
        $campaign = $this->campaign($workspace->id);
        $foreign = $this->campaign($other->id);
        $member = User::factory()->create(['current_workspace_id'=>$workspace->id,'email_verified_at'=>now()]);
        DB::table('workspace_users')->insert($scope + ['user_id'=>$member->id, 'role'=>'member']);
        $url = "/campaign-tools/$campaign/controls";
        $this->actingAs($member)->get($url)->assertForbidden();
        $this->post("$url/pause",$scope)->assertForbidden();
        DB::table('workspace_users')->where('user_id',$member->id)->update(['automation_manager'=>true]);
        $this->get($url)->assertOk()->assertDontSee('Mailbox controls')->assertDontSee('Queue retry');
        $this->post("$url/pause",$scope)->assertRedirect();
        $this->post("$url/resume",['workspace_id'=>$other->id])->assertStatus(409);
        $this->post("/campaign-tools/$foreign/controls/pause",$scope)->assertNotFound();
        $this->get("/campaign-tools/$foreign/controls")->assertNotFound();
        $this->get('/operations')->assertNotFound();
        $this->post('/operations/stop',$scope)->assertNotFound();
        $this->get('/mailboxes')->assertNotFound();
        DB::table('workspace_users')->where('user_id',$member->id)->update(['automation_manager'=>false]);
        $this->post("$url/resume",$scope)->assertForbidden();
        $this->actingAs($owner)->post("$url/resume",$scope)->assertRedirect();
    }
}
