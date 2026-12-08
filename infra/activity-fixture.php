<?php

use App\Models\User;
use App\Models\Workspace;
use App\Services\Workspaces\CreateWorkspace;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Sendportal\Base\Models\Subscriber;

require __DIR__.'/../vendor/autoload.php';
(require __DIR__.'/../bootstrap/app.php')->make(Kernel::class)->bootstrap();

$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
if (!preg_match('/^[a-f0-9]{12}$/D', $input['run']) || !in_array($input['side'], ['left', 'right'], true)) {
    throw new RuntimeException('Invalid fixture identifier');
}
$name = 'Activity test '.$input['side'].' '.$input['run'];
if ($input['action'] === 'user') {
    DB::transaction(function () use ($name, $input) {
        $email = $input['side'].'-'.$input['run'].'@example.test';
        $user = User::create(['name' => $name, 'email' => $email, 'email_verified_at' => now(), 'password' => Hash::make($input['password'])]);
        $workspace = app(CreateWorkspace::class)->handle($user, $name, Workspace::ROLE_OWNER);
        echo json_encode(['email' => $email, 'id' => $user->id, 'workspace' => $workspace->id], JSON_THROW_ON_ERROR);
    });
} elseif ($input['action'] === 'contact') {
    $id = Workspace::where('name', $name)->sole()->id;
    $email = bin2hex(random_bytes(6)).'@example.test';
    Subscriber::forceCreate(['workspace_id' => $id, 'email' => $email]);
    echo json_encode(['email' => $email], JSON_THROW_ON_ERROR);
}
