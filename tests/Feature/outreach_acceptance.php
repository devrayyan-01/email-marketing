<?php

declare(strict_types=1);

use App\Http\Controllers\OutreachWebhookController;
use App\Console\Commands\DispatchOutreachFollowups;
use App\Mail\OutreachSenderContext;
use App\Mail\SmtpAdapter;
use App\Outreach\DnsReadiness;
use App\Outreach\DnsTxtResolver;
use App\Outreach\ReplyState;
use App\Outreach\WebhookSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Message;
use Sendportal\Base\Services\Messages\DispatchMessage;

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$assert = static function (bool $condition, string $reason): void {
    if (! $condition) {
        throw new RuntimeException($reason);
    }
};

$secret = 'acceptance-only-secret';
$body = '{}';
$timestamp = (string) time();
$signature = hash_hmac('sha256', $timestamp . '.' . $body, $secret);
$assert((new WebhookSignature($secret))->valid($body, $timestamp, $signature), 'valid signature rejected');
$assert(! (new WebhookSignature($secret))->valid($body . ' ', $timestamp, $signature), 'altered payload accepted');
$assert(! (new WebhookSignature($secret))->valid($body, $timestamp, $signature, time() + 301), 'stale signature accepted');

$resolver = new class implements DnsTxtResolver {
    public function txt(string $host): array
    {
        return match ($host) {
            'example.test' => ['v=spf1 include:_spf.example.test ~all'],
            'selector1._domainkey.example.test' => ['v=DKIM1; k=rsa; p=QUJD'],
            '_dmarc.example.test' => ['v=DMARC1; p=reject; rua=mailto:dmarc@example.test'],
            'lookup-error.test' => throw new RuntimeException('fixture DNS outage'),
            default => [],
        };
    }
};
$ready = (new DnsReadiness($resolver))->check('example.test', 'selector1');
$assert(app(DnsReadiness::class) instanceof DnsReadiness, 'DNS readiness cannot be injected');
$assert($ready['spf'] === 'present' && $ready['dkim'] === 'present' && $ready['dmarc'] === 'reject', 'DNS fixture records not found');
$assert((new DnsReadiness($resolver))->check('example.test', null)['dkim'] === 'unchecked', 'missing selector not shown as unchecked');
$assert((new DnsReadiness($resolver))->check('missing.test', 'selector1')['spf'] === 'missing', 'absent SPF not shown as missing');
$assert((new DnsReadiness($resolver))->check('lookup-error.test', null)['spf'] === 'error', 'DNS outage not shown as error');

$mail = OutreachSenderContext::withReplyTo('replies@example.test', static function (): Symfony\Component\Mime\Email {
    return (new ReflectionMethod(SmtpAdapter::class, 'resolveMessage'))
        ->invoke(new SmtpAdapter(), 'Subject', '<p>Body</p>', 'sender@example.test', 'Sender', 'lead@example.test');
});
$assert($mail->getReplyTo()[0]->getAddress() === 'replies@example.test', 'SMTP Reply-To not applied');
$assert(OutreachSenderContext::replyTo() === null, 'sender context leaked beyond dispatch');

