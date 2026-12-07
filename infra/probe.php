<?php

// CLI-only acceptance probe. It queues a local file write or publishes one WebSocket test event.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Broadcast;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$script, $action, $id] = $argv;
if (!preg_match('/^[a-f0-9]{32}$/D', $id)) {
    throw new InvalidArgumentException('Expected a random hexadecimal test ID.');
}
if ($action === 'enqueue') {
    dispatch(static function () use ($id) {
        file_put_contents(storage_path('app/worker-probe'), $id, LOCK_EX);
    });
} elseif ($action === 'broadcast') {
    Broadcast::connection()->broadcast(['installation-'.$id], 'installation.test', ['id' => $id]);
} else {
    throw new InvalidArgumentException('Unknown test action.');
}
