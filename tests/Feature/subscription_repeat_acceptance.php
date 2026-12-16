<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Http\Controllers\Subscriptions\SubscriptionsController;
use Sendportal\Base\Http\Requests\SubscriptionToggleRequest;
use Sendportal\Base\Models\Message;
use Sendportal\Base\Models\Subscriber;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
});

DB::beginTransaction();
try {
    $lead = Subscriber::forceCreate([
        'workspace_id' => 987654321,
        'email' => 'optout-'.bin2hex(random_bytes(6)).'@example.test',
    ]);
    $message = Message::create([
        'workspace_id' => $lead->workspace_id, 'subscriber_id' => $lead->id,
        'source_type' => 'acceptance', 'source_id' => 1,
        'recipient_email' => $lead->email, 'subject' => 'Test',
        'from_name' => 'Test', 'from_email' => 'sender@example.test',
    ]);
    $controller = app(SubscriptionsController::class);
    $toggle = static function (int $value) use ($controller, $message): void {
        $request = SubscriptionToggleRequest::create('/', 'POST', ['unsubscribed' => $value]);
        if (!$controller->update($request, $message->hash)->isRedirect()) {
            throw new RuntimeException('Expected a subscription confirmation redirect');
        }
    };
    $check = static function (?string $at) use ($message, $lead): void {
        foreach ([$message, $lead] as $record) {
            if ($record->refresh()->getRawOriginal('unsubscribed_at') !== $at) {
                throw new RuntimeException('Unexpected opt-out time for '.$record->getTable());
            }
        }
    };

    $start = now()->startOfSecond();
    Carbon::setTestNow($start);
    $toggle(1);
    $check($start->toDateTimeString());
    Carbon::setTestNow($start->copy()->addMinute());
    $toggle(1);
    $check($start->toDateTimeString());
    $toggle(0);
    $check(null);
    $toggle(1);
    $check(now()->toDateTimeString());
    echo "PASS: repeated opt-out preserves message and lead timestamps, renewed subscription permits a new opt-out.\n";
} finally {
    Carbon::setTestNow();
    DB::rollBack();
}
