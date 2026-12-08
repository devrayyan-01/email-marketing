<?php

declare(strict_types=1);

namespace App\Outreach;

final class WebhookSignature
{
    public function __construct(private readonly string $secret)
    {
    }

    public function valid(string $body, string $timestamp, string $signature, ?int $now = null): bool
    {
        if ($this->secret === '' || ! ctype_digit($timestamp) || strlen($signature) !== 64 || ! ctype_xdigit($signature)) {
            return false;
        }

        $now ??= time();
        if (abs($now - (int) $timestamp) > 300) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $timestamp . '.' . $body, $this->secret), strtolower($signature));
    }
}
