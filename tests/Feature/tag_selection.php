<?php
// Local QA only. No queue calls or network access. Draft messages roll back.
declare(strict_types=1);

use App\Http\Controllers\CampaignWorkbenchController;
use App\Models\User;
use App\Services\Audience\AudienceTags;
use App\Services\Audience\NewsletterAudience;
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
    $check = static function ($condition, $why) {
        if (!$condition) throw new RuntimeException($why);
    };
    $labels = AudienceTags::parse('Qualified, Retail, retail, Newsletter');
    $check($labels === ['Qualified','Retail','Newsletter'], 'Normalize duplicate tags');
    $list->labels = '["North"]';
    $list->save();
    $members = [];
    foreach (['buyer','student','blocked','prospect'] as $name) {
        $lead = Subscriber::forceCreate([
            'workspace_id'=>$workspace, 'email'=>"$name-$run@example.test",
            'outreach_only'=>$name === 'prospect', 'unsubscribed_at'=>$name === 'blocked' ? now() : null,
        ]);
        $lead->tags()->attach($list->id);
        $members[$name] = $lead->id;
        AudienceTags::saveLead($workspace, $lead->id, $name === 'student' ? ['Unqualified'] : ['Qualified','Retail']);
    }
    $data = ['filter_tags'=>['North','Qualified'], 'tag_mode'=>'all','filter_lists'=>[$list->id]];
    $pick = fn ($params) => AudienceTags::filter(NewsletterAudience::eligible($workspace), $workspace, $params, 'campaign')->orderBy('id')->pluck('id')->all();
    $check($pick($data) === [$members['buyer']], 'All selected tags and delivery exclusions');
    $check($pick(['tag_mode'=>'any']+$data) === [$members['buyer'],$members['student']], 'At least one tag');
    $check($pick(['filter_tags'=>['unqualified']]+$data) === [$members['student']], 'Unqualified is still eligible');
    $check($pick(['filter_tags'=>['retail']]+$data) === [$members['buyer']], 'Custom label');
    $check($pick(['filter_tags'=>['unknown']]+$data) === [], 'No matches');
    $picker = ['all_matches'=>'1','match_query'=>$run,'except_ids'=>[$members['student']],'filter_lists'=>[$list->id]];
    $check(App\Services\Audience\RecipientPicker::selected($workspace, $picker, 'campaign')->pluck('id')->all() === [$members['buyer']], 'Filtered select all');
    $sequence = DB::table('outreach_sequences')->insertGetId(['name'=>$run,'workspace_id'=>$workspace,'active'=>false]);
    $count = app(App\Outreach\EnrollRecipients::class)->enroll($workspace,$sequence,['picker'=>$picker]);
    $check($count === 2, 'Outreach includes prospect, excludes opt-out and exception');
    $picker['tags'] = [$list->id];
    $picker['recipients'] = 'picked';
    $picker['behaviour'] = 'draft';
    $dispatch = app(Sendportal\Base\Http\Controllers\Campaigns\CampaignDispatchController::class);
    $check($dispatch instanceof App\Http\Controllers\TargetedDispatchController, 'Dispatch controller binding');
    $form = App\Http\TargetedDispatchRequest::create('/campaigns/'.$campaign->id.'/send','PUT',$picker);
    $form->setContainer($app)->setRedirector(app('redirect'));
    $form->validateResolved();
    $dispatch->send($form, $campaign->id);
    $campaign->refresh();
    $check($campaign->picked_leads !== null && !$campaign->send_to_all, 'Selection persisted safely');
    $check(NewsletterAudience::forCampaign($campaign)->pluck('id')->all() === [$members['buyer']], 'Frozen recipients');
    Subscriber::whereKey($members['buyer'])->update(['unsubscribed_at'=>now()]);
    $check(!NewsletterAudience::forCampaign($campaign)->exists(), 'Late opt-out');
    echo "PASS: campaign draft, filtered select all, exclusions, outreach enrollment and late opt-out\n";
    echo "PASS: qualification, custom lead and list tags, both modes, delivery exclusions\n";
} finally {
    DB::rollBack();
}
