<?php

declare(strict_types=1);

namespace App\Mail;

use Sendportal\Base\Models\Message;
use Sendportal\Base\Services\Content\MergeContentService;

final class SafeContent extends MergeContentService
{
    protected function mergeTags(string $content, Message $message): string
    {
        $content = $this->mergeUnsubscribeLink($this->compileTags($content), $message);
        $content = $this->mergeWebviewLink($content, $message);
        $values = [
            'email' => $message->recipient_email,
            'first_name' => $message->subscriber?->first_name,
            'last_name' => $message->subscriber?->last_name,
        ];

        // Substitute only once. Personal data is text, never another merge expression.
        return preg_replace_callback('/\{\{(email|first_name|last_name)\}\}/i',
            static fn (array $match): string => e($values[strtolower($match[1])] ?? ''), $content);
    }
}
