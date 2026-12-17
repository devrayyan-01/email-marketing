<?php
// Never connect to a provider. All settings are scoped to this process and rolled back.
declare(strict_types=1);

use App\Http\Controllers\DeliveryModeController;
use App\Mail\DeliveryPolicy;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

$root = dirname(__DIR__,2);
require $root.'/vendor/autoload.php';
spl_autoload_register(static function ($class) use ($root) {
    if (str_starts_with($class, 'App\\')) {
        $path = $root.'/app/'.str_replace('\\','/',substr($class,4)).'.php';
        if (is_file($path)) require $path;
    }
}, true, true);
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('app.url') !== 'https://localhost:19443') exit(2);
set_exception_handler(static function (Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL); exit(1); });
$user = User::where('email','owner@example.test')->firstOrFail();
auth()->setUser($user);
$id = $user->currentWorkspaceId();
$addr = 'test@recipient.org';
$policy = tempnam(sys_get_temp_dir(),'mode-');
config(['delivery.policy'=>$policy]);
$set = function ($mode, $workspace = null) use ($user, $id) {
    $request = Request::create('/delivery-mode','POST',['mode'=>$mode,'workspace_id'=>$workspace ?? $id]);
    $request->setUserResolver(fn ()=>$user);
    app(DeliveryModeController::class)->update($request);
};
$blocked = function (Closure $attempt) {
    try {
        $attempt();
    } catch (DomainException|ValidationException|HttpException $expected) {
        return;
    }
    throw new Exception('Unsafe operation allowed on line '.debug_backtrace()[0]['line']);
};
DB::beginTransaction();
try {
    if (!Illuminate\Support\Facades\Schema::hasColumn('workspaces','delivery_mode')) {
        (require $root.'/database/migrations/2026_12_21_000004_workspace_delivery_mode.php')->up();
    }
    $rules = ['mode'=>'live','authentication_verified'=>true,'feedback_verified'=>true,'pilot'=>[$addr],
        'workspaces'=>[$id=>['from'=>['news@sender.org'],'endpoints'=>['smtp.sender.org:587']]]];
    $write = fn ($overrides) => file_put_contents($policy,json_encode($overrides+$rules));
    $write([]);
    $blocked(fn ()=>$set('live'));
    config(['delivery.external'=>true]);
    $recipient = fn ($to) => DeliveryPolicy::forWorkspace($id)->recipient($to);
    $blocked(fn ()=>$recipient($addr));
    $blocked(fn ()=>$set('live',$id+1));
    $blocked(fn ()=>$set('invalid'));
    $write(['feedback_verified'=>false]);
    $blocked(fn ()=>$set('live'));
    $write(['pilot'=>[]]);
    $html = view('workbench.delivery-mode')->render();
    if (!str_contains($html, 'Workspace delivery') || !str_contains($html, 'value="live"')) {
        throw new Exception('Missing owner controls');
    }
    $set('live');
    $recipient('another@recipient.org');
    $blocked(fn ()=>$set('pilot'));
    $write([]);
    $set('pilot');
    $recipient($addr);
    $blocked(fn ()=>$recipient('another@recipient.org'));
    $write(['mode'=>'pilot']);
    $blocked(fn ()=>$set('live'));
    $write(['mode'=>'disabled']);
    $blocked(fn ()=>$recipient($addr));
    $set('disabled');
    $write([]);
    $blocked(fn ()=>$recipient($addr));
    echo "PASS preview isolation, workspace binding, disabled default, verified direct live, test address restriction and server stop\n";
} finally {
    DB::rollBack();
    unlink($policy);
}
