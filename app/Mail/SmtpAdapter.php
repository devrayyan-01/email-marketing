<?php

declare(strict_types=1);

namespace App\Mail;

use InvalidArgumentException;
use Sendportal\Base\Adapters\SmtpAdapter as BaseSmtpAdapter;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransportFactory;
use Symfony\Component\Mime\Email;

final class SmtpAdapter extends BaseSmtpAdapter
{
    protected function resolveMessage(string $subject, string $content, string $fromEmail, string $fromName, string $toEmail): Email
    {
        $message = parent::resolveMessage($subject, $content, $fromEmail, $fromName, $toEmail);
        if ($replyTo = OutreachSenderContext::replyTo()) {
            $message->replyTo($replyTo);
        }

        return $message;
    }

    protected function resolveTransport(): EsmtpTransport
    {
        if ($this->transport) {
            return $this->transport;
        }

        $port = (int) $this->config['port'];
        $encryption = strtolower(trim($this->config['encryption'] ?? ''));
        $scheme = match ($encryption) {
            'ssl', 'smtps' => 'smtps',
            'tls', 'starttls' => $port === 465 ? 'smtps' : 'smtp',
            '', 'none' => 'smtp',
            default => throw new InvalidArgumentException('Unsupported SMTP encryption setting.'),
        };

        $dsn = new Dsn($scheme, $this->config['host'], $this->config['username'] ?? null,
            $this->config['password'] ?? null, $port, ['require_tls' => in_array($encryption, ['tls', 'starttls'], true)]);
        return $this->transport = (new EsmtpTransportFactory())->create($dsn);
    }
}
