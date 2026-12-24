<?php

declare(strict_types=1);

namespace App\Mail;

use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Exception\TransportException;

final class GuardedSmtpTransport extends EsmtpTransport
{
    private bool $authenticated = false;

    public function executeCommand(string $command, array $codes): string
    {
        // A relay may accept anonymous mail even if credentials were supplied.
        // Require a successful AUTH exchange on this connection before the envelope.
        if (str_starts_with($command, 'HELO ') || str_starts_with($command, 'EHLO ')) {
            $this->authenticated = false;
        }
        if (str_starts_with($command, 'MAIL FROM:') && !$this->authenticated) {
            throw new TransportException('SMTP authentication was not confirmed. Check the submission endpoint.');
        }
        $response = parent::executeCommand($command, $codes);
        if (in_array(235, $codes, true) && str_starts_with($response, '235')) {
            $this->authenticated = true;
        }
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
