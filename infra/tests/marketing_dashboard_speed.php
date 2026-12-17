<?php

declare(strict_types=1);

use App\Http\Controllers\PerformanceDashboardController;
use App\Models\User;
use App\Services\DashboardPerformance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

require '/var/www/html/vendor/autoload.php';
$app = require '/var/www/html/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (getenv('QA_SIMULATION') !== '1' || config('app.url') !== 'https://localhost:19443') exit(2);
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
});

$user = User::where('email', 'owner@example.test')->firstOrFail();
auth()->setUser($user);
$workspace = $user->currentWorkspaceId();
$load = static function (array $params = []) use ($user) {
    $request = Request::create('/', 'GET', $params);
    $request->setUserResolver(fn () => $user);
    return app(PerformanceDashboardController::class)->dashboardData($request);
};
$scans = 0;
DB::listen(static function ($query) use (&$scans) {
    if (str_contains($query->sql, 'sendportal_subscribers') || str_contains($query->sql, 'sendportal_messages')) $scans++;
});
$compare = static function (array $data, int $workspace, int $period) {
    $uncached = app(DashboardPerformance::class)->data($workspace, '', $period);
    foreach ($uncached as $key => $value) {
        if ($data[$key] !== $value) throw new RuntimeException("Unexpected value for $key");
    }
};
$compare($load(), $workspace, 6);
$scans = 0;
$again = $load();
if ($scans !== 0) throw new RuntimeException("Unchanged dashboard repeated $scans aggregate queries");
$compare($again, $workspace, 6);
$compare($load(['period'=>3]), $workspace, 3);
$filtered = $load(['recipient'=>'no-such-lead@example.test']);
if ($filtered['recipient'] !== 'no-such-lead@example.test' || $load()['recipient'] !== '') {
    throw new RuntimeException('Filter crossed dashboard requests');
}
DB::beginTransaction();
try {
    DB::table('workspace_activity')->where('workspace_id', $workspace)->increment('revision');
    $scans = 0;
    $after = $load();
    if (!$scans) throw new RuntimeException('Revision change ignored');
    $compare($after, $workspace, 6);
} finally {
    DB::rollBack();
}
echo "PASS dashboard totals, zero repeat aggregate queries, period selection, recipient isolation, revision refresh\n";
