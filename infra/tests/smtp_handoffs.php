<?php
// Disposable database only. Never invoke against an existing application database.
declare(strict_types=1);

use App\Mail\DispatchSubscribedMessage;
use App\Mail\MessageReference;
use App\Mail\OutreachSenderContext;
use Sendportal\Base\Models\EmailService;
use Sendportal\Base\Services\Content\MergeContentService;
use Sendportal\Base\Services\Content\MergeSubjectService;
use Sendportal\Base\Services\Messages\MarkAsSent;
use Sendportal\Base\Services\Messages\MessageOptions;
use Sendportal\Base\Services\Messages\RelayMessage;
use Sendportal\Base\Services\Messages\ResolveEmailService;
use App\Mail\SmtpHandoff;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Message;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (getenv('ISOLATED_MAIL_FIXTURE') !== '1' || !app()->environment('testing') || !config('delivery.external')
    || !in_array(DB::getDatabaseName(), ['/scratch/handoffs.sqlite', 'smtp_handoff_fixture'], true)) exit(2);

function verifyHandoff(bool $ok): void {
    if (!$ok) throw new LogicException('Failed at line '.debug_backtrace()[0]['line']);
}

function fixtureDispatcher(): array
{
    config(['outreach.daily_limit'=>100, 'outreach.minute_limit'=>100]);
    $relay = new class extends RelayMessage {
        public int $calls = 0;
        public function __construct() {}
        public function handle(string $mergedContent, MessageOptions $messageOptions, EmailService $emailService): string
        {
            $this->calls++;
            $message = OutreachSenderContext::message();
            SmtpHandoff::reserve($message);
            return MessageReference::id($message);
        }
    };
    $dispatcher = new DispatchSubscribedMessage(
        new class extends MergeContentService {
            public function __construct() {}
            public function handle(Message $message): string { return 'Test'; }
        },
        new MergeSubjectService(),
        new class extends ResolveEmailService {
            public function __construct() {}
            public function handle(Message $message): EmailService { return new EmailService(); }
        },
        $relay,
        new MarkAsSent()
    );
    return [$dispatcher, $relay];
}

if (($argv[1] ?? '') === '--worker') {
    require __DIR__.'/handoff_worker.php';
    exit(runFixtureWorker());
}

if (DB::getDriverName() === 'sqlite') DB::statement('PRAGMA journal_mode=WAL');
DB::statement('CREATE TABLE workspaces (id INTEGER PRIMARY KEY, delivery_mode TEXT)');
DB::statement('CREATE TABLE sendportal_messages (id INTEGER PRIMARY KEY, workspace_id INTEGER, hash TEXT,
    recipient_email TEXT, message_id TEXT, sent_at TIMESTAMP, updated_at TIMESTAMP)');
DB::statement('CREATE TABLE workspace_send_controls (workspace_id INTEGER PRIMARY KEY, daily_cap INTEGER, paused BOOLEAN)');
DB::statement('CREATE TABLE lead_profiles (workspace_id INTEGER, subscriber_id INTEGER, daily_cap INTEGER, merged_into_id INTEGER)');
DB::statement('CREATE TABLE marketing_incidents (workspace_id INTEGER, message_id INTEGER PRIMARY KEY, reason TEXT, retryable BOOLEAN, updated_at TIMESTAMP)');
DB::statement('CREATE TABLE outreach_quota_lock (id INTEGER PRIMARY KEY)');
DB::statement('CREATE TABLE outreach_daily_usage (usage_date DATE PRIMARY KEY, sent_count INTEGER)');
DB::statement('CREATE TABLE outreach_minute_usage (usage_minute TIMESTAMP PRIMARY KEY, sent_count INTEGER)');
DB::statement('CREATE TABLE audience_welcome_deliveries (message_id INTEGER, workspace_id INTEGER, status TEXT, updated_at TIMESTAMP)');
DB::statement('CREATE TABLE outreach_deferred_messages (message_id INTEGER)');
(require dirname(__DIR__, 2).'/database/migrations/2026_12_21_000007_smtp_handoffs.php')->up();
DB::table('workspaces')->insert(['id'=>1,'delivery_mode'=>'pilot']);
DB::table('outreach_quota_lock')->insert(['id'=>1]);
DB::table('sendportal_messages')->insert(['id'=>22,'workspace_id'=>1,'recipient_email'=>'person@example.test','hash'=>'sample']);
DB::table('audience_welcome_deliveries')->insert(['message_id'=>22,'workspace_id'=>1,'status'=>'queued']);
DB::table('outreach_deferred_messages')->insert(['message_id'=>22]);
$message = Message::findOrFail(22);
$pending = fn () => SmtpHandoff::pending($message)->value('attempt');

