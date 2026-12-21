<?php

declare(strict_types=1);

namespace App\Mail;

use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

final class GuardedSmtpTransport extends EsmtpTransport
{
    public function executeCommand(string $command, array $codes): string
    {
        $response = parent::executeCommand($command, $codes);
        // Only after SMTP accepts DATA, before Symfony streams the first byte.
        // Connection, authentication and envelope failures remain retryable.
        if ($command === "DATA\r\n" && ($message = OutreachSenderContext::message())) {
            try {
                SmtpHandoff::reserve($message);
            } catch (\Throwable $error) {
                $this->getStream()->terminate();
                throw $error;
            }
        }

        return $response;
    }
}
