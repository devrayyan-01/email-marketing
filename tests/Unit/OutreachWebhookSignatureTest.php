<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Outreach\WebhookSignature;
use PHPUnit\Framework\TestCase;

final class OutreachWebhookSignatureTest extends TestCase
{
    public function test_rejects_missing_secret_and_stale_or_altered_requests(): void
    {
        $body = '{"event_id":"evt_1"}';
        $now = 1700000000;
        $signature = hash_hmac('sha256', $now . '.' . $body, 'test-secret');

        self::assertFalse((new WebhookSignature(''))->valid($body, (string) $now, $signature, $now));
        self::assertTrue((new WebhookSignature('test-secret'))->valid($body, (string) $now, $signature, $now));
        self::assertFalse((new WebhookSignature('test-secret'))->valid($body . ' ', (string) $now, $signature, $now));
        self::assertFalse((new WebhookSignature('test-secret'))->valid($body, (string) $now, $signature, $now + 301));
    }
}
