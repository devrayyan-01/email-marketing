<?php

declare(strict_types=1);

namespace App\Mail;

final class OutreachSenderContext
{
    private static ?string $replyTo = null;

    public static function replyTo(): ?string
    {
        return self::$replyTo;
    }

    public static function withReplyTo(?string $replyTo, callable $send): mixed
    {
        $previous = self::$replyTo;
        self::$replyTo = $replyTo;
        try {
            return $send();
        } finally {
            self::$replyTo = $previous;
        }
    }
}
