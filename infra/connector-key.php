<?php
// Pipe to the appropriate secret store, never into application logs.
declare(strict_types=1);

use App\Models\Workspace;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (count($argv) !== 3 || !ctype_digit($argv[1]) || !in_array($argv[2], ['events','replies'], true)
    || !config('delivery.external') || strlen((string) config('outreach.webhook_secret')) < 32
    || !Workspace::whereKey((int)$argv[1])->exists() || stream_isatty(STDOUT)) {
    fwrite(STDERR,"Expected workspace ID and events or replies. Redirect output to a private file.\n");
    exit(1);
}
echo hash_hmac('sha256', $argv[2].':'.(int)$argv[1], config('outreach.webhook_secret')).PHP_EOL;
