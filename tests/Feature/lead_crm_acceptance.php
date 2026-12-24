<?php
// Isolated QA only. Every write is rolled back.
declare(strict_types=1);

use App\Http\Controllers\LeadCrmController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('app.url') !== 'https://localhost:19443' || config('delivery.external')) exit(2);
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1); });

$owner = User::where('email','owner@example.test')->firstOrFail();
Auth::setUser($owner);
$workspace = $owner->currentWorkspaceId();
$controller = app(LeadCrmController::class);
$route = app('router')->getRoutes()->getByName('sendportal.subscribers.crm.index');
$route->bind(Request::create('/leads/manage'));
request()->setRouteResolver(static fn () => $route);
request()->setUserResolver(static fn () => $owner);
view()->share('errors', new Illuminate\Support\ViewErrorBag());
$assert = static function (bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); };
$request = static function (string $method, array $data = []) use ($owner): Request {
    $request = Request::create('/leads/manage', $method, $data);
    $request->setUserResolver(static fn () => $owner);
    return $request;
};
$make = static function (string $email) use ($workspace): int {
    return DB::table('sendportal_subscribers')->insertGetId(['workspace_id'=>$workspace,'hash'=>(string)Str::uuid(),
        'email'=>$email,'outreach_only'=>true,'created_at'=>now(),'updated_at'=>now()]);
};

DB::beginTransaction();
try {
    $email = 'crm-'.bin2hex(random_bytes(6)).'@example.test';
    $target = $make($email);
    $source = $make(strtoupper($email));
    $controller->update($request('PUT',['company'=>'Example Studio','industry'=>'Design','custom_fields'=>'{"plan":"enterprise"}',
        'daily_cap'=>'0','timezone'=>'Asia/Karachi']),$target);
    $profile = DB::table('lead_profiles')->where('workspace_id',$workspace)->where('subscriber_id',$target)->first();
    $assert($profile->company === 'Example Studio' && $profile->daily_cap === 0 && $profile->timezone === 'Asia/Karachi','Profile or send cap not saved');
    $assert(json_decode(DB::table('conversation_crm')->where('workspace_id',$workspace)->where('subscriber_id',$target)->value('custom_fields'),true)['plan'] === 'enterprise','Existing CRM custom fields not reused');
    $controller->stage($request('PUT',['stage'=>'qualified']),$target);
    $controller->note($request('POST',['body'=>'Called and requested a proposal']),$target);
    $assert(DB::table('conversation_crm')->where('workspace_id',$workspace)->where('subscriber_id',$target)->value('stage') === 'qualified','Pipeline stage not saved');
    $assert(DB::table('conversation_items')->where('workspace_id',$workspace)->where('subscriber_id',$target)->where('kind','note')->exists(),'Note missing');
    DB::table('conversation_crm')->where('workspace_id',$workspace)->where('subscriber_id',$target)->update(['assignee_id'=>$owner->id]);
    $filters = ['search'=>$email, 'stage'=>'qualified', 'owner'=>$owner->id, 'industry'=>'Design', 'status'=>'prospect'];
    $list = $controller->index($request('GET',$filters))->getOriginalContent()->getData()['leads'];
    $board = $controller->pipeline($request('GET',$filters))->getOriginalContent()->getData()['columns'];
    $assert($list->getCollection()->pluck('id')->contains($target), 'Filtered lead missing from list');
    $assert($board['qualified']->getCollection()->pluck('id')->contains($target), 'Same filtered lead missing from board');
    $assert(!$board['new']->getCollection()->pluck('id')->contains($target), 'Board showed lead in wrong stage');
    $wrongStatus = $controller->pipeline($request('GET', array_replace($filters, ['status'=>'subscribed'])))->getOriginalContent()->getData()['columns'];
    $assert(!$wrongStatus['qualified']->getCollection()->pluck('id')->contains($target), 'Board ignored subscription status');
    $controller->preferences($request('PUT',['newsletter_enabled'=>'0','follow_up_enabled'=>'1']),$source);
    DB::table('sendportal_subscribers')->where('id',$source)->update(['unsubscribed_at'=>now()]);
    $controller->merge($request('POST',['source_id'=>$source]),$target);
    $assert(DB::table('lead_profiles')->where('workspace_id',$workspace)->where('subscriber_id',$source)->value('merged_into_id') === $target,'Duplicate link missing');
    $assert(DB::table('sendportal_subscribers')->where('id',$target)->whereNotNull('unsubscribed_at')->exists(),'Opt-out was lost');
    $assert(DB::table('recipient_preferences')->where('workspace_id',$workspace)->where('subscriber_id',$target)->value('newsletter_enabled') === false,'Restrictive preference was lost');
    $assert(DB::table('sendportal_subscribers')->where('id',$source)->exists(),'Original history record was deleted');
    $assert(!App\Services\Audience\RecipientPicker::matches($workspace, [], 'list')->whereKey($source)->exists(), 'Linked duplicate is selectable');
    $assert(App\Services\Audience\RecipientPicker::matches($workspace, [], 'list')->whereKey($target)->exists(), 'Primary lead missing');
    try { $controller->merge($request('POST',['source_id'=>$source]),$target); throw new RuntimeException('Repeat merge accepted'); }
    catch (Symfony\Component\HttpKernel\Exception\HttpException $e) { $assert($e->getStatusCode() === 409,'Repeat merge returned wrong status'); }
    try { $controller->update($request('PUT',['company'=>'Invalid','custom_fields'=>'[]']),$target); throw new RuntimeException('Array custom fields accepted'); }
    catch (ValidationException $e) {}
    echo "Lead CRM rollback checks passed.\n";
} finally {
    DB::rollBack();
}
