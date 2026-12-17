<?php

declare(strict_types=1);

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

require '/var/www/html/vendor/autoload.php';
$app = require '/var/www/html/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
if (getenv('QA_SIMULATION') !== '1') {
    throw new RuntimeException('Use the isolated QA stack.');
}
$tab = $argv[1] ?? '';
$detail = in_array($tab, ['steps', 'recipients', 'performance', 'replies'], true);
$base = $detail ? '/outreach/sequences/26' : '/outreach';
$request = Request::create('https://localhost:19443'.$base, 'GET', ['view' => $tab]);
$app->instance('request', $request);
$kernel->bootstrap();
auth()->setUser(App\Models\User::where('email', 'owner@example.test')->firstOrFail());
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
});
$sql = [];
DB::listen(static function ($event) use (&$sql) {
    $sql[] = $event->sql;
});
$response = $kernel->handle($request);
if ($response->getStatusCode() !== 200) {
    throw new RuntimeException('Expected 200 for '.$tab.', got '.$response->getStatusCode());
}
$html = $response->getContent();
printf("%s  %d queries  %d bytes\n", $tab, count($sql), strlen($html));
$errors = [];
foreach ([
    'sender-create' => 'senders', 'outreach-campaign-senders' => 'senders',
    'sequence-create' => 'sequences', 'compose-email' => 'steps',
    'auto-audience' => 'recipients', 'enroll-contacts' => 'recipients',
] as $id => $owner) {
    if (str_contains($html, 'id="'.$id.'"') !== ($owner === $tab)) {
        $errors[] = 'unexpected form state for '.$id;
    }
}
foreach ([
    'outreach_events' => ['activity', 'recipients', 'replies', 'performance'],
    'outreach_enrollments' => ['sequences', 'recipients', 'performance', 'replies'],
    'outreach_daily_usage' => ['activity'],
    'outreach_campaign_senders' => ['senders'],
    'outreach_senders' => ['senders'],
    'audience_segments' => ['recipients'],
] as $table => $allowed) {
    if (!in_array($tab, $allowed, true) && str_contains(implode("\n", $sql), '"'.$table.'"')) {
        $errors[] = 'off-tab query on '.$table;
    }
}
if ($errors) {
    fwrite(STDERR, implode(', ', $errors).PHP_EOL);
    exit(1);
}
