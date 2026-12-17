<?php

declare(strict_types=1);

namespace App\Mail;

use Sendportal\Base\Models\Message;

final class OutreachSenderContext
{
    private static ?string $replyTo = null;

    private static ?Message $message = null;
    private static bool $confirmation = false;

    public static function message(): ?Message
    {
        return self::$message;
    }

    public static function isConfirmation(): bool
    {
        return self::$confirmation;
    }

    public static function confirmation(callable $send): mixed
    {
        $previous = self::$confirmation;
        self::$confirmation = true;
        try {
            return $send();
        } finally {
            self::$confirmation = $previous;
        }
    }

    public static function replyTo(): ?string
    {
        return self::$replyTo;
    }

    public static function withReplyTo(?string $replyTo, callable $send, ?Message $message = null): mixed
    {
        $priorMessage = self::$message;
        self::$message = $message;
        $previous = self::$replyTo;
        self::$replyTo = $replyTo;
        try {
            return $send();
        } finally {
            self::$replyTo = $previous;
            self::$message = $priorMessage;
        }
    }
}
