<?php
// Isolated QA only. All lead changes roll back.
declare(strict_types=1);

use App\Http\Controllers\CountryImportController;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Http\Requests\SubscribersImportRequest;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Repositories\Subscribers\SubscriberTenantRepositoryInterface;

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
if (config('app.url') !== 'https://localhost:19443') exit(2);
set_exception_handler(static function (Throwable $e) { fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1); });

$user = User::where('email','owner@example.test')->firstOrFail();
Auth::setUser($user);
$workspace = $user->currentWorkspaceId();
$prefix = bin2hex(random_bytes(6));
$email = $prefix.'@example.test';
$second = $prefix.'-two@example.test';
$import = function (array $fields, string $address) use ($app) {
    $request = SubscribersImportRequest::create('/subscribers/import', 'POST', $fields, [], [
        'file'=>UploadedFile::fake()->createWithContent('leads.csv', "email,first_name\n$address,QA\n"),
    ]);
    $request->setContainer($app)->setRedirector(app('redirect'));
    app(CountryImportController::class)->store($request);
};
$assertStatus = function (string $address, string $expected) use ($workspace) {
    $lead = Subscriber::where('workspace_id', $workspace)->where('email', $address)->firstOrFail();
    $status = DB::table('workflow_statuses')->where('workspace_id', $workspace)->where('scope', 'contact')
        ->where('id', $lead->workflow_status_id)->value('normalized');
    if ($status !== $expected) throw new Exception("Expected $expected, got ".($status ?? 'null'));
    return $lead;
};

