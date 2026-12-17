<?php

declare(strict_types=1);

namespace App\Mail;

use DomainException;

final class DeliveryPolicy
{
    public function __construct(private readonly array $rules) {}

    // Always read at handoff, including in long-lived workers. Replace the file atomically.
    public static function current(): self
    {
        $path = config('delivery.policy');
        $rules = json_decode((string) @file_get_contents($path), true);

        return new self(is_array($rules) ? $rules : []);
    }

    public static function publicName(string $host): bool
    {
        return str_contains($host, '.') && !str_ends_with($host, '.')
            && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            && !filter_var($host, FILTER_VALIDATE_IP)
            && !preg_match('/(^|\.)(test|invalid|local|localhost|internal|example|example\.(com|net|org)|[0-9]+)$/iD', $host);
    }

    public function service(int $workspace, array $settings): void
    {
        $host = strtolower((string) ($settings['host'] ?? ''));
        $port = filter_var($settings['port'] ?? null, FILTER_VALIDATE_INT);
        $tls = strtolower((string) ($settings['encryption'] ?? ''));
        if (!self::publicName($host) || $port < 1 || $port > 65535
            || !in_array($host.':'.$port, $this->rules['workspaces'][$workspace]['endpoints'] ?? [], true)
            || !in_array($tls, ['ssl','smtps','tls','starttls','oauth2'], true)
            || empty($settings['username']) || empty($settings['password'])) {
            throw new DomainException('An approved workspace SMTP endpoint, TLS and credentials are required.');
        }
        if ($tls === 'oauth2') {
            $name = $settings['password'];
            $binding = $this->rules['workspaces'][$workspace]['oauth2'][$name] ?? [];
            if (!preg_match('/^[a-z0-9-]{1,48}$/D', $name) || ($binding['endpoint'] ?? null) !== $host.':'.$port
                || ($binding['username'] ?? null) !== $settings['username']) {
                throw new DomainException('OAuth profile does not match this workspace, endpoint and account.');
            }
        }
    }

    public function accessToken(int $workspace, array $settings): string
    {
        $this->service($workspace, $settings);
        if (strtolower($settings['encryption']) !== 'oauth2') throw new DomainException('Expected an OAuth profile.');
        $path = dirname(config('delivery.policy')).'/smtp-'.$workspace.'-'.$settings['password'].'.token';
        $token = trim((string) @file_get_contents($path));
        if (!$token || preg_match('/[\x00-\x20]/', $token)) throw new DomainException('Missing or invalid SMTP access token.');

        return $token;
    }

    public function isPilotAddress(string $address): bool
    {
        return in_array(strtolower($address), $this->rules['pilot'] ?? [], true);
    }

    public function recipient(string $to): void
    {
        $allowed = match ($this->rules['mode'] ?? null) {
            'pilot' => $this->isPilotAddress($to),
            'live' => ($this->rules['feedback_verified'] ?? false) === true
                && ($this->rules['authentication_verified'] ?? false) === true,
            default => false,
        };
        if (!$allowed || !filter_var($to, FILTER_VALIDATE_EMAIL)
            || !self::publicName(substr(strrchr($to, '@'), 1))) {
            throw new DomainException('Delivery paused or recipient outside the approved audience.');
        }
    }

    public function envelope(int $workspace, string $from, string $to, ?string $reply): void
    {
        $this->recipient($to);
        $profile = $this->rules['workspaces'][$workspace] ?? [];
        foreach (['from'=>$from, 'reply_to'=>$reply] as $field=>$address) {
            if ($address === null && $field === 'reply_to') continue;
            if (!filter_var($address, FILTER_VALIDATE_EMAIL) || !self::publicName(substr(strrchr($address, '@'), 1))
                || !in_array(strtolower($address), $profile[$field] ?? [], true)) {
                throw new DomainException('Sender or reply address is not approved in this workspace.');
            }
        }
    }
}
