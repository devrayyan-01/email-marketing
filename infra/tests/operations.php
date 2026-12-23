<?php
use Illuminate\Support\Facades\DB;
use App\Mail\SendControl;
use Carbon\CarbonImmutable;
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('app.url') !== 'https://localhost:19443' || config('delivery.external')) exit(2);
function checkOp($ok,$label) { if (!$ok) throw new RuntimeException($label); echo "PASS $label\n"; }
DB::beginTransaction();
try {
    $m = DB::table('sendportal_messages')->whereNotNull('sent_at')->whereNotNull('subscriber_id')->first();
    if (!$m) throw new RuntimeException('Requires a local send fixture');
    $now = CarbonImmutable::parse($m->sent_at,'UTC')->addSecond();
    $w = $m->workspace_id;
    SendControl::configure($w,true,1);
    checkOp(SendControl::hold($m,$now)['reason']==='workspace_paused','emergency stop');
    checkOp(!SendControl::paused($w+1000000),'workspace isolation');
    SendControl::configure($w,false,1);
    checkOp(SendControl::hold($m,$now)['reason']==='contact_limit','rolling frequency cap');
    DB::table('lead_profiles')->updateOrInsert(['workspace_id'=>$w,'subscriber_id'=>$m->subscriber_id],['daily_cap'=>500]);
    checkOp(SendControl::hold($m,$now)['reason']==='contact_limit','lead settings cannot raise the workspace limit');
    DB::table('lead_profiles')->where('workspace_id',$w)->where('subscriber_id',$m->subscriber_id)->update(['daily_cap'=>null]);
    SendControl::configure($w,false,null);
    checkOp(!SendControl::hold($m,$now),'no cap configured');
    SendControl::configure($w,false,1);
    checkOp(!SendControl::hold($m,$now->addYears(2)),'expired frequency window');
    $owner = App\Models\User::findOrFail(DB::table('workspaces')->where('id',$w)->value('owner_id'));
    $owner->switchToWorkspace(App\Models\Workspace::findOrFail($w));
    Illuminate\Support\Facades\Auth::setUser($owner);
    $controller = app(App\Http\Controllers\OperationsController::class);
    $blocked = function ($label) use ($controller,$m) {
        try { $controller->retry($m->id); }
        catch (Illuminate\Validation\ValidationException $e) { checkOp(true,$label); return; }
        throw new RuntimeException($label);
    };
    SendControl::record($m,'Test failure',true);
    $blocked('already sent cannot retry');
    DB::table('sendportal_messages')->where('id',$m->id)->update(['sent_at'=>null, 'queued_at'=>now()]);
    SendControl::configure($w,true,null);
    $blocked('emergency stop prevents retry');
    SendControl::configure($w,false,null);
    DB::table('smtp_handoffs')->insert(['workspace_id'=>$w,'message_id'=>$m->id,
        'attempt'=>(string)Illuminate\Support\Str::uuid(),'started_at'=>now()]);
    $blocked('unconfirmed SMTP handoff prevents retry');
    DB::table('smtp_handoffs')->where('message_id',$m->id)->delete();
    $controller->retry($m->id);
    checkOp(DB::table('outreach_deferred_messages')->where('message_id',$m->id)->where('reason','operator_retry')->count()===1,'one operator retry scheduled');
    $blocked('duplicate retry blocked');
} finally { DB::rollBack(); }
