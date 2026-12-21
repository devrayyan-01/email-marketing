<?php

declare(strict_types=1);

namespace App\Mail;

use InvalidArgumentException;
use Sendportal\Base\Adapters\SmtpAdapter as BaseSmtpAdapter;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Email;

final class SmtpAdapter extends BaseSmtpAdapter
{
    public function __construct(array $config = [], private readonly int $workspace = 0)
    {
        parent::__construct($config);
    }

    protected function resolveMessage(string $subject, string $content, string $fromEmail, string $fromName, string $toEmail): Email
    {
        $source = OutreachSenderContext::message();
        if (config('delivery.external')) {
            $policy = DeliveryPolicy::forWorkspace($this->workspace);
            $policy->service($this->workspace, $this->config);
            $policy->envelope($this->workspace, $fromEmail, $toEmail, OutreachSenderContext::replyTo());
            if ($source && ((int) $source->workspace_id !== $this->workspace || $source->recipient_email !== $toEmail)) {
                throw new \DomainException('Mismatched campaign service or recipient.');
            }
            if ($source && SmtpHandoff::pending($source)->exists()) {
                throw new \DomainException('SMTP handoff requires reconciliation.');
            }
            if (!$source && !OutreachSenderContext::isConfirmation() && !$policy->isPilotAddress($toEmail)) {
                throw new \DomainException('Service and campaign tests require a pilot recipient.');
            }
        }
        $message = parent::resolveMessage($subject, $content, $fromEmail, $fromName, $toEmail);
        if ($replyTo = OutreachSenderContext::replyTo()) {
            $message->replyTo($replyTo);
        }

        if ($source) {
            $url = route('delivery.unsubscribe', [$source->id, MessageReference::token($source, 'unsubscribe')]);
            $headers = $message->getHeaders();
            $headers->addIdHeader('Message-ID', MessageReference::id($source));
            if ($entry = ConversationOutbox::entry($source)) {
                $parent = \Sendportal\Base\Models\Message::where('workspace_id',$source->workspace_id)->findOrFail($entry->parent_id);
                $headers->addIdHeader('In-Reply-To', MessageReference::id($parent));
                $headers->addIdHeader('References', MessageReference::id($parent));
            }
            $headers->addTextHeader('List-Unsubscribe', '<'.$url.'>');
            $headers->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
        }

        return $message;
    }

    protected function resolveTransport(): EsmtpTransport
    {
        if ($this->transport && !config('delivery.external')) {
            return $this->transport;
        }

        $port = (int) $this->config['port'];
        $encryption = strtolower(trim($this->config['encryption'] ?? ''));
        $scheme = match ($encryption) {
            'ssl', 'smtps' => 'smtps',
            'oauth2', 'tls', 'starttls' => $port === 465 ? 'smtps' : 'smtp',
            '', 'none' => 'smtp',
            default => throw new InvalidArgumentException('Unsupported SMTP encryption setting.'),
        };

        $oauth = $encryption === 'oauth2';
        $password = $oauth
            ? DeliveryPolicy::current()->accessToken($this->workspace, $this->config)
            : ($this->config['password'] ?? null);
        $class = config('delivery.external') ? GuardedSmtpTransport::class : EsmtpTransport::class;
        $transport = new $class($this->config['host'], $port, $scheme === 'smtps' ? true : null);
        $transport->setRequireTls($scheme === 'smtps' || in_array($encryption, ['tls','starttls','oauth2'], true));
        $transport->getStream()->setTimeout(12);
        $transport->setUsername($this->config['username'] ?? '');
        $transport->setPassword($password ?? '');
        if ($oauth) {
            $transport->setAuthenticators([new \Symfony\Component\Mailer\Transport\Smtp\Auth\XOAuth2Authenticator()]);
        }

        return $this->transport = $transport;
    }
}
