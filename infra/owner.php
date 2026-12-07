<?php

use App\Models\User;
use App\Setup\Admin;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (!User::query()->exists()) {
    $admin = new Admin();
    $input = $admin->validate([
        'name' => 'Local Owner',
        'email' => 'owner@example.test',
        'password' => trim(file_get_contents('/run/secrets/owner-password')),
        'company' => 'Business',
    ]);
    DB::transaction(fn () => $admin->run($input));
}
