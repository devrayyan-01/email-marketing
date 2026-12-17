<?php

use App\Models\User;
use App\Setup\Admin;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (config('delivery.external') && User::where('email','owner@example.test')->exists()) {
    throw new RuntimeException('Refusing to start a preview database in external mode.');
}
if (!User::query()->exists()) {
    $external = config('delivery.external');
    $password = trim(file_get_contents($external ? '/run/initial-password' : '/run/secrets/owner-password'));
    if ($external && strlen($password) < 20) {
        throw new RuntimeException('A strong initial owner password is required.');
    }
    $admin = new Admin();
    $input = $admin->validate([
        'name' => $external ? 'Workspace Owner' : 'Local Owner',
        'email' => $external ? config('delivery.owner') : 'owner@example.test',
        'password' => $password,
        'company' => 'Business',
    ]);
    DB::transaction(fn () => $admin->run($input));
}
