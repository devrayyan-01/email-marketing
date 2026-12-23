<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\MessageReference;
use App\Outreach\WebhookSignature;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Sendportal\Base\Models\Message;

final class OutreachWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_if(strlen($request->getContent()) > 1500000, 413);
        $external = config('delivery.external');
        $secret = (string) config('outreach.webhook_secret');
        $data = $request->json()->all();
        if ($external) {
            $workspace = $data['workspace_id'] ?? null;
            abort_unless(is_int($workspace) && $workspace > 0 && strlen($secret) >= 32, 401);
            $scope = ($data['event_type'] ?? '') === 'reply' ? 'replies' : 'events';
            $secret = hash_hmac('sha256', $scope.':'.$workspace, $secret);
        }
        $valid = (new WebhookSignature($secret))->valid(
            $request->getContent(),
            (string) $request->header('X-Outreach-Timestamp', ''),
            (string) $request->header('X-Outreach-Signature', '')
        );
        if (! $valid) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $input = Validator::make($data, [
            'provider' => ['required', 'string', 'max:80'],
            'event_id' => ['required', 'string', 'max:191'],
            'workspace_id' => ['required', 'integer', 'min:1'],
            'message_id' => [$external ? 'prohibited' : 'required', 'integer', 'min:1'],
            'message_reference' => [$external ? 'required' : 'prohibited', 'string', 'max:255'],
            'provider_reference' => ['sometimes', 'string', 'max:255'],
            'recipient' => [$external ? 'required' : 'sometimes', 'email', 'max:255'],
            'event_type' => ['required', 'in:delivered,opened,clicked,reply,bounce,complaint,conversion'],
            'bounce_class' => ['exclude_unless:event_type,bounce', 'nullable', 'in:temporary,permanent,unclassified'],
            'occurred_at' => ['required', 'date'],
            'reply_from' => ['exclude_unless:event_type,reply', 'nullable', 'email', 'max:255'],
            'reply_subject' => ['exclude_unless:event_type,reply', 'nullable', 'string', 'max:998'],
            'reply_text' => ['exclude_unless:event_type,reply', 'nullable', 'string', 'max:1000000'],
        ])->validate();

        $query = Message::query()->where('workspace_id', $input['workspace_id']);
        if ($external) {
            $reference = trim($input['message_reference'], '<>');
            $query->whereNotNull('sent_at');
            if (preg_match('/^m([1-9]\d{0,17})\.[a-f0-9]{40}@/', $reference, $match)) {
                $message = $query->whereKey($match[1])->first();
                abort_unless($message && hash_equals(MessageReference::id($message), $reference), 404);
            } else {
                // Some relays rewrite Message-ID. A verified delivery can supply that alias.
                $ids = DB::table('outreach_events')->where('workspace_id', $input['workspace_id'])
                    ->where('provider_reference', $reference)->distinct()->limit(2)->pluck('message_id');
                abort_unless($ids->count() === 1, 404);
                $message = $query->whereKey($ids->first())->first();
            }
            abort_unless($message && strcasecmp($message->recipient_email, $input['recipient']) === 0, 404);
            if ($input['event_type'] === 'reply') {
                abort_unless(strcasecmp($input['reply_from'] ?? '', $message->recipient_email) === 0, 404);
            }
            $input['event_id'] = hash('sha256', json_encode([$input['workspace_id'], $input['event_type'],
                $input['event_id'], $message->id], JSON_THROW_ON_ERROR));
        } else {
            $message = $query->whereKey($input['message_id'])->first();
            if (!$message) return response()->json(['error'=>'Message not found'], 404);
        }

        $occurredAt = CarbonImmutable::parse($input['occurred_at'])->utc();
        $inserted = DB::transaction(function () use ($input, $message, $occurredAt): bool {
            // Same lock order as outbound dispatch: message, then shared gate.
            $locked = Message::query()->whereKey($message->id)->lockForUpdate()->first();
            abort_unless($locked && (int) $locked->workspace_id === (int) $input['workspace_id'], 404);
            if ($input['event_type'] === 'conversion') {
                abort_unless($locked->sent_at && $occurredAt->greaterThanOrEqualTo($locked->sent_at), 422, 'Conversion must follow a sent message.');
            }
            if (in_array($input['event_type'], ['reply', 'bounce', 'complaint'], true)) {
                DB::table('outreach_quota_lock')->where('id', 1)->lockForUpdate()->first();
            }
            $alias = [];
            if (config('delivery.external') && $input['event_type'] === 'delivered' && isset($input['provider_reference'])) {
                $alias['provider_reference'] = trim($input['provider_reference'], '<>');
            }
            $new = DB::table('outreach_events')->insertOrIgnore($alias + [
                'provider' => $input['provider'],
                'external_event_id' => $input['event_id'],
                'workspace_id' => $message->workspace_id,
                'message_id' => $message->id,
                'event_type' => $input['event_type'],
                'bounce_class' => $input['event_type'] === 'bounce' ? ($input['bounce_class'] ?? 'unclassified') : null,
                'reply_from' => $input['event_type'] === 'reply' ? ($input['reply_from'] ?? $locked->recipient_email) : null,
                'reply_subject' => $input['reply_subject'] ?? null,
                'reply_text' => $input['reply_text'] ?? null,
                'occurred_at' => $occurredAt,
                'created_at' => now('UTC'),
            ]);
            if ($new === 0) {
                return false;
            }

            $email = strtolower(trim($message->recipient_email));
            if (in_array($input['event_type'], ['delivered','opened','clicked'], true)) {
                $column = $input['event_type'].'_at';
                Message::whereKey($message->id)->whereNull($column)->update([$column => $occurredAt]);
            } elseif ($input['event_type'] === 'reply') {
                $away = app(\App\Services\ConversationReplies::class)->ingested(
                    (int) $message->workspace_id, $email,
                    $input['reply_subject'] ?? null, $input['reply_text'] ?? null
                );
                if ($away) return true;
                DB::table('outreach_replies')->updateOrInsert(
                    ['workspace_id' => $message->workspace_id, 'email' => $email],
                    ['last_replied_at' => $occurredAt]
                );
                DB::table('outreach_enrollments')->where('workspace_id', $message->workspace_id)
                    ->where('subscriber_id', $message->subscriber_id)
                    ->whereIn('status', ['active','paused'])->update(['status' => 'replied', 'updated_at' => now('UTC')]);
            } elseif (in_array($input['event_type'], ['bounce', 'complaint'], true)) {
                $column = $input['event_type'] === 'bounce' ? 'bounced_at' : 'complained_at';
                Message::whereKey($message->id)->whereNull($column)->update([$column => $occurredAt]);
                if ($input['event_type'] === 'bounce' && ($input['bounce_class'] ?? 'unclassified') === 'temporary') {
                    $until = $occurredAt->addDay();
                    if ($until->lessThan(now('UTC')->addDay())) $until = CarbonImmutable::now('UTC')->addDay();
                    $existing = DB::table('outreach_temporary_holds')->where('workspace_id', $message->workspace_id)
                        ->where('email', $email)->first();
                    if ($existing && CarbonImmutable::parse($existing->held_until)->greaterThan($until)) {
                        $until = CarbonImmutable::parse($existing->held_until);
                    }
                    DB::table('outreach_temporary_holds')->updateOrInsert(
                        ['workspace_id' => $message->workspace_id, 'email' => $email],
                        ['last_message_id' => $message->id, 'held_until' => $until,
                            'created_at' => $existing->created_at ?? now('UTC'), 'updated_at' => now('UTC')]
                    );
                    return true;
                }
                DB::table('outreach_suppressions')->updateOrInsert(
                    ['workspace_id' => $message->workspace_id, 'email' => $email],
                    ['reason' => $input['event_type'], 'created_at' => now('UTC'), 'updated_at' => now('UTC')]
                );
                DB::table('outreach_enrollments')->where('workspace_id', $message->workspace_id)
                    ->where('subscriber_id', $message->subscriber_id)
                    ->where('status', 'active')->update(['status' => 'suppressed', 'updated_at' => now('UTC')]);
            }

            return true;
        });

        return response()->json(['status' => $inserted ? 'recorded' : 'duplicate']);
    }
}
