<?php
// Only run in the disposable PostgreSQL harness. No provider, queue or application data.
declare(strict_types=1);

use App\Automation\Engine;
use App\Automation\Engagement;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__,2).'/vendor/autoload.php';
$app = require dirname(__DIR__,2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
set_exception_handler(function (Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL); exit(1); });
if (getenv('ISOLATED_MAIL_FIXTURE') !== '1' || !app()->environment('testing')
    || DB::getDatabaseName() !== 'smtp_handoff_fixture' || DB::getDriverName() !== 'pgsql') exit(2);
function check($pass, $name) {
    if (!$pass) throw new RuntimeException($name);
    echo "PASS $name\n";
}
$mode = $argv[1] ?? 'init';
if ($mode === 'init') {
    DB::unprepared(<<<'SQL'
CREATE TABLE workspace_users (id integer);
CREATE TABLE sendportal_subscribers(id int primary key, workspace_id int,email text,labels jsonb default '[]',outreach_only boolean default false,unsubscribed_at timestamp,updated_at timestamp);
CREATE TABLE sendportal_tags(id int primary key, workspace_id int,purpose text);
CREATE TABLE sendportal_tag_subscriber(tag_id int, subscriber_id int, primary key(tag_id,subscriber_id));
CREATE TABLE sendportal_messages(id int primary key, workspace_id int,subscriber_id int,recipient_email text,opened_at timestamp,clicked_at timestamp);
CREATE TABLE outreach_events(message_id int,workspace_id int,event_type text,occurred_at timestamp);
CREATE TABLE outreach_replies(workspace_id int,email text,last_replied_at timestamp);
CREATE TABLE audience_consents(workspace_id int,subscriber_id int,email text,status text,confirmed_at timestamp);
CREATE TABLE outreach_suppressions(workspace_id int,email text);
CREATE TABLE conversation_crm(workspace_id int,subscriber_id int,score int default 0,follow_up_paused boolean default false,created_at timestamp,updated_at timestamp,unique(workspace_id,subscriber_id));
CREATE TABLE recipient_preferences(workspace_id int,subscriber_id int,follow_up_enabled boolean);
INSERT INTO sendportal_tags VALUES(1,1,'mixed');
INSERT INTO sendportal_subscribers(id,workspace_id,email) SELECT i,case when i=50001 then 2 else 1 end,'lead'||i||'@example.test' FROM generate_series(1,50002) i;
INSERT INTO sendportal_tag_subscriber SELECT 1,i FROM generate_series(1,50001) i;
INSERT INTO conversation_crm(workspace_id,subscriber_id,score) VALUES(1,3,42);
SQL);
    foreach (['2026_12_21_000008','2026_12_22_000001','2026_12_22_000004','2026_12_22_000005','2026_12_24_000004'] as $prefix) {
        $path = glob(database_path('migrations/'.$prefix.'*'))[0] ?? null;
        if ($path) (require $path)->up();
    }
    $nodes=json_encode([['type'=>'notify','text'=>'One per lead'],['type'=>'stop']]);
    $since=now('UTC')->subMinute();
    $id=DB::table('automations')->insertGetId(['workspace_id'=>1,'name'=>'Load','active'=>true,'published_at'=>$since,'list_id'=>1,'definition'=>$nodes]);
    $flow=DB::table('automations')->find($id);
    $flow->start_event='clicked';
    Engine::enroll($flow);
    check(DB::table('automation_runs')->count()===0,'event journey excludes people without a new click');
    DB::unprepared(<<<'SQL'
INSERT INTO sendportal_messages SELECT id,1,id,email,now(),now() FROM sendportal_subscribers WHERE id IN (1,2,3,50002);
INSERT INTO sendportal_messages VALUES(4,1,4,'lead4@example.test',null,now()-interval '2 days'),(5,2,5,'lead5@example.test',now(),now());
INSERT INTO outreach_replies VALUES(1,'lead1@example.test',now());
INSERT INTO outreach_events VALUES(1,1,'conversion',now()),(2,1,'complaint',now());
INSERT INTO audience_consents VALUES(1,1,'lead1@example.test','confirmed',now());
INSERT INTO automation_visits VALUES(1,now());
UPDATE sendportal_subscribers SET labels='["Demo"]' WHERE id=1;
UPDATE sendportal_subscribers SET labels='[]' WHERE id=1;
UPDATE sendportal_subscribers SET unsubscribed_at=now() WHERE id=2;
SQL);
    foreach (['clicked'=>3,'opened'=>3,'tag_added'=>1,'tag_removed'=>1,'replied'=>1,'signup'=>1,'purchase'=>1,'visited'=>1,'unsubscribed'=>1,'complaint'=>1] as $key=>$count) {
        $flow->start_event=$key;
        $flow->start_tag='demo';
        Engine::enroll($flow);
        $actual=DB::table('automation_runs')->count();
        check($actual===$count,"$key entry $actual/$count with workspace, time and membership guard");
        DB::table('automation_runs')->delete();
    }
    Engagement::refresh();
    $scores=DB::table('conversation_crm')->pluck('score','subscriber_id');
    check($scores[1]===100 && ($scores[2]??0)===0 && $scores[3]===42 && !isset($scores[5]),'score cap, opt-out, manual override and tenant isolation');
    Engagement::refresh();
    check($scores->sortKeys()->all()===DB::table('conversation_crm')->pluck('score','subscriber_id')->sortKeys()->all(),'idempotent scoring');
    DB::table('automations')->insert(['workspace_id'=>1,'name'=>'Second journey','active'=>true,'published_at'=>$since,'list_id'=>1,'definition'=>$nodes]);
} elseif ($mode==='worker') {
    $start=microtime(true);
    foreach (DB::table('automations')->orderBy('id')->get() as $flow) {
        Engine::enroll($flow);
        foreach (DB::table('automation_runs')->where('automation_id',$flow->id)->orderBy('id')->limit(300)->pluck('id') as $run) Engine::tick($run);
    }
    echo 'Worker seconds '.round(microtime(true)-$start,2)."\n";
} elseif ($mode==='check') {
    check(DB::table('automation_runs')->count()===100000,'two journeys x 50,000 unique runs');
    check(DB::table('automation_runs')->where('status','complete')->count()===600,'600 contested runs completed');
    check(DB::table('automation_alerts')->count()===600 && DB::table('automation_alerts')->distinct()->count('run_id')===600,'exactly one alert per contested run');
    check(!DB::table('automation_runs')->where('subscriber_id','>',50000)->exists(),'out-of-list and other workspace excluded');
}