DB::beginTransaction();
Message::query()->lockForUpdate()->findOrFail(22);
if (DB::getDriverName() === 'pgsql') {
    DB::table('sendportal_messages')->where('id', 22)->update(['updated_at'=>now()]);
}
SmtpHandoff::reserve($message);
DB::rollBack();
$attempt = $pending();
verifyHandoff((bool) $attempt);
try {
    SmtpHandoff::reserve($message);
    throw new LogicException('Duplicate reservation succeeded');
} catch (DomainException) {}
$run = static fn ($options, $workspace=1) => Artisan::call('delivery:handoffs', ['workspace'=>$workspace]+$options);
verifyHandoff($run([]) === 0 && str_contains(Artisan::output(), MessageReference::id($message)));
verifyHandoff($run(['--accepted'=>$attempt]) !== 0);
DB::table('workspaces')->update(['delivery_mode'=>'disabled']);
verifyHandoff($run(['--accepted'=>$attempt],2) !== 0);
verifyHandoff($run(['--accepted'=>$attempt,'--rejected'=>$attempt]) !== 0);
verifyHandoff($run(['--rejected'=>$attempt]) === 0 && !$pending() && !$message->fresh()->sent_at);
SmtpHandoff::reserve($message);
verifyHandoff($run(['--accepted'=>$attempt]) !== 0);
$next = $pending();
verifyHandoff($run(['--accepted'=>$next]) === 0 && !$pending() && $message->fresh()->sent_at);
verifyHandoff($run(['--accepted'=>$next]) !== 0);
verifyHandoff($message->fresh()->message_id === MessageReference::id($message));
verifyHandoff(DB::table('audience_welcome_deliveries')->value('status') === 'sent');
verifyHandoff(!DB::table('outreach_deferred_messages')->exists());
foreach (['daily','minute'] as $period) {
    verifyHandoff((int) DB::table("outreach_{$period}_usage")->value('sent_count') === 1);
}
echo 'PASS '.DB::getDriverName()." rollback, duplicate hold, workspace isolation, disabled mode, rejected, stale, accepted and quota accounting\n";

// Only PostgreSQL supports the independent journal write while the dispatch
// transaction has already updated the send budget and subject.
if (DB::getDriverName() !== 'pgsql') exit(0);
DB::statement('ALTER TABLE sendportal_messages ADD created_at TIMESTAMP, ADD subscriber_id INTEGER, ADD subject TEXT, ADD from_name TEXT,
    ADD from_email TEXT, ADD submitted_html TEXT, ADD source_type TEXT, ADD source_id INTEGER');
DB::statement('CREATE TABLE recipient_preferences (workspace_id INTEGER, subscriber_id INTEGER, newsletter_enabled BOOLEAN, follow_up_enabled BOOLEAN)');
DB::statement('CREATE TABLE outreach_temporary_holds (workspace_id INTEGER, email TEXT, held_until TIMESTAMP)');
DB::statement('CREATE TABLE conversation_outbox (message_id INTEGER, workspace_id INTEGER)');
DB::statement('CREATE TABLE automation_messages (message_id INTEGER, run_id INTEGER)');
DB::statement('CREATE TABLE mailbox_connections (workspace_id INTEGER, email_service_id INTEGER, address TEXT)');
DB::statement('CREATE TABLE sendportal_subscribers (id INTEGER PRIMARY KEY, workspace_id INTEGER, email TEXT,
    unsubscribed_at TIMESTAMP, outreach_only BOOLEAN, deleted_at TIMESTAMP)');
DB::statement('CREATE TABLE outreach_suppressions (workspace_id INTEGER, email TEXT)');
DB::statement('CREATE TABLE outreach_sequence_messages (message_id INTEGER, enrollment_id INTEGER)');
DB::statement('CREATE TABLE outreach_enrollments (id INTEGER, subscriber_id INTEGER, status TEXT, workspace_id INTEGER, sequence_id INTEGER)');
DB::statement('CREATE TABLE outreach_sequences (id INTEGER, active BOOLEAN)');
DB::statement('CREATE TABLE outreach_campaign_senders (workspace_id INTEGER, campaign_id INTEGER)');
DB::statement('CREATE TABLE audience_consents (id INTEGER, workspace_id INTEGER, email TEXT, status TEXT)');
DB::statement('ALTER TABLE audience_welcome_deliveries ADD consent_id INTEGER');
DB::statement('ALTER TABLE outreach_deferred_messages ADD reason TEXT');
DB::table('sendportal_subscribers')->insert(['id'=>1,'workspace_id'=>1,'email'=>'person@example.test','outreach_only'=>false]);
[$dispatcher, $relay] = fixtureDispatcher();
$draft = static fn ($id) => Message::create(['id'=>$id, 'workspace_id'=>1, 'subscriber_id'=>1,
    'recipient_email'=>'person@example.test', 'subject'=>'Test', 'from_name'=>'Fixture', 'from_email'=>'sender@example.test']);
$normal = $draft(30);
verifyHandoff($dispatcher->handle($normal) === MessageReference::id($normal));
verifyHandoff($normal->fresh()->sent_at && !SmtpHandoff::pending($normal)->exists());
verifyHandoff($dispatcher->handle($normal) === null);
$uncertain = $draft(31);
SmtpHandoff::reserve($uncertain);
verifyHandoff($dispatcher->handle($uncertain) === null && SmtpHandoff::pending($uncertain)->exists());
DB::table('sendportal_subscribers')->update(['unsubscribed_at'=>now()]);
verifyHandoff($dispatcher->handle($draft(32)) === null && $relay->calls === 1);
verifyHandoff((int) DB::table('outreach_daily_usage')->sum('sent_count') === 2);
echo "PASS PostgreSQL dispatch, atomic cleanup, duplicate job, unresolved handoff and opt-out with a fake relay\n";

if (($argv[1] ?? '') === '--restart') {
    require __DIR__.'/handoff_worker.php';
    verifyWorkerRestart($draft(33), $uncertain);
}
