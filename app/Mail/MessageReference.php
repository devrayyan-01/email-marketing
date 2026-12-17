<?php

declare(strict_types=1);

namespace App\Mail;

use Sendportal\Base\Models\Message;

final class MessageReference
{
    public static function token(Message $message, string $purpose): string
    {
        $data = implode('|', [$purpose, $message->workspace_id, $message->id, $message->hash, $message->recipient_email]);
        return substr(hash_hmac('sha256', $data, config('app.key')), 0, 40);
    }

    public static function id(Message $message): string
    {
        return 'm'.$message->id.'.'.self::token($message, 'reply').'@'.parse_url(config('app.url'), PHP_URL_HOST);
    }
}
