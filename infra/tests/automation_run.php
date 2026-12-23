<?php
// Local QA only. Every record, alert and queued job is rolled back.
declare(strict_types=1);

use App\Automation\Engine;
use App\Http\Controllers\CampaignReadinessController;
use App\Mail\MailboxSafety;
use App\Mail\MailboxReadiness;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Message;

require dirname(__DIR__,2).'/vendor/autoload.php';
$app = require dirname(__DIR__,2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('app.url') !== 'https://localhost:19443' || config('delivery.external')) exit(2);
function verifyRun($ok,string $what): void {
    if (!$ok) throw new RuntimeException($what);
    echo "PASS $what\n";
}
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, $error->getMessage()." at ".$error->getFile().':'.$error->getLine().PHP_EOL);
    exit(1);
});
DB::beginTransaction();
try {
    $now = CarbonImmutable::now('UTC');
    foreach ([17,18] as $workspace) {
        DB::table('mailbox_connections')->insert(['workspace_id'=>$workspace,'email_service_id'=>7,'provider'=>'gmail',
            'address'=>'test@example.test','label'=>'Test','daily_limit'=>100,'minute_limit'=>5,'credential_expires_at'=>$workspace===17?$now->subDay():$now->addDay(),
            'imap_host'=>'imap.example.org','imap_port'=>993,'created_at'=>$now,'updated_at'=>$now]);
    }
    $safety = app(MailboxSafety::class);
    verifyRun($safety->check(17,7,'test@example.test',$now)['reason']==='mailbox_paused' && !$safety->check(18,7,'test@example.test',$now),'expiry isolation');
    $mailbox=DB::table('mailbox_connections')->where('workspace_id',17)->first();
    $readiness=app(MailboxReadiness::class)->inspect($mailbox);
    verifyRun($readiness['smtp']==='settings incomplete' && $readiness['imap']==='settings present','offline mailbox state');
    $warm=(object)['daily_limit'=>100,'minute_limit'=>12,'ramp_started_at'=>$now->toDateTimeString()];
    verifyRun($safety->limits($warm,$now)===['daily'=>25,'minute'=>3] &&
        $safety->limits($warm,$now->addDays(8))===['daily'=>50,'minute'=>6] &&
        $safety->limits($warm,$now->addDays(15))===['daily'=>100,'minute'=>12],'gradual mailbox ramp');
    $expires=DB::table('mailbox_connections')->where('workspace_id',18)->first();
    $safety->expiry($expires,$now);
    $safety->expiry($expires,$now);
    verifyRun(DB::table('mailbox_alerts')->where('mailbox_id',$expires->id)->count()===1,'one credential warning');
    $content=CampaignReadinessController::contentChecks(' ','<a href="javascript:alert(1)">Click</a><a href="https://example.com">Open</a>');
    verifyRun(!$content['subject_present'] && $content['unsafe_links']===1,'content and link warnings');
    $campaign=DB::table('sendportal_campaigns')->where('workspace_id',1)->whereNotNull('email_service_id')->whereNotNull('content')->first();
    $lead=DB::table('sendportal_subscribers')->where('workspace_id',1)->whereNull('unsubscribed_at')->whereNotIn('email',DB::table('outreach_replies')->where('workspace_id',1)->select('email'))
        ->whereNotIn('email',DB::table('outreach_suppressions')->where('workspace_id',1)->select('email'))->first();
    verifyRun($lead && $campaign,'QA campaign and lead');
    $list = DB::table('sendportal_tags')->insertGetId(['name'=>'QA Rollback automation','workspace_id'=>1,'purpose'=>'mixed','created_at'=>$now,'updated_at'=>$now]);
    DB::table('sendportal_tag_subscriber')->insert(['tag_id'=>$list,'subscriber_id'=>$lead->id]);
    $nodes = [['type'=>'wait','minutes'=>10],['type'=>'if','condition'=>'listed','yes'=>[['type'=>'add_tag','tag_id'=>'Customer'],['type'=>'notify','text'=>'Customer alert']],'no'=>[['type'=>'stop']]],
        ['type'=>'approval'],['type'=>'send','campaign_id'=>$campaign->id],['type'=>'if','condition'=>'replied','yes'=>[['type'=>'notify','text'=>'Reply received']],'no'=>[['type'=>'stop']]]];
    $id = DB::table('automations')->insertGetId(['name'=>'QA test','workspace_id'=>1,'list_id'=>$list,'active'=>true,'definition'=>json_encode($nodes)]);
    $flow = DB::table('automations')->find($id);
    Engine::validatePublish($flow);
    $beforePreview = [DB::table('automation_runs')->count(),DB::table('automation_alerts')->count(),
        DB::table('automation_run_events')->count(),DB::table('sendportal_messages')->count(),
        DB::table('conversation_crm')->count(),DB::table('sendportal_subscribers')->where('id',$lead->id)->value('labels')];
    $preview = Engine::simulate($flow,$lead);
    $afterPreview = [DB::table('automation_runs')->count(),DB::table('automation_alerts')->count(),
        DB::table('automation_run_events')->count(),DB::table('sendportal_messages')->count(),
        DB::table('conversation_crm')->count(),DB::table('sendportal_subscribers')->where('id',$lead->id)->value('labels')];
    verifyRun(count($preview)>1 && $beforePreview===$afterPreview,'journey simulation has no side effects');
    Engine::enroll($flow);
    Engine::enroll($flow);
    $q=DB::table('automation_runs')->where('automation_id',$id);
    verifyRun((clone $q)->count()===1,'repeated enrollment is idempotent');
    $run=(clone $q)->first();
    Engine::tick($run->id);
    verifyRun((clone $q)->value('status')==='waiting','wait');
    (clone $q)->update(['due_at'=>$now->subMinute()]);
    Engine::tick($run->id);
    verifyRun((clone $q)->value('status')==='approval' && DB::table('automation_alerts')->where('run_id',$run->id)->count()===2,'branch, team alert and approval hold');
    (clone $q)->update(['status'=>'running','due_at'=>$now->subMinute()]);
    Engine::tick($run->id);
    $message=Message::findOrFail((clone $q)->value('pending_message'));
    verifyRun(Engine::permits($message),'one eligible send');
    DB::table('recipient_preferences')->insert(['workspace_id'=>1,'subscriber_id'=>$lead->id,'newsletter_enabled'=>true,'follow_up_enabled'=>false]);
    verifyRun(!Engine::permits($message),'recipient follow-up preference blocks queued step');
    DB::table('recipient_preferences')->where('workspace_id',1)->where('subscriber_id',$lead->id)->delete();
    DB::table('automations')->where('id',$id)->update(['active'=>false]);
    verifyRun(!Engine::permits($message),'paused flow blocks queued job');
    DB::table('automations')->where('id',$id)->update(['active'=>true]);
    DB::table('sendportal_subscribers')->where('id',$lead->id)->update(['unsubscribed_at'=>$now]);
    verifyRun(!Engine::permits($message),'opt-out blocks queued job');
    DB::table('sendportal_subscribers')->where('id',$lead->id)->update(['unsubscribed_at'=>null]);
    DB::table('outreach_replies')->insert(['workspace_id'=>1,'email'=>strtolower($lead->email),'last_replied_at'=>$now]);
    verifyRun(!Engine::permits($message),'reply blocks queued job');
    DB::table('sendportal_messages')->where('id',$message->id)->update(['sent_at'=>$now]);
    Engine::tick($run->id);
    verifyRun((clone $q)->value('status')==='complete' && DB::table('automation_alerts')->where('run_id',$run->id)->count()===3,'replied path ends with notification');
    DB::table('conversation_crm')->updateOrInsert(['workspace_id'=>1,'subscriber_id'=>$lead->id],
        ['stage'=>'customer','updated_at'=>$now,'created_at'=>$now]);
    $goalFlowId = DB::table('automations')->insertGetId(['name'=>'Goal check','workspace_id'=>1,'list_id'=>$list,
        'active'=>true,'goal'=>'customer','definition'=>json_encode([['type'=>'send','campaign_id'=>$campaign->id]]),
        'created_at'=>$now,'updated_at'=>$now]);
    $goalFlow = DB::table('automations')->find($goalFlowId);
    Engine::enroll($goalFlow);
    $goalRun = DB::table('automation_runs')->where('automation_id',$goalFlowId)->where('subscriber_id',$lead->id)->first();
    $messageCount = DB::table('sendportal_messages')->count();
    Engine::tick($goalRun->id);
    verifyRun(DB::table('automation_runs')->where('id',$goalRun->id)->value('detail')==='Goal reached'
        && DB::table('sendportal_messages')->count()===$messageCount,'goal exit prevents send');

    $owner = App\Models\User::findOrFail(DB::table('workspaces')->where('id',1)->value('owner_id'));
    $owner->switchToWorkspace(App\Models\Workspace::findOrFail(1));
    Illuminate\Support\Facades\Auth::setUser($owner);
    $request = function (array $fields) use ($owner) {
        $req = Illuminate\Http\Request::create('/', 'POST', ['workspace_id'=>1] + $fields);
        $req->setUserResolver(fn () => $owner);
        return $req;
    };
    $historyRequest = Illuminate\Http\Request::create(route('automations.history',[$run->automation_id,$run->id]));
    $matchedRoute = app('router')->getRoutes()->match($historyRequest);
    request()->setRouteResolver(fn () => $matchedRoute);
    view()->share('errors', new Illuminate\Support\ViewErrorBag());
    $history = app(App\Http\Controllers\AutomationController::class)->history($request([]),$run->automation_id,$run->id);
    verifyRun($history->getData()['events']->total() > 0 && str_contains($history->render(), 'Journey execution history'), 'execution history renders with populated events');
    $progress = app(App\Http\Controllers\AutomationController::class)->results($request([]),$run->automation_id)->getData()['steps'];
    verifyRun($progress->sum('progressed') > 0 && $progress->sum('progressed') === $progress->sum('reached') - 1, 'step progression excludes terminal exits');
    $member=App\Models\User::where('id','!=',$owner->id)->firstOrFail();
    DB::table('workspace_users')->updateOrInsert(['workspace_id'=>1,'user_id'=>$member->id],
        ['role'=>'member','automation_manager'=>false]);
    $member->switchToWorkspace(App\Models\Workspace::findOrFail(1));
    $other=$request([]);
    $other->setUserResolver(fn () => $member);
    DB::table('campaign_reviewers')->insertOrIgnore(['workspace_id'=>1,'campaign_id'=>$campaign->id,'user_id'=>$member->id]);
    $reviews=app(App\Http\Controllers\Editor\CampaignReviewController::class);
    try {
        $reviews->approve($other,$campaign->id);
        throw new RuntimeException('Reviewer approved campaign');
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
        verifyRun($e->getStatusCode()===403,'assigned reviewer cannot approve');
    }
    $controller = app(App\Http\Controllers\AutomationController::class);
    verifyRun(!$controller::allowed($member),'member cannot publish');
    $access=App\Services\Workspaces\WorkspaceAccess::class;
    $target=App\Models\User::whereNotIn('id',[$member->id,$owner->id])->firstOrFail();
    DB::table('workspace_users')->updateOrInsert(['workspace_id'=>1,'user_id'=>$target->id],
        ['role'=>'member','automation_manager'=>false,'workspace_admin'=>false]);
    $access::changeRole($owner,1,$member->id,'admin');
    verifyRun(!$controller::allowed($member),'Admin cannot publish by role alone');
    $access::changeRole($member,1,$target->id,'reviewer');
    $access::changeRole($member,1,$target->id,'member');
    foreach ([[1,$owner->id,'member'],[1,$target->id,'admin'],[1,$member->id,'member'],[17,$target->id,'member']] as [$wid,$who,$role]) {
        try {
            $access::changeRole($member,$wid,$who,$role);
            throw new RuntimeException('Protected role changed');
        } catch (Symfony\Component\HttpKernel\Exception\HttpException $error) {
            verifyRun(in_array($error->getStatusCode(),[403,409],true),'protected or stale workspace role denied');
        }
    }
    $controller->managers($request(['manager'=>$target->id,'grant'=>1]));
    try {
        $access::changeRole($member,1,$target->id,'reviewer');
        throw new RuntimeException('Admin changed manager');
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $error) {
        verifyRun($error->getStatusCode()===403,'admin cannot demote a manager');
    }
    $access::changeRole($owner,1,$target->id,'reviewer');
    $access::changeRole($owner,1,$target->id,'member');
    verifyRun(!DB::table('workspace_users')->where('workspace_id',1)->where('user_id',$target->id)->value('automation_manager'),'old manager grant stays revoked');
    $access::changeRole($owner,1,$member->id,'member');
    $controller->managers($request(['manager'=>$member->id,'grant'=>1]));
    verifyRun($controller::allowed($member),'owner grants manager access');
    $controller->managers($request(['manager'=>$member->id,'grant'=>0]));
    verifyRun(!$controller::allowed($member),'owner revokes manager access');
    $saved = json_encode([['type'=>'wait','minutes'=>100]]);
    (clone $q)->update(['status'=>'waiting','remaining'=>$saved,'due_at'=>$now->addHour()]);
    foreach (['hold','continue'] as $i=>$choice) {
        $revision=2*$i+1;
        DB::table('automations')->where('id',$id)->update(['published_at'=>$now,'version'=>1+$i,
            'draft_base_version'=>1+$i,'draft_revision'=>$revision,'draft_name'=>'Updated flow',
            'draft_definition'=>json_encode([['type'=>'stop']])]);
        $req=$request(compact('choice')+['draft_revision'=>$revision]);
        $controller->publish($req,$id);
        $old=(clone $q)->first();
        verifyRun($old->version_paused===($choice==='hold') && json_decode($old->remaining)==json_decode($saved)
            && DB::table('automations')->find($id)->version===2+$i,'republish '.$choice);
        try {
            $controller->publish($req,$id);
            throw new RuntimeException('Accepted stale draft');
        } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
            verifyRun($e->getStatusCode()===409,'reject stale draft');
        }
        if ($choice==='hold') {
            $controller->release($req,$id);
            verifyRun(!(clone $q)->value('version_paused'),'release old path');
        }
    }
    $next=DB::table('sendportal_subscribers')->where('workspace_id',1)->where('id','!=',$lead->id)->first();
    DB::table('sendportal_tag_subscriber')->insert(['tag_id'=>$list,'subscriber_id'=>$next->id]);
    Engine::enroll(DB::table('automations')->find($id));
    verifyRun(json_decode((clone $q)->where('subscriber_id',$next->id)->value('remaining'),true)===[['type'=>'stop']],'new member receives new version');

    DB::table('outreach_events')->insert(['provider'=>'fixture','external_event_id'=>uniqid(),'workspace_id'=>1,
        'message_id'=>$message->id,'event_type'=>'reply','occurred_at'=>$now,'created_at'=>$now]);
    DB::table('workspaces')->where('id',1)->update(['campaign_review_required'=>false]);
    $draft=DB::table('conversation_items')->insertGetId(['workspace_id'=>1,'subscriber_id'=>$lead->id,
        'author_id'=>$owner->id,'parent_message_id'=>$message->id,'kind'=>'draft','body'=>'Thanks for replying!','created_at'=>$now,'updated_at'=>$now]);
    try {
        App\Mail\ConversationOutbox::queue(1,$lead->id,$draft,0);
        throw new RuntimeException('Unauthorized reply');
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
        verifyRun($e->getStatusCode()===403,'unauthorized reply rejected');
    }
    $reply=Message::findOrFail(App\Mail\ConversationOutbox::queue(1,$lead->id,$draft,$owner->id));
    $entry=App\Mail\ConversationOutbox::entry($reply);
    verifyRun(App\Mail\ConversationOutbox::permits($reply,$entry) && $entry->parent_id===$message->id,'owner reply linked to inbound thread');
    try {
        App\Mail\ConversationOutbox::queue(1,$lead->id,$draft,$owner->id);
        throw new RuntimeException('Duplicated reply');
    } catch (Illuminate\Validation\ValidationException $e) {
        verifyRun(true,'duplicate reply prevented');
    }
    $crm=app(App\Http\Controllers\ConversationController::class);
    $fields=['stage'=>'contacted','interest'=>'unknown','score'=>25,'assignee_id'=>$owner->id];
    $crm->update($request($fields),$lead->id);
    $away=app(App\Services\ConversationReplies::class)->ingested(1,$lead->email,'Automatic reply','I am away');
    verifyRun($away && DB::table('conversation_items')->where('kind','alert')->where('subscriber_id',$lead->id)
        ->where('author_id',$owner->id)->exists(),'out of office alerts assignee');
    $crm->update($request($fields),$lead->id);
    verifyRun(!DB::table('conversation_crm')->where('subscriber_id',$lead->id)->value('follow_up_paused'),'manager clears away hold');
    $crm->savePreferences($request(['newsletter_enabled'=>0,'follow_up_enabled'=>1]),$message->hash);
    verifyRun(!App\Services\Audience\NewsletterAudience::eligible(1)->whereKey($lead->id)->exists()
        && App\Services\RecipientPreferences::allows(1,$lead->id,'follow_up'),'newsletter opt-out independent of automated follow-ups');
    DB::table('sendportal_subscribers')->where('id',$lead->id)->update(['unsubscribed_at'=>$now]);
    $crm->savePreferences($request(['newsletter_enabled'=>1,'follow_up_enabled'=>1]),$message->hash);
    verifyRun(!App\Services\RecipientPreferences::allows(1,$lead->id,'newsletter')
        && !App\Services\RecipientPreferences::allows(1,$lead->id,'follow_up'),'global unsubscribe cannot be reversed through preferences');
    DB::table('sendportal_subscribers')->where('id',$lead->id)->update(['unsubscribed_at'=>null]);
    try {
        $stale=$request(['campaign_review_required'=>1]);
        $stale->merge(['workspace_id'=>17]);
        app(App\Http\Controllers\Editor\EditorSettingsController::class)->update($stale);
        throw new RuntimeException('Accepted stale review form');
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $error) {
        verifyRun($error->getStatusCode()===409,'stale review settings rejected');
    }
    $check=app(CampaignReadinessController::class);
    $report=$check($request(['lead_ids'=>[$lead->id,$lead->id]]),$campaign->id)->getData();
    verifyRun($report->audience->duplicates_excluded===1 && $report->audience->eligible<=1,'preview explicit selection');
    $all=$check($request(['all_matches'=>1,'tags'=>[$list]]),$campaign->id)->getData();
    verifyRun($all->audience->eligible<=2 && $all->audience->selected===2,'preview select all limited to list');

    $sample = (array) DB::table('sendportal_messages')->find($message->id);
    unset($sample['id']);
    $sample['workspace_id']=18;
    $sample['from_email']='test@example.test';
    $sample['sent_at']=$now->subMinutes(5);
    $ids=[];
    for ($i=0; $i<20; ++$i) {
        $sample['hash']=bin2hex(random_bytes(16));
        $sample['recipient_email']="sample{$i}@example.test";
        $ids[]=DB::table('sendportal_messages')->insertGetId($sample);
    }
    foreach (array_slice($ids,0,3) as $mid) {
        DB::table('outreach_events')->insert(['provider'=>'fixture','external_event_id'=>uniqid(),'workspace_id'=>18,
            'message_id'=>$mid,'event_type'=>'bounce','bounce_class'=>'temporary','occurred_at'=>$now,'created_at'=>$now]);
    }
    $monitor=app(App\Mail\DeliverabilityMonitor::class);
    $metrics=$monitor->trends(18,$now)['example.test']['current'];
    verifyRun($metrics['temporary']===3 && $metrics['bounces']===0 && !$safety->check(18,7,'test@example.test',$now),
        'temporary bounces recorded separately without mailbox pause');
    DB::table('outreach_events')->whereIn('message_id',$ids)->update(['bounce_class'=>'permanent']);
    verifyRun($safety->check(18,7,'test@example.test',$now)['reason']==='mailbox_paused'
        && DB::table('mailbox_alerts')->where('workspace_id',18)->where('kind','feedback_threshold')->exists(),
        'permanent bounce threshold pauses mailbox and alerts owner');
} finally {
    DB::rollBack();
}
