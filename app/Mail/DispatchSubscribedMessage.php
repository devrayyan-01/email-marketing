<?php

declare(strict_types=1);

namespace App\Mail;

use Sendportal\Base\Models\Message;
use Sendportal\Base\Services\Messages\DispatchMessage;

final class DispatchSubscribedMessage extends DispatchMessage
{
    protected function isValidMessage(Message $message): bool
    {
        return parent::isValidMessage($message)
            && $message->subscriber()
                ->where('workspace_id', $message->workspace_id)
                ->where('email', $message->recipient_email)
                ->whereNull('unsubscribed_at')
                ->exists();
    }
}
