<?php
// Private QA only. No transport connections. All rows are rolled back.
declare(strict_types=1);

use App\Http\Controllers\AudienceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sendportal\Base\Models\Message;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Services\Content\MergeContentService;
use Sendportal\Base\Services\Messages\DispatchTestMessage;
use Sendportal\Base\Services\Messages\MessageOptions;
use Sendportal\Base\Models\EmailService;

$root = dirname(__DIR__, 2);
$loader = require $root.'/vendor/autoload.php';
spl_autoload_register(static function ($class) use ($root) {
    if (str_starts_with($class, 'App\\')) {
        $path = $root.'/app/'.str_replace('\\','/',substr($class,4)).'.php';
        if (is_file($path)) require $path;
    }
}, true, true);
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $e) { fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1); });
if (config('app.url') !== 'https://localhost:19443') exit(2);
function checkMail(bool $ok, string $test): void {
    echo ($ok ? 'PASS ' : 'FAIL ').$test.PHP_EOL;
    if (!$ok) $GLOBALS['failed'] = true;
}

DB::beginTransaction();
try {
    $message = new Message(['hash'=>(string) Str::uuid(), 'recipient_email'=>'person@example.test']);
    $message->setRelation('subscriber', new Subscriber(['first_name'=>'A & B <team>', 'last_name'=>'{{unsubscribe_url}}']));
    $merger = app(MergeContentService::class);
    $html = (new ReflectionMethod($merger, 'mergeTags'))->invoke($merger, '{{first_name}} {{last_name}}', $message);
    checkMail($html === 'A &amp; B &lt;team&gt; {{unsubscribe_url}}', 'lead names stay literal, including template syntax');

    $service = EmailService::query()->firstOrFail();
    $space = $service->workspace_id;
    $uuid = (string) Str::uuid();
    $form = DB::table('audience_forms')->insertGetId([
        'workspace_id'=>$space, 'public_id'=>$uuid, 'name'=>'QA', 'headline'=>'Signup',
        'consent_text'=>'Send me updates', 'tag_id'=>1, 'email_service_id'=>$service->id,
        'from_name'=>'QA', 'from_email'=>'qa@example.test', 'active'=>true,
    ]);
    $stub = new class extends DispatchTestMessage {
        public int $calls = 0;
        public function __construct() {}
        public function testService(int $workspaceId, EmailService $emailService, MessageOptions $options): ?string {
            ++$this->calls;
            return 'test';
        }
    };
    $email = $uuid.'@example.test';
    $signup = fn () => app(AudienceController::class)->subscribe(Request::create('/join/'.$uuid,'POST',
        ['email'=>$email, 'consent'=>'yes']), $uuid, $stub);
    $signup();
    $pending = DB::table('audience_consents')->where('form_id',$form)->where('status','pending');
    $hash = $pending->value('token_hash');
    $signup();
    checkMail($hash && $pending->value('token_hash') === $hash && $stub->calls === 1, 'repeat signup preserves the link and sends once');
    DB::table('outreach_suppressions')->insert(['workspace_id'=>$space,'email'=>$email,'reason'=>'complaint','created_at'=>now(),'updated_at'=>now()]);
    $pending->update(['requested_at'=>now()->subDay()]);
    $signup();
    checkMail($stub->calls === 1, 'suppressed lead receives no confirmations');
    $sent = Message::query()->whereNotNull('sent_at')->whereHas('subscriber', fn ($query) =>
        $query->whereNull('unsubscribed_at'))->firstOrFail();
    $smtp = new App\Mail\SmtpAdapter(['host'=>'mailpit','port'=>1025]);
    $build = fn () => (new ReflectionMethod($smtp, 'resolveMessage'))->invoke($smtp,
        'Test', '<p>Hi</p>', 'news@example.test', 'QA', $sent->recipient_email);
    $mail = App\Mail\OutreachSenderContext::withReplyTo(null, $build, $sent);
    $headers = $mail->getHeaders();
    checkMail($headers->has('List-Unsubscribe-Post') && $headers->has('List-Unsubscribe')
        && $headers->has('Message-ID'), 'campaign has one-click headers and correlation');
    checkMail(!$build()->getHeaders()->has('List-Unsubscribe'), 'no header leakage to confirmation mail');
    if (!$headers->has('List-Unsubscribe')) exit(1);
    if (!Illuminate\Support\Facades\Schema::hasColumn('outreach_events','provider_reference')) {
        DB::statement('CREATE TEMP TABLE outreach_events (LIKE public.outreach_events INCLUDING ALL) ON COMMIT DROP');
        (require $root.'/database/migrations/2026_12_21_000001_index_provider_references.php')->up();
    }
    DB::statement('CREATE TEMP TABLE delivery_permissions (workspace_id bigint, subscriber_id bigint, email varchar, consented_at timestamp, evidence varchar) ON COMMIT DROP');
    $testLead = DB::table('sendportal_subscribers')->insertGetId([
        'workspace_id'=>$space, 'email'=>'p'.$email, 'hash'=>(string)Str::uuid(), 'created_at'=>now(), 'updated_at'=>now(),
    ]);
    $contact = new Message(['workspace_id'=>$space,'subscriber_id'=>$testLead,'recipient_email'=>'p'.$email]);
    checkMail(!App\Mail\Permission::confirmed($contact), 'lead import alone is not consent');
    DB::table('delivery_permissions')->insert(['workspace_id'=>$space, 'subscriber_id'=>$testLead, 'email'=>'p'.$email]);
    checkMail(App\Mail\Permission::confirmed($contact), 'documented permission matches the original address');
    $contact->recipient_email = 'other@example.test';
    checkMail(!App\Mail\Permission::confirmed($contact), 'permission never transfers to another address');
    $ref = $headers->get('Message-ID')->getId();
    $secret = bin2hex(random_bytes(32));
    config(['outreach.webhook_secret'=>$secret, 'delivery.external'=>true]);
    $sendEvent = function ($payload, $role='events') use ($secret, $sent, $app) {
        $raw = json_encode($payload, JSON_THROW_ON_ERROR);
        $key = hash_hmac('sha256', $role.':'.$sent->workspace_id, $secret);
        $ts = (string)time();
        $request = Request::create('/api/outreach/events','POST',[],[],[],[
            'CONTENT_TYPE'=>'application/json','HTTP_ACCEPT'=>'application/json',
            'HTTP_X_OUTREACH_TIMESTAMP'=>$ts,
            'HTTP_X_OUTREACH_SIGNATURE'=>hash_hmac('sha256',$ts.'.'.$raw,$key),
        ],$raw);
        return $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);
    };
    $payload = ['provider'=>'QA','event_id'=>$uuid,'event_type'=>'delivered','workspace_id'=>$sent->workspace_id,
        'message_reference'=>$ref, 'provider_reference'=>$uuid.'@relay.test','recipient'=>$sent->recipient_email,'occurred_at'=>now()->toIso8601String()];
    checkMail($sendEvent($payload,'replies')->getStatusCode() === 401, 'mailbox key cannot forge delivery events');
    checkMail($sendEvent(['workspace_id'=>$sent->workspace_id+1]+$payload)->getStatusCode() === 401, 'event signature scoped to workspace');
    checkMail($sendEvent(['recipient'=>'wrong@example.test']+$payload)->getStatusCode() === 404, 'mismatched recipient rejected');
    checkMail($sendEvent($payload)->getStatusCode() === 200 && str_contains($sendEvent($payload)->getContent(),'duplicate'), 'signed event matched once');
    $reply = ['message_reference'=>$uuid.'@relay.test','event_id'=>'reply-'.$uuid,'event_type'=>'reply','reply_from'=>$sent->recipient_email,'reply_text'=>'Yes']+$payload;
    checkMail($sendEvent($reply,'replies')->getStatusCode() === 200 && DB::table('outreach_replies')
        ->where('workspace_id',$sent->workspace_id)->where('email',strtolower($sent->recipient_email))->exists(), 'reply maps to the lead');
    config(['delivery.external'=>false]);
    $url = trim($headers->get('List-Unsubscribe')->getBodyAsString(), '<>');
    $call = function ($url, $method='POST', $data=['List-Unsubscribe'=>'One-Click']) use ($app) {
        $request = Request::create($url,$method,$data);
        return $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request)->getStatusCode();
    };
    checkMail($call($url,'GET') === 405 && $call($url,'POST',[]) === 422
        && $call($url.'a') === 404 && !$sent->subscriber->fresh()->unsubscribed_at, 'link scans and bad tokens have no effect');
    checkMail($call($url) === 204 && $call($url) === 204 && $sent->fresh()->unsubscribed_at
        && $sent->subscriber->fresh()->unsubscribed_at, 'one-click unsubscribe is stateless and idempotent');
} finally {
    DB::rollBack();
}
exit(empty($failed) ? 0 : 1);
