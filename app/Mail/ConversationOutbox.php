<?php

declare(strict_types=1);

namespace App\Mail;

use App\Services\Editor\CampaignApprovalGate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;
use Sendportal\Base\Models\Message;

final class ConversationOutbox
{
    public static function queue(int $workspace, int $lead, int $draft, int $actor): int
    {
        return DB::transaction(function () use ($workspace,$lead,$draft,$actor) {
            $item = DB::table('conversation_items')->where('workspace_id',$workspace)->where('subscriber_id',$lead)
                ->where('kind','draft')->where('id',$draft)->lockForUpdate()->first();
            abort_unless($item,404);
            if (!self::authorized($workspace,$actor)) abort(403);
            if (DB::table('conversation_outbox')->where('draft_id',$draft)->exists()) {
                throw ValidationException::withMessages(['reply'=>'This reply is already queued.']);
            }
            $person = DB::table('sendportal_subscribers')->where('workspace_id',$workspace)->where('id',$lead)->first();
            if (!$person || $person->unsubscribed_at || DB::table('outreach_suppressions')
                ->where('workspace_id',$workspace)->where('email',strtolower(trim($person->email)))->exists()) {
                throw ValidationException::withMessages(['reply'=>'This contact cannot receive email.']);
            }
            $originalQuery = Message::where('workspace_id',$workspace)->where('subscriber_id',$lead)->whereNotNull('sent_at')
                ->where('source_type',Campaign::class)->where('recipient_email',$person->email)
                ->whereIn('id', DB::table('outreach_events')->where('workspace_id',$workspace)->where('event_type','reply')->select('message_id'))
                ->orderByDesc('sent_at');
            $original = $item->parent_message_id ? (clone $originalQuery)->whereKey($item->parent_message_id)->first() : $originalQuery->first();
            $campaign = $original ? Campaign::where('workspace_id',$workspace)->whereNotNull('email_service_id')
                ->where('status_id','!=',CampaignStatus::STATUS_CANCELLED)->find($original->source_id) : null;
            if (!$campaign || !self::reviewed($workspace,$item->author_id,$actor)) {
                throw ValidationException::withMessages(['reply'=>'A prior inbound campaign reply is required. With review enabled, another manager must approve the draft.']);
            }
            app(CampaignApprovalGate::class)->assertCanQueue($campaign);
            if (config('delivery.external')) {
                DeliveryPolicy::forWorkspace($workspace)->recipient($person->email);
            }
            $message = Message::create(['workspace_id'=>$workspace,'subscriber_id'=>$lead,'source_type'=>Campaign::class,
                'source_id'=>$campaign->id,'recipient_email'=>$person->email,
                'subject'=>mb_substr('Re: '.preg_replace('/^(re:\s*)+/i','',$original->subject),0,250),
                'from_name'=>$original->from_name,'from_email'=>$original->from_email,'queued_at'=>now('UTC')]);
            DB::table('conversation_outbox')->insert(['workspace_id'=>$workspace,'message_id'=>$message->id,
                'draft_id'=>$draft,'parent_id'=>$original->id,'authorized_by'=>$actor,'body'=>$item->body,'created_at'=>now('UTC')]);
            DB::table('outreach_deferred_messages')->insert(['message_id'=>$message->id,'reason'=>'resumed',
                'retry_at'=>now('UTC'),'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);
            return $message->id;
        });
    }

    private static function authorized(int $workspace, int $actor): bool
    {
        return DB::table('workspace_users')->where('workspace_id',$workspace)->where('user_id',$actor)
            ->where(fn ($q) => $q->where('role','owner')->orWhere(fn ($m) => $m->where('role','member')->where('automation_manager',true)))->exists();
    }

    private static function reviewed(int $workspace, int $writer, int $actor): bool
    {
        return $writer !== $actor || !DB::table('workspaces')->where('id',$workspace)->value('campaign_review_required');
    }

    public static function entry(Message $message): ?object
    {
        return DB::table('conversation_outbox')->where('message_id',$message->id)->where('workspace_id',$message->workspace_id)->first();
    }

    public static function permits(Message $message, object $entry): bool
    {
        $writer = DB::table('conversation_items')->where('id',$entry->draft_id)->where('workspace_id',$message->workspace_id)
            ->where('subscriber_id',$message->subscriber_id)->value('author_id');
        return $writer && self::authorized($message->workspace_id,$entry->authorized_by)
            && self::reviewed($message->workspace_id,$writer,$entry->authorized_by)
            && DB::table('outreach_events')->where('workspace_id',$message->workspace_id)
                ->where('message_id',$entry->parent_id)->where('event_type','reply')->exists()
            && DB::table('sendportal_messages')->where('id',$entry->parent_id)->where('workspace_id',$message->workspace_id)
                ->where('subscriber_id',$message->subscriber_id)->where('recipient_email',$message->recipient_email)
                ->where('source_id',$message->source_id)->whereNotNull('sent_at')->exists();
    }
}
