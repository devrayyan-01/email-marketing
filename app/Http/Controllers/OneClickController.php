<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\MessageReference;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Message;
use Sendportal\Base\Models\UnsubscribeEventType;

final class OneClickController
{
    public function __invoke(Request $request, string $id, string $token): Response
    {
        abort_unless($request->request->get('List-Unsubscribe') === 'One-Click', 422);

        DB::transaction(function () use ($id, $token): void {
            $message = Message::query()->whereKey($id)->whereNotNull('sent_at')->lockForUpdate()->firstOrFail();
            abort_unless(hash_equals(MessageReference::token($message, 'unsubscribe'), $token), 404);
            $lead = $message->subscriber()->where('workspace_id', $message->workspace_id)
                ->where('email', $message->recipient_email)->lockForUpdate()->firstOrFail();
            if ($lead->unsubscribed_at || $message->unsubscribed_at) return;

            $message->unsubscribed_at = $lead->unsubscribed_at = now();
            $lead->unsubscribe_event_id = UnsubscribeEventType::MANUAL_BY_SUBSCRIBER;
            $lead->save();
            $message->save();
            DB::table('outreach_enrollments')->where('workspace_id', $message->workspace_id)
                ->where('subscriber_id', $lead->id)->where('status','active')
                ->update(['status'=>'suppressed', 'updated_at'=>now()]);
        }, 3);

        return response()->noContent();
    }
}
