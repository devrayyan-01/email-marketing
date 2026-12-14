<?php
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Http\Controllers\WorkflowStatusController;
$user = App\Models\User::where('email','owner@example.test')->firstOrFail();
Illuminate\Support\Facades\Auth::setUser($user);
$workspace = $user->currentWorkspaceId();
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
});
function req($data) {global $user; $r=Request::create('/','POST',$data); $r->setUserResolver(fn()=>$user);return $r;}
function check($ok,$msg){if (!$ok) throw new Exception($msg);}
DB::beginTransaction();
try {
    $c = app(WorkflowStatusController::class);
    foreach (['contact'=>'sendportal_subscribers','campaign'=>'sendportal_campaigns'] as $scope=>$table) {
        $row=DB::table($table)->where('workspace_id',$workspace)->first();
        $name='Status acceptance '.bin2hex(random_bytes(5));
        $c->store(req(['name'=>$name]),$scope);
        $status=DB::table('workflow_statuses')->where('workspace_id',$workspace)->where('scope',$scope)->where('name',$name)->value('id');
        $c->assign(req(['workflow_status_id'=>$status]),$scope,$row->id);
        check((int)DB::table($table)->where('id',$row->id)->value('workflow_status_id')===$status,'Status not assigned');
        $c->rename(req(['status_id'=>$status, 'name'=>$name.' revised']),$scope);
        check(DB::table('workflow_statuses')->where('id',$status)->value('name')===$name.' revised','Name unchanged');
        check(DB::table($table)->where('id',$row->id)->value('workflow_status_id')===$status,'Rename lost assignment');
        try {
            $c->rename(req(['status_id'=>$status, 'name'=>'Wrong scope']), $scope==='campaign'?'contact':'campaign');
            throw new Exception('Cross-scope rename accepted');
        } catch (Illuminate\Validation\ValidationException $expected) {}
        try { $c->assign(req(['workflow_status_id'=>$status]),$scope==='campaign'?'contact':'campaign',$row->id);throw new Exception('Cross-scope assignment accepted'); }
        catch (Illuminate\Validation\ValidationException $expected) {}
        $c->assign(req(['workflow_status_id'=>null]),$scope,$row->id);
        check(DB::table($table)->where('id',$row->id)->value('workflow_status_id')===null,'Status not cleared');
    }
    foreach (['/subscribers'=>'Leads','/subscribers/create'=>'Create lead','/tags'=>'Target list','/campaigns'=>'Planning status'] as $url=>$label) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $res=$kernel->handle(Request::create($url));
        DB::disableQueryLog();
        if ($url === '/subscribers') {
            $tagLoads = collect(DB::getQueryLog())->pluck('query')->filter(
                fn ($sql) => str_contains($sql, 'pivot_subscriber_id') && str_contains($sql, 'sendportal_tags')
            );
            check($tagLoads->isNotEmpty(), 'Missing eager-loaded lead tags');
            check(!collect(DB::getQueryLog())->pluck('query')->contains(
                fn ($sql) => str_contains($sql, 'sendportal_tags') && str_contains($sql, 'subscribers_count')
            ),
                'Lead rows recounted all subscribers for every attached tag');
        }
        check($res->getStatusCode()===200 && str_contains($res->getContent(),$label),"Page missing expected label on ".$url." HTTP ".$res->getStatusCode());
    }
    echo "Workspace statuses created, renamed, assigned, cleared, rejected for wrong scope. Leads, Add lead, Lists and tags targeting, and Campaigns pages rendered.\n";
} finally {DB::rollBack();}
