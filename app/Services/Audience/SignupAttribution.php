<?php

declare(strict_types=1);

namespace App\Services\Audience;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sendportal\Base\Models\Message;

final class SignupAttribution
{
    /** Personalize only this installation's public signup links, after content merge. */
    public static function decorate(string $html, Message $message): string
    {
        $prefix = rtrim((string) config('app.url'), '/').'/join/';
        if (!$message->subscriber_id || !str_contains($html, $prefix)) {
            return $html;
        }

        $pattern = '~(\shref\s*=\s*)(["\'])('.preg_quote($prefix, '~').'([a-fA-F0-9-]{36})/?)(\?[^"\'#]*)?(#[^"\']*)?\2~';
        return preg_replace_callback($pattern, static function (array $parts) use ($message): string {
            [, $attr, $quote, $target, $uuid] = $parts;
            if (!Str::isUuid($uuid)) {
                return $parts[0];
            }
            $query = $parts[5] ?? '';
            $fragment = $parts[6] ?? '';
            // A copied tracked URL must never retain another recipient's reference.
            $params = preg_split('/&(?:amp;)?/', ltrim($query, '?'));
            $params = array_filter($params, static fn ($value) => $value !== ''
                && rawurldecode(explode('=', $value, 2)[0]) !== 'signup_ref');
            $payload = "signup-v1:{$message->workspace_id}:{$uuid}:{$message->id}";
            $params[] = 'signup_ref='.rawurlencode(Crypt::encryptString($payload));

            return $attr.$quote.$target.'?'.implode('&amp;', $params).$fragment.$quote;
        }, $html) ?? $html;
    }

    /** Unmatched links remain usable as ordinary, unattributed signup forms. */
    public static function source(mixed $ref, object $form, string $email): ?int
    {
        $id = self::reference($ref,$form);
        if (!$id) return null;
        return DB::table('sendportal_messages')->where('id',$id)
            ->whereRaw('lower(trim(recipient_email)) = ?', [Str::lower(trim($email))])->value('id');
    }

    public static function reference(mixed $ref, object $form): ?int
    {
        if (!is_string($ref) || $ref === '' || strlen($ref) > 1024) {
            return null;
        }
        try {
            $payload = Crypt::decryptString($ref);
        } catch (DecryptException) {
            return null;
        }
        $prefix = "signup-v1:{$form->workspace_id}:{$form->public_id}:";
        if (!str_starts_with($payload, $prefix)) {
            return null;
        }
        $id = substr($payload, strlen($prefix));
        if (!ctype_digit($id)) {
            return null;
        }

        return DB::table('sendportal_messages')->where('workspace_id', $form->workspace_id)
            ->where('id', $id)->whereNotNull('sent_at')->whereNotNull('subscriber_id')->value('id');
    }
}
