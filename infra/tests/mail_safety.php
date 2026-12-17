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
} finally {
    DB::rollBack();
}
exit(empty($failed) ? 0 : 1);
