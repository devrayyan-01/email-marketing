<?php
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Models\Tag;
use Sendportal\Base\Models\Campaign;
use App\Http\Controllers\AudienceController;
$user = App\Models\User::where('email','owner@example.test')->firstOrFail();
Auth::guard('web')->setUser($user);
$workspace = $user->currentWorkspaceId();
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
});
DB::beginTransaction();
try {
    $request = function($data) use($user) {
        $r = Request::create('/audience','POST',$data);
        $r->setUserResolver(fn()=>$user);
        return $r;
    };
    $aud=app(AudienceController::class);
    $run = bin2hex(random_bytes(6));
    $active = Subscriber::forceCreate(['workspace_id'=>$workspace, 'email'=>"active-$run@example.test"]);
    $off = Subscriber::forceCreate(['workspace_id'=>$workspace, 'email'=>"off-$run@example.test", 'unsubscribed_at'=>now()]);
    $active->forceFill(['first_name'=>'Lara','last_name'=>$run])->save();
    $results=$aud->leads($request(['q'=>"Lara $run"]))->getData(true);
    if ($results['total']!==1 || $results['items'][0]['email']!==$active->email) throw new Exception('Missing name suggestions');
    $aud->storeList($request(['name'=>"Search $run",'all_matches'=>1,'match_query'=>$run,'except_ids'=>[$off->id]]));
    $picked=Tag::where('workspace_id',$workspace)->where('name',"Search $run")->firstOrFail();
    if ($picked->subscribers()->get()->modelKeys()!==[$active->id]) throw new Exception('Select matching leads except one');
    $aud->storeList($request(['name'=>"Picker $run",'lead_ids'=>[$active->id,$off->id],'members'=>$active->email]));
    if (Tag::where('name',"Picker $run")->firstOrFail()->subscribers()->count()!==2) throw new Exception('Picked and pasted duplicates');
    try {
        $aud->storeList($request(['name'=>"Missing $run",'lead_ids'=>[2147483647]]));
        throw new Exception('Missing lead accepted');
    } catch (Illuminate\Validation\ValidationException $expected) {}
    $aud->storeList($request(['name'=>"Combined $run",'all_matches'=>1,'match_query'=>"Lara $run",'members'=>$off->email]));
    if (Tag::where('name',"Combined $run")->firstOrFail()->subscribers()->count()!==2) throw new Exception('Pasted and filtered');
    $allCount = Subscriber::where('workspace_id',$workspace)->count();
    $start = microtime(true);
    $aud->storeList($request(['name'=>"Entire $run",'all_matches'=>1]));
    if (Tag::where('name',"Entire $run")->firstOrFail()->subscribers()->count()!==$allCount) throw new Exception('Workspace selection');
    printf("Stored all %d workspace leads in %.3f seconds.\n", $allCount, microtime(true) - $start);
    $name='Audience test '.uniqid();
    $aud->storeList($request(['name'=>$name,'members'=>$active->email."\n".$off->email]));
    $list=Tag::where('workspace_id',$workspace)->where('name',$name)->firstOrFail();
    if($list->subscribers()->count()!==2) throw new Exception('List membership');
    $aud->storeSegment($request(['name'=>$name,'source_tag_id'=>$list->id]), app(App\Services\Audience\SegmentMembership::class));
    $target=DB::table('audience_segments')->where('source_tag_id',$list->id)->value('target_tag_id');
    $tag=Tag::findOrFail($target);
    if($tag->subscribers()->count()!==1 || !$tag->subscribers->contains($active->id)) throw new Exception('Eligible segment membership');
    $service=DB::table('sendportal_email_services')->where('workspace_id',$workspace)->where('name','Local preview')->value('id');
    foreach ([$list->id, $target] as $target) {
        $name = 'Target '.$target.' '.$run;
        $r=Sendportal\Base\Http\Requests\CampaignStoreRequest::create('/campaigns','POST',[
            'target_list'=>$target,'name'=>$name,'subject'=>'Draft acceptance','from_name'=>'Test','from_email'=>'test@example.test',
            'email_service_id'=>$service,'content'=>'<p>Preview</p>']);
        $r->setContainer($app)->setRedirector(app('redirect'));
        $r->validateResolved();
        $controller=app(App\Http\Controllers\CampaignWorkbenchController::class);
        $controller->store($r);
        $campaign=Campaign::where('workspace_id',$workspace)->where('name',$name)->firstOrFail();
        if(!$campaign->draft || $campaign->send_to_all || !$campaign->tags->contains($target) || $campaign->tags->count()!==1) throw new Exception('Wrong campaign audience');
        $kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);
        $response=$kernel->handle(Request::create(route('sendportal.campaigns.preview',$campaign->id)));
        $doc=new DOMDocument(); @$doc->loadHTML($response->getContent()); $xp=new DOMXPath($doc);
        if($response->getStatusCode()!==200 || $xp->query("//input[@name='tags[]' and @value='$target' and @checked]")->length!==1) throw new Exception('Target missing in preview');
    }
    echo "List creation, stored contacts, opt-out exclusion, segment targeting and draft recipient review passed.\n";
} finally { DB::rollBack(); }
