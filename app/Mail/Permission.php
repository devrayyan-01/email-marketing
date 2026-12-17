<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Message;

final class Permission
{
    public static function confirmed(Message $message): bool
    {
        $scope = [
            'workspace_id'=>$message->workspace_id,
            'subscriber_id'=>$message->subscriber_id,
            'email'=>strtolower(trim($message->recipient_email)),
        ];

        return DB::table('audience_consents')->where($scope)->where('status','confirmed')->whereNotNull('confirmed_at')->exists()
            || DB::table('delivery_permissions')->where($scope)->exists();
    }
}