DB::beginTransaction();
try {
    if (!Illuminate\Support\Facades\Schema::hasColumn('sendportal_subscribers','outreach_only')) {
        (require $root.'/database/migrations/2026_12_21_000003_separate_prospects_from_subscriptions.php')->up();
    }
    $repo = app(SubscriberTenantRepositoryInterface::class);
    $repo->store($workspace, ['email'=>$email]);
    $lead = $assertStatus($email, 'qualified');
    $lead->unsubscribed_at = now()->subDay();
    $lead->save();
    $import(['qualification'=>'unqualified'], "$email,QA\n$second");
    if (!$assertStatus($email, 'unqualified')->unsubscribed_at) throw new Exception('Lost opt-out');
    $other = $assertStatus($second, 'unqualified');
    if (!$other->outreach_only) throw new Exception('First contact treated as a subscriber');
    $third = $prefix.'-three@example.test';
    $import(['contact_type'=>'subscribed'], $third);
    if ($assertStatus($third, 'qualified')->outreach_only) throw new Exception('Lost subscription');
    $valid = new ReflectionMethod(App\Mail\DispatchSubscribedMessage::class,'isValidMessage');
    $dispatch = app(App\Mail\DispatchSubscribedMessage::class);
    config(['delivery.external'=>true]);
    $allows = function ($address) use ($workspace,$valid,$dispatch) {
        $lead = Subscriber::where('workspace_id',$workspace)->where('email',$address)->firstOrFail();
        $message = new Sendportal\Base\Models\Message(['workspace_id'=>$workspace, 'subscriber_id'=>$lead->id, 'recipient_email'=>$address]);
        $message->id = -100;
        return $valid->invoke($dispatch,$message);
    };
    if (!$allows($third) || $allows($second) || $allows($email)) throw new Exception('Incorrect newsletter recipients');
    $request = Illuminate\Http\Request::create('/audience/lists','POST',[
        'name'=>$prefix,'purpose'=>'cold','lead_ids'=>[$other->id,$assertStatus($third, 'qualified')->id],
    ]);
    $request->setUserResolver(fn ()=>$user);
    $audience = app(App\Http\Controllers\AudienceController::class);
    $audience->storeList($request);
    $tag = DB::table('sendportal_tags')->where('workspace_id',$workspace)->where('name',$prefix)->sole();
    if (($tag->purpose ?? '') !== 'cold') throw new Exception('Missing cold list purpose');
    $enroll = app(App\Outreach\EnrollRecipients::class);
    $sequence = DB::table('outreach_sequences')->insertGetId(['name'=>$prefix,'workspace_id'=>$workspace,'active'=>true]);
    if ($enroll->enroll($workspace,$sequence,['tag_id'=>$tag->id]) !== 1) throw new Exception('Mixed cold list');
    $enrollment = DB::table('outreach_enrollments')->where('sequence_id',$sequence)->sole();
    if ($enrollment->subscriber_id !== $other->id) throw new Exception('Wrong initial recipient');
    DB::table('outreach_sequence_messages')->insert(['message_id'=>-100,'enrollment_id'=>$enrollment->id,'step_id'=>-1]);
    if (!$allows($second) || $allows($third)) throw new Exception('Initial outreach mismatch');
    DB::table('outreach_sequences')->where('id',$sequence)->update(['active'=>false]);
    if ($allows($second)) throw new Exception('Paused sequence still sends');
    DB::table('outreach_sequence_messages')->where('message_id',-100)->delete();
    $request->merge(['purpose'=>'newsletter']);
    $audience->updatePurpose($request,$tag->id);
    if ($enroll->enroll($workspace,$sequence,['tag_id'=>$tag->id]) !== 1 || $allows($second)) throw new Exception('Newsletter list promoted prospect');
    echo "PASS cold outreach, list types, paused sequence, newsletter exclusion, subscribed lead without extra evidence\n";
    DB::table('outreach_suppressions')->insert(['workspace_id'=>$workspace, 'email'=>$third, 'reason'=>'complaint', 'created_at'=>now(), 'updated_at'=>now()]);
    if ($allows($third)) throw new Exception('Complaint ignored');
    config(['delivery.external'=>false]);
    $other->first_name = 'Changed';
    $other->save();
    $assertStatus($second, 'unqualified');
    $import(['qualification'=>'qualified'], $email);
    if (!$assertStatus($email, 'qualified')->unsubscribed_at) throw new Exception('Reactivated lead');
    $assertStatus($second, 'unqualified');
    $import(['contact_type'=>'subscribed'], $second);
    if (!$assertStatus($second, 'qualified')->outreach_only) throw new Exception('Silent promotion on reimport');
    $import([], $second);
    $assertStatus($second, 'qualified');
    try {
        $import(['qualification'=>'arbitrary'], $second);
        throw new Exception('Invalid qualification accepted');
    } catch (ValidationException $e) {
        if (!isset($e->errors()['qualification'])) throw $e;
    }
    $assertStatus($second, 'qualified');
    $form = Sendportal\Base\Http\Requests\SubscriberRequest::create('/subscribers','POST',[
        'email'=>'manual-'.$email, 'contact_type'=>'prospect',
    ]);
    $form->setContainer($app)->setRedirector(app('redirect'));
    app(App\Http\Controllers\SubscriberCountryController::class)->store($form);
    $manual = $assertStatus('manual-'.$email,'qualified');
    if (!$manual->outreach_only || $manual->unsubscribed_at) throw new Exception('Manual prospect classified incorrectly');
    $form->merge(['email'=>$email,'contact_type'=>'prospect']);
    $form->setValidator(validator($form->all(),['email'=>'required|email']));
    try {
        app(App\Http\Controllers\SubscriberCountryController::class)->update($form,$lead->id);
        throw new Exception('Lead edit silently removed opt-out');
    } catch (ValidationException $e) {
        if (!isset($e->errors()['contact_type'])) throw $e;
    }
    if (!app(Sendportal\Base\Pipelines\Campaigns\CreateMessages::class) instanceof App\Mail\CreateNewsletterMessages
        || !$repo instanceof App\Services\LeadRepository) throw new Exception('Missing bindings');
    foreach (['subscribed'=>0,'prospect'=>1] as $status=>$expected) {
        $page = $repo->paginate($workspace, 'email', [], 50, ['name'=>$manual->email,'status'=>$status]);
        if ($page->total() !== $expected) throw new Exception("Incorrect filter $status");
    }
    $import(['labels'=>'Newsletter, Unqualified, Retail'], $email);
    $updated = $assertStatus($email,'unqualified');
    if (!$updated->unsubscribed_at || $updated->labels !== '["Retail"]') throw new Exception('CSV tags lost opt-out or label');
    $form->merge(['labels'=>'Qualified, Newsletter, Wholesale']);
    app(App\Http\Controllers\SubscriberCountryController::class)->update($form,$lead->id);
    $updated = $assertStatus($email,'qualified');
    if (!$updated->unsubscribed_at || $updated->labels !== '["Wholesale"]') throw new Exception('Lead tag edit lost opt-out or label');
    foreach (['Wholesale'=>1,'Qualified'=>1,'Unqualified'=>0] as $tag=>$count) {
        $page = $repo->paginate($workspace, 'email', [], 50, ['name'=>$email,'filter_tags'=>[$tag]]);
        if ($page->getCollection()->contains('id',$lead->id) !== (bool) $count) throw new Exception("Wrong tag filter $tag");
    }
    $bare = \Sendportal\Base\Http\Requests\SubscriberRequest::create('/subscribers','POST',['email'=>'BARE-'.strtoupper($email), 'country'=>'GB']);
    $bare->setContainer($app)->setRedirector(app('redirect'));
    $editor = app(App\Http\Controllers\SubscriberCountryController::class);
    $editor->store($bare);
    $prospect = $assertStatus('bare-'.$email,'qualified');
    if (!$prospect->outreach_only || $prospect->unsubscribed_at) throw new Exception('Missing tags caused an opt-out');
    if (DB::table('sendportal_subscribers')->where('id',$prospect->id)->value('meta->country_code') !== 'GB') {
        throw new Exception('Case normalization lost country');
    }
    $import(['labels'=>'Newsletter, Unqualified'],strtoupper($prospect->email));
    if (!$assertStatus($prospect->email,'unqualified')->outreach_only) throw new Exception('CSV case variant changed email type');
    $bare->merge(['email'=>$prospect->email,'first_name'=>'Jo']);
    $bare->setValidator(validator($bare->all(),['email'=>'required|email','first_name'=>'string']));
    $editor->update($bare,$prospect->id);
    if ($prospect->refresh()->unsubscribed_at) throw new Exception('Profile-only update caused an opt-out');
    echo "PASS: untagged manual entry, country and case-insensitive reimport\n";
    echo "PASS CSV and manual label changes preserve opt-outs and filter results\n";
    echo "PASS manual entry, existing opt-out, broadcast binding and lead filters\n";
    echo "PASS individual and CSV defaults, both choices, updates, opt-outs, invalid input and untouched rows\n";
} finally {
    DB::rollBack();
}
