<?php

use App\Models\User;
use App\Models\Workspace;
use App\Services\Workspaces\CreateWorkspace;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\EmailService;
use Sendportal\Base\Models\EmailServiceType;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
});

DB::transaction(function () {
    $owner = User::where('email', 'owner@example.test')->lockForUpdate()->firstOrFail();
    $owned = Workspace::where('owner_id', $owner->id);
    $business = (clone $owned)->where('name', 'Business')->sole();
    $agencyWorkspaces = (clone $owned)->where('name', 'Agency')->get();
    $agency = $agencyWorkspaces->isEmpty()
        ? app(CreateWorkspace::class)->handle($owner, 'Agency', Workspace::ROLE_OWNER)
        : $agencyWorkspaces->sole();

    foreach ([$business, $agency] as $workspace) {
        $services = EmailService::where('workspace_id', $workspace->id)->where('name', 'Local preview')->get();
        $settings = ['host' => 'mailpit', 'port' => 1025];
        if ($services->isEmpty()) {
            EmailService::forceCreate([
                'workspace_id' => $workspace->id, 'name' => 'Local preview',
                'type_id' => EmailServiceType::SMTP, 'settings' => $settings,
            ]);
        } elseif ($services->sole()->type_id !== EmailServiceType::SMTP || $services->sole()->settings !== $settings) {
            throw new RuntimeException("A different service already uses the name Local preview in {$workspace->name}.");
        }
    }
});

echo "Business and Agency are ready. Each workspace has a Local preview SMTP service.\n";
