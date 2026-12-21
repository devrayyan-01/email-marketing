<?php
// Local QA only. No queue calls or network access. Draft messages roll back.
declare(strict_types=1);

use App\Http\Controllers\CampaignWorkbenchController;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Http\Requests\CampaignStoreRequest;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Models\Tag;
use Sendportal\Base\Pipelines\Campaigns\CreateMessages;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('app.url') !== 'https://localhost:19443' || config('delivery.external')) exit(2);
set_exception_handler(static function (Throwable $e) { fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1); });
$user = User::where('email','owner@example.test')->firstOrFail();
auth()->setUser($user);
$workspace = $user->currentWorkspaceId();
$run = bin2hex(random_bytes(5));
DB::beginTransaction();
try {
    $makeList = fn ($key, $type) => Tag::forceCreate([
        'workspace_id'=>$workspace, 'name'=>"$key-$run", 'purpose'=>$type,
    ]);
    $list = $makeList('main', 'mixed');
    $second = $makeList('also', 'newsletter');
    $cold = $makeList('cold', 'cold');
    $request = CampaignStoreRequest::create('/campaigns','POST',[
        'target_list'=>$list->id, 'name'=>"Review $run", 'subject'=>'Newsletter',
        'from_name'=>'Test', 'from_email'=>'test@example.test', 'content'=>'<p>Preview</p>',
        'email_service_id'=>DB::table('sendportal_email_services')->where('workspace_id',$workspace)->value('id'),
    ]);
    $request->setContainer($app)->setRedirector(app('redirect'));
    $request->validateResolved();
    $controller = app(CampaignWorkbenchController::class);
    $controller->store($request);
    $campaign = Campaign::where('workspace_id',$workspace)->where('name',"Review $run")->firstOrFail();
    $before = $controller->preview($campaign->id)->getData()['subscriberCount'];
    $member = fn ($key,$extra=[]) => Subscriber::forceCreate($extra + [
        'workspace_id'=>$workspace, 'email'=>"$key-$run@example.test",
    ]);
    $reader = $member('reader');
    $other = $member('other');
    $prospect = $member('cold', ['outreach_only'=>true]);
    $off = $member('off', ['unsubscribed_at'=>now()]);
    $blocked = $member('blocked');
    DB::table('outreach_suppressions')->insert([
        'workspace_id'=>$workspace,'email'=>$blocked->email,'reason'=>'complaint','created_at'=>now(),'updated_at'=>now(),
    ]);
    $list->subscribers()->sync([$reader->id,$prospect->id,$off->id,$blocked->id]);
    $second->subscribers()->sync([$reader->id,$other->id]);
    $cold->subscribers()->sync([$reader->id,$prospect->id]);
    $errors = [];
    $data = $controller->preview($campaign->id)->getData();
    $delta = $data['subscriberCount'] - $before;
    if ($delta !== 2) $errors[] = "all: $delta instead of 2";
    $tags = collect($data['tags'])->keyBy('id');
    if ($tags->has($cold->id)) $errors[] = 'cold list offered for broadcast';
    if (($tags[$list->id]->eligible_count ?? null) !== 1 || ($tags[$second->id]->eligible_count ?? null) !== 2) {
        $errors[] = 'per-list counts do not match newsletter membership';
    }
    $campaign->tags()->sync([$list->id,$second->id,$cold->id]);
    $campaign->refresh();
    $campaign->save_as_draft = true;
    if ($campaign->active_subscriber_count !== 2) $errors[] = 'quota count includes ineligible leads';
    $pipeline = app(CreateMessages::class);
    $pipeline->handle($campaign, fn ($item) => $item);
    $actual = $campaign->messages()->orderBy('subscriber_id')->pluck('subscriber_id')->all();
    if ($actual !== [$reader->id,$other->id]) $errors[] = 'draft messages included wrong audience or duplicate';
    if (!$campaign->allDraftsCreated()) $errors[] = 'finished draft still incomplete';
    if ($errors) throw new Exception(implode(', ', $errors));
    echo "PASS newsletter totals, list counts, cold list exclusion, overlap, suppression and draft recipients\n";
} finally {
    DB::rollBack();
}
