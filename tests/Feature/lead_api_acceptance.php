<?php

declare(strict_types=1);

use App\Models\ApiToken;
use App\Models\User;
use App\Services\Audience\NewsletterAudience;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Models\Tag;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('app.url') !== 'https://localhost:19443' || config('delivery.external')) exit(2);
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
});

$user = User::where('email','owner@example.test')->firstOrFail();
$workspace = $user->currentWorkspaceId();
$run = bin2hex(random_bytes(6));
$email = "api-$run@example.test";
$kernel = $app->make(Kernel::class);
$check = static function (bool $ok, string $reason): void {
    if (!$ok) throw new RuntimeException($reason);
};

DB::beginTransaction();
try {
    $secret = bin2hex(random_bytes(24));
    ApiToken::create(['workspace_id'=>$workspace, 'created_by'=>$user->id,
        'api_token'=>'sha256:'.hash('sha256',$secret), 'description'=>"QA $run"]);
    $call = static function (string $method, array $data = [], string $suffix = '', int $expected = 200) use ($secret, $kernel): array {
        $request = Request::create('/api/v1/subscribers'.$suffix, $method, $data, [], [], [
            'HTTP_AUTHORIZATION'=>'Bearer '.$secret, 'HTTP_ACCEPT'=>'application/json',
        ]);
        $response = $kernel->handle($request);
        if ($response->getStatusCode() !== $expected) {
            throw new RuntimeException("$method $suffix returned ".$response->getStatusCode().", expected $expected");
        }
        return $response->getData(true)['data'] ?? [];
    };
    $created = $call('POST', ['email'=>$email], '', 201);
    $lead = Subscriber::where('workspace_id',$workspace)->where('email',$email)->sole();
    $check((bool)$lead->outreach_only && !$lead->unsubscribed_at, 'A first-time API lead must start as a prospect');
    $check(!NewsletterAudience::eligible($workspace)->whereKey($lead->id)->exists(), 'Prospect entered a newsletter');
    $check(($created['subscription_state'] ?? null) === 'prospect', 'Missing prospect state in API response');
    $check(DB::table('workflow_statuses')->where('id',$lead->workflow_status_id)->value('normalized') === 'qualified', 'Default qualification');
    $check(isset($call('GET')[0]['subscription_state']), 'Missing state on API listing');
    $path = '/'.$lead->id;
    $check($call('GET', [], $path)['subscription_state'] === 'prospect', 'GET state');
    $list = Tag::forceCreate(['workspace_id'=>$workspace, 'name'=>"North $run", 'purpose'=>'newsletter']);
    $updated = $call('POST', ['email'=>strtoupper($email), 'tags'=>[$list->id]]);
    $check($updated['id'] === $lead->id && $updated['subscription_state'] === 'prospect', 'List or case change promoted a prospect');
    $lead->outreach_only = false;
    $lead->save();
    $check($call('PUT', ['email'=>$email,'first_name'=>'Jo'], $path)['subscription_state'] === 'subscribed', 'Profile edit changed subscription');
    $at = now()->subDay()->toDateTimeString();
    $check($call('PUT', ['email'=>$email,'unsubscribed_at'=>$at], $path)['subscription_state'] === 'unsubscribed', 'Opt-out state');
    foreach (['PUT'=>$path,'POST'=>''] as $method=>$suffix) {
        $call($method, ['email'=>$email,'unsubscribed_at'=>null], $suffix);
        $check($lead->refresh()->unsubscribed_at?->toDateTimeString() === $at, "$method cleared opt-out");
    }
    $call('POST', ['email'=>$email, 'tags'=>[PHP_INT_MAX]], '', 422);
    $check($lead->tags()->whereKey($list->id)->exists(), 'Invalid list changed membership');
    $call('POST', ['email'=>$email, 'tags'=>[2147483647]], '', 422);
    $legacy = "Legacy-$run@example.test";
    $lead->email = $legacy;
    $lead->save();
    $form = DB::table('audience_forms')->insertGetId([
        'workspace_id'=>$workspace, 'public_id'=>(string) Illuminate\Support\Str::uuid(), 'active'=>true,
        'name'=>"Join $run", 'headline'=>'Join', 'consent_text'=>'Local check', 'tag_id'=>$list->id,
        'email_service_id'=>DB::table('sendportal_email_services')->where('workspace_id',$workspace)->value('id'),
        'from_name'=>'QA', 'from_email'=>'sender@example.test', 'created_at'=>now(), 'updated_at'=>now(),
    ]);
    $confirm = static function ($requested) use ($workspace,$legacy,$form) {
        $token = bin2hex(random_bytes(26));
        DB::table('audience_consents')->insert([
            'form_id'=>$form, 'workspace_id'=>$workspace, 'email'=>strtolower($legacy), 'status'=>'pending',
            'requested_at'=>$requested, 'expires_at'=>now()->addHour(), 'token_hash'=>hash('sha256',$token),
            'consent_text'=>'Local check', 'created_at'=>now(), 'updated_at'=>now(),
        ]);
        app(App\Http\Controllers\AudienceController::class)->confirm(Request::create('/confirm','POST'), $token);
    };
    try {
        $confirm(now()->subDays(2));
        throw new RuntimeException('An old confirmation undid a later opt-out');
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
        $check($e->getStatusCode() === 410, 'Unexpected confirmation error');
    }
    $check($lead->refresh()->unsubscribed_at !== null, 'Stale token changed existing lead');
    $confirm(now());
    $check(!$lead->refresh()->unsubscribed_at && !$lead->outreach_only, 'Fresh confirmation failed');
    $check(Subscriber::where('workspace_id',$workspace)->whereRaw('lower(email) = lower(?)',[$legacy])->count() === 1,
        'Case variant created a duplicate lead');
    echo "PASS: stale confirmation rejected and fresh signup restored the same lead\n";
    echo "PASS: API first contact, newsletter isolation, tags, case, profile edits and opt-outs\n";
} finally {
    DB::rollBack();
}