config()->set('outreach.webhook_secret', $secret);
DB::beginTransaction();
$failure = null;
try {
    $workspaceId = 987654321;
    $email = 'acceptance-' . bin2hex(random_bytes(5)) . '@example.invalid';
    $subscriberId = DB::table('sendportal_subscribers')->insertGetId([
        'workspace_id' => $workspaceId, 'hash' => (string) Illuminate\Support\Str::uuid(),
        'email' => $email, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $message = Message::create([
        'workspace_id' => $workspaceId,
        'subscriber_id' => $subscriberId,
        'source_type' => 'acceptance',
        'source_id' => 1,
        'recipient_email' => $email,
        'subject' => 'Acceptance',
        'from_name' => 'Acceptance',
        'from_email' => 'sender@example.invalid',
    ]);
    config()->set('outreach.daily_limit', 0);
    $assert(app(DispatchMessage::class)->handle($message) === null, 'zero daily budget sent a message');
    $assert(DB::table('outreach_deferred_messages')->where('message_id', $message->id)->exists(), 'quota did not defer message');
    config()->set('outreach.daily_limit', 100);
    $sequenceId = DB::table('outreach_sequences')->insertGetId([
        'workspace_id' => $workspaceId, 'name' => 'Acceptance', 'active' => true,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('outreach_enrollments')->insert([
        'workspace_id' => $workspaceId, 'sequence_id' => $sequenceId, 'subscriber_id' => $subscriberId,
        'status' => 'active', 'started_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);

    $post = static function (array $event, bool $correct = true) use ($secret): Illuminate\Http\JsonResponse {
        $raw = json_encode($event, JSON_THROW_ON_ERROR);
        $when = (string) time();
        $mac = hash_hmac('sha256', $when . '.' . $raw, $correct ? $secret : 'wrong');
        $request = Request::create('/api/outreach/events', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_OUTREACH_TIMESTAMP' => $when,
            'HTTP_X_OUTREACH_SIGNATURE' => $mac,
        ], $raw);

        return app(OutreachWebhookController::class)($request);
    };

    $event = [
        'provider' => 'acceptance', 'event_id' => 'reply-' . $message->id,
        'workspace_id' => $workspaceId, 'message_id' => $message->id,
        'event_type' => 'reply', 'occurred_at' => now('UTC')->toIso8601String(),
    ];
    $assert($post($event, false)->status() === 401, 'forged request accepted');
    $assert($post(array_replace($event, ['workspace_id' => $workspaceId + 1]))->status() === 404, 'cross-workspace event accepted');
    $assert($post($event)->getData()->status === 'recorded', 'reply was not recorded');
    $assert($post($event)->getData()->status === 'duplicate', 'duplicate event processed twice');
    $assert(app(ReplyState::class)->hasReplied($workspaceId, $email), 'reply state missing');
    $assert(DB::table('outreach_enrollments')->where('sequence_id', $sequenceId)->value('status') === 'replied', 'follow-up was not paused');

    $event['event_id'] = 'temporary-bounce-' . $message->id;
    $event['event_type'] = 'bounce';
    $event['bounce_class'] = 'temporary';
    $assert($post($event)->getData()->status === 'recorded', 'temporary bounce was not recorded');
    $assert(! DB::table('outreach_suppressions')->where('workspace_id', $workspaceId)->where('email', $email)->exists(), 'temporary bounce suppressed recipient');
    $assert(app(\App\Mail\DeliverabilityHolds::class)->check($workspaceId, $email, \Carbon\CarbonImmutable::now('UTC')) !== null, 'temporary hold missing');
    $event['event_id'] = 'bounce-' . $message->id;
    unset($event['bounce_class']);
    $assert($post($event)->getData()->status === 'recorded', 'bounce was not recorded');
    $assert(DB::table('outreach_suppressions')->where('workspace_id', $workspaceId)->where('email', $email)->exists(), 'bounce suppression missing');
    $assert(DB::table('outreach_events')->where('message_id', $message->id)->count() === 3, 'event count mismatch');

    $blocked = Message::create([
        'workspace_id' => $workspaceId, 'subscriber_id' => $subscriberId,
        'source_type' => 'acceptance', 'source_id' => 1, 'recipient_email' => $email,
        'subject' => 'Blocked', 'from_name' => 'Acceptance', 'from_email' => 'sender@example.invalid',
    ]);
    $assert(app(DispatchMessage::class)->handle($blocked) === null, 'suppressed address reached dispatch');
    $assert(! DB::table('outreach_deferred_messages')->where('message_id', $blocked->id)->exists(), 'suppressed address was deferred instead of skipped');

    $nextEmail = 'acceptance-next-' . bin2hex(random_bytes(5)) . '@example.invalid';
    $nextSubscriberId = DB::table('sendportal_subscribers')->insertGetId([
        'workspace_id' => $workspaceId, 'hash' => (string) Illuminate\Support\Str::uuid(),
        'email' => $nextEmail, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $serviceId = DB::table('sendportal_email_services')->insertGetId([
        'workspace_id' => $workspaceId, 'name' => 'Acceptance SMTP', 'type_id' => 6,
        'settings' => encrypt('{}'), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $campaignId = DB::table('sendportal_campaigns')->insertGetId([
        'workspace_id' => $workspaceId, 'name' => 'Acceptance follow-up', 'status_id' => 1,
        'email_service_id' => $serviceId, 'subject' => 'Hello', 'content' => '<p>Welcome</p>',
        'from_name' => 'Acceptance', 'from_email' => 'sender@example.invalid',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $nextSequenceId = DB::table('outreach_sequences')->insertGetId([
        'workspace_id' => $workspaceId, 'name' => 'Acceptance ready', 'active' => true,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $stepId = DB::table('outreach_sequence_steps')->insertGetId([
        'sequence_id' => $nextSequenceId, 'campaign_id' => $campaignId,
        'position' => 1, 'delay_hours' => 0, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $nextEnrollmentId = DB::table('outreach_enrollments')->insertGetId([
        'workspace_id' => $workspaceId, 'sequence_id' => $nextSequenceId, 'subscriber_id' => $nextSubscriberId,
        'status' => 'active', 'started_at' => now('UTC')->subMinute(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    app(DispatchOutreachFollowups::class)->handle(app(ReplyState::class));
    $assert(DB::table('outreach_sequence_messages')->where('enrollment_id', $nextEnrollmentId)->where('step_id', $stepId)->exists(), 'due first step not queued');
    app(DispatchOutreachFollowups::class)->handle(app(ReplyState::class));
    $assert(DB::table('outreach_sequence_messages')->where('enrollment_id', $nextEnrollmentId)->count() === 1, 'duplicate step queued');
    $queuedId = DB::table('outreach_sequence_messages')->where('enrollment_id', $nextEnrollmentId)->value('message_id');
    $senderId = DB::table('outreach_senders')->insertGetId([
        'workspace_id' => $workspaceId, 'name' => 'Bound sender', 'email' => 'bound@example.invalid',
        'reply_to' => 'reply@example.invalid', 'domain' => 'example.invalid',
        'dns_status' => 'unverified', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('outreach_campaign_senders')->insert([
        'workspace_id' => $workspaceId, 'campaign_id' => $campaignId, 'sender_id' => $senderId,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    config()->set('outreach.daily_limit', 0);
    $assert(app(DispatchMessage::class)->handle(Message::find($queuedId)) === null, 'zero budget sent bound campaign');
    $assert(Message::find($queuedId)->from_email === 'bound@example.invalid', 'bound From was not applied at dispatch');
    $assert(DB::table('outreach_deferred_messages')->where('message_id', $queuedId)->exists(), 'bound message was not delayed by quota');
    DB::table('outreach_deferred_messages')->where('message_id', $queuedId)->delete();
    DB::table('outreach_sequences')->where('id', $nextSequenceId)->update(['active' => false]);
    $assert(app(DispatchMessage::class)->handle(Message::find($queuedId)) === null, 'paused sequence reached dispatch');
    $assert(! DB::table('outreach_deferred_messages')->where('message_id', $queuedId)->exists(), 'paused sequence reached quota gate');

} catch (Throwable $e) {
    $failure = $e;
} finally {
    DB::rollBack();
}
if ($failure) {
    fwrite(STDERR, "outreach acceptance failed: " . $failure->getMessage() . "\n");
    exit(1);
}
echo "outreach acceptance passed\n";
