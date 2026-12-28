<?php

declare(strict_types=1);

namespace App\Mail;

use App\Services\Audience\SignupAttribution;
use App\Outreach\ReplyState;
use App\Services\Editor\CampaignApprovalGate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Message;
use Sendportal\Base\Models\EmailServiceType;
use Sendportal\Base\Services\Messages\DispatchMessage;

final class DispatchSubscribedMessage extends DispatchMessage
{
    public function handle(Message $message): ?string
    {
        try {
            return $this->submit($message);
        } catch (\Throwable $error) {
            if ($message->id && $message->workspace_id) {
                $uncertain = SmtpHandoff::pending($message)->exists();
                SendControl::record($message, $uncertain ? 'Awaiting SMTP confirmation' :
                    ($error instanceof \DomainException ? 'Delivery policy refused submission' : 'Submission failed before confirmation'),
                    !$uncertain && config('delivery.external') && !($error instanceof \DomainException));
            }
            throw $error;
        }
    }

    private function submit(Message $message): ?string
    {
        // The row lock covers the final eligibility check and the SMTP hand-off. A
        // duplicated queue delivery cannot send the same message concurrently.
        return DB::transaction(function () use ($message): ?string {
            $fresh = Message::query()->whereKey($message->id)->lockForUpdate()->first();
            // Event ingestion takes the same lock before applying replies and
            // suppressions, so this check cannot race a committed stop event.
            DB::table('outreach_quota_lock')->where('id', 1)->lockForUpdate()->first();
            if (! $fresh || ! $this->isValidMessage($fresh)) {
                if ($fresh) {
                    if (!$fresh->sent_at) SendControl::record($fresh,$this->blockedReason($fresh));
                    DB::table('outreach_deferred_messages')->where('message_id', $fresh->id)
                        ->where('reason', 'dispatched')->delete();
                    DB::table('audience_welcome_deliveries')->where('message_id', $fresh->id)
                        ->where('workspace_id', $fresh->workspace_id)
                        ->where('status', 'queued')->update(['status' => 'stopped', 'updated_at' => now('UTC')]);
                }
                return null;
            }

            if (config('delivery.external') && SmtpHandoff::pending($fresh)->exists()) {
                DB::table('outreach_deferred_messages')->where('message_id', $fresh->id)->delete();
                return null;
            }

            $binding = DB::table('outreach_campaign_senders')->where('campaign_id', $fresh->source_id)
                ->where('workspace_id', $fresh->workspace_id)->first();
            $sender = null;
            if ($fresh->isCampaign() && $binding) {
                $sender = DB::table('outreach_senders')->where('id', $binding->sender_id)
                    ->where('workspace_id', $fresh->workspace_id)->first();
                $serviceType = DB::table('sendportal_campaigns as campaign')
                    ->join('sendportal_email_services as service', 'campaign.email_service_id', '=', 'service.id')
                    ->where('campaign.id', $fresh->source_id)
                    ->where('campaign.workspace_id', $fresh->workspace_id)
                    ->where('service.workspace_id', $fresh->workspace_id)
                    ->value('service.type_id');
                if (! $sender || (int) $serviceType !== EmailServiceType::SMTP) {
                    SendControl::record($fresh,'Missing sender or incompatible email service');
                    return null;
                }
                $fresh->from_name = $sender->name;
                $fresh->from_email = $sender->email;
                $fresh->save();
            }

            $now = CarbonImmutable::now('UTC');
            $hold = SendControl::hold($fresh,$now);
            if ($hold) {
                if ($hold['retry_at'] === null) {
                    SendControl::record($fresh,$hold['reason'] === 'merged_lead' ? 'Lead was merged' : 'Contact has a zero sending limit');
                    DB::table('outreach_deferred_messages')->where('message_id',$fresh->id)->delete();
                } else {
                    DB::table('outreach_deferred_messages')->updateOrInsert(['message_id'=>$fresh->id],
                        $hold + ['created_at'=>$now,'updated_at'=>$now]);
                }
                return null;
            }
            $temporary = app(DeliverabilityHolds::class)->check($fresh->workspace_id,$fresh->recipient_email,$now);
            if ($temporary) {
                DB::table('outreach_deferred_messages')->updateOrInsert(['message_id'=>$fresh->id],
                    $temporary+['created_at'=>$now,'updated_at'=>$now]);
                return null;
            }
            $serviceId = null;
            if ($fresh->isCampaign()) {
                $serviceId = DB::table('sendportal_campaigns')->where('id', $fresh->source_id)
                    ->where('workspace_id', $fresh->workspace_id)->value('email_service_id');
                if ($serviceId) {
                    $hold = app(MailboxSafety::class)->check((int) $fresh->workspace_id, (int) $serviceId, (string) $fresh->from_email, $now);
                    if ($hold) {
                        DB::table('outreach_deferred_messages')->updateOrInsert(
                            ['message_id' => $fresh->id],
                            ['retry_at' => $hold['retry_at'], 'reason' => $hold['reason'], 'created_at' => $now, 'updated_at' => $now]
                        );
                        return null;
                    }
                }
            }
            $deferred = DB::table('outreach_deferred_messages')->where('message_id', $fresh->id)->first();
            // For a dispatched retry, retry_at is the scheduler's lease expiry.
            if ($deferred && $deferred->reason !== 'dispatched'
                && $now->lessThan(CarbonImmutable::parse($deferred->retry_at, 'UTC'))) {
                return null;
            }

            $date = $now->format('Y-m-d');
            $minute = $now->format('Y-m-d H:i:00');
            $dailyCount = (int) DB::table('outreach_daily_usage')->where('usage_date', $date)->value('sent_count');
            $minuteCount = (int) DB::table('outreach_minute_usage')->where('usage_minute', $minute)->value('sent_count');
            $dailyLimit = max(0, (int) config('outreach.daily_limit'));
            $minuteLimit = max(0, (int) config('outreach.minute_limit'));

            if ($dailyCount >= $dailyLimit || $minuteCount >= $minuteLimit) {
                $dailyBlocked = $dailyCount >= $dailyLimit;
                $retryAt = $dailyBlocked ? $now->addDay()->startOfDay() : $now->addMinute()->startOfMinute();
                DB::table('outreach_deferred_messages')->updateOrInsert(
                    ['message_id' => $fresh->id],
                    ['retry_at' => $retryAt, 'reason' => $dailyBlocked ? 'daily_limit' : 'minute_limit', 'created_at' => $now, 'updated_at' => $now]
                );

                return null;
            }

            DB::table('outreach_daily_usage')->updateOrInsert(
                ['usage_date' => $date],
                ['sent_count' => $dailyCount + 1]
            );
            DB::table('outreach_minute_usage')->updateOrInsert(
                ['usage_minute' => $minute],
                ['sent_count' => $minuteCount + 1]
            );

            $id = OutreachSenderContext::withReplyTo($sender?->reply_to, fn (): ?string => parent::handle($fresh), $fresh);
            DB::table('outreach_deferred_messages')->where('message_id', $fresh->id)->delete();
            if ($id !== null) {
                DB::table('marketing_incidents')->where('message_id',$fresh->id)->delete();
                if (config('delivery.external')) {
                    // Commit the guard removal together with sent_at, never before.
                    if (SmtpHandoff::pending($fresh)->delete() !== 1) {
                        throw new \LogicException('Expected an SMTP handoff for this message.');
                    }
                    if ($serviceId) {
                        app(MailboxSafety::class)->recordSubmission((int) $fresh->workspace_id,
                            (int) $serviceId, (string) $fresh->from_email, CarbonImmutable::now('UTC'));
                    }
                }
                DB::table('audience_welcome_deliveries')->where('message_id', $fresh->id)
                    ->where('workspace_id', $fresh->workspace_id)
                    ->where('status', 'queued')->update(['status' => 'sent', 'updated_at' => now('UTC')]);
            }

            return $id;
        });
    }

    private function blockedReason(Message $message): string
    {
        $lead = DB::table('sendportal_subscribers')->where('workspace_id',$message->workspace_id)
            ->where('id',$message->subscriber_id)->first();
        if (!$lead || $lead->email !== $message->recipient_email) return 'Lead missing or email changed';
        if ($lead->unsubscribed_at) return 'Unsubscribed';
        if (DB::table('outreach_suppressions')->where('workspace_id',$message->workspace_id)
            ->where('email',strtolower(trim($message->recipient_email)))->exists()) return 'Suppressed address';
        if (!$this->welcomeMaySend($message)) return 'Signup unconfirmed or lead already replied';
        if (!$this->sequenceMaySend($message,(bool)$lead->outreach_only)) return 'Audience preference or inactive follow-up';
        if (!app(CampaignApprovalGate::class)->canDispatch($message)) return 'Campaign approval required';
        return 'Message or source is no longer eligible';
    }

    protected function isValidMessage(Message $message): bool
    {
        if (!parent::isValidMessage($message)) {
            return false;
        }
        $lead = $message->subscriber()
            ->where('workspace_id', $message->workspace_id)
            ->where('email', $message->recipient_email)
            ->whereNull('unsubscribed_at')
            ->lockForUpdate()->first(['id','outreach_only']);

        return $lead !== null
            && ! DB::table('outreach_suppressions')
                ->where('workspace_id', $message->workspace_id)
                ->where('email', strtolower(trim($message->recipient_email)))
                ->exists()
            && $this->sequenceMaySend($message, (bool) $lead->outreach_only)
            && $this->welcomeMaySend($message)
            && app(CampaignApprovalGate::class)->canDispatch($message);
    }

    protected function getMergedContent(Message $message): string
    {
        $entry = ConversationOutbox::entry($message);
        $html = $entry ? '<p>'.nl2br(e($entry->body)).'</p>' : SignupAttribution::decorate(parent::getMergedContent($message), $message);
        if (config('delivery.external')) {
            $remove = route('sendportal.subscriptions.unsubscribe', $message->hash);
            if (!str_contains($html, $remove)) {
                $html .= '<p><a href="'.e($remove).'">Unsubscribe</a></p>';
            }
        }
        if (config('delivery.external')) {
            $html .= '<p><a href="'.e(route('conversations.preferences',$message->hash)).'">Email preferences</a></p>';
        }
        $message->submitted_html = $html;
        // MarkAsSent persists this field and the transport ID on the same instance.
        return $html;
    }

    private function sequenceMaySend(Message $message, bool $outreachOnly): bool
    {
        if ($entry = ConversationOutbox::entry($message)) return ConversationOutbox::permits($message,$entry);
        $permitted = \App\Automation\Engine::permits($message);
        if ($permitted !== null) return $permitted;

        $enrollment = DB::table('outreach_sequence_messages as mapping')
            ->join('outreach_enrollments as enrollment', 'mapping.enrollment_id', '=', 'enrollment.id')
            ->join('outreach_sequences as sequence', 'sequence.id', '=', 'enrollment.sequence_id')
            ->where('mapping.message_id', $message->id)
            ->select('enrollment.subscriber_id', 'enrollment.status', 'enrollment.workspace_id', 'sequence.active')
            ->first();

        // Prospects can receive explicitly enrolled outreach, never a broadcast.
        if (!$enrollment) {
            if ($outreachOnly) return false;
            $welcome = DB::table('audience_welcome_deliveries')->where('message_id',$message->id)->exists();
            return \App\Services\RecipientPreferences::allows($message->workspace_id,$message->subscriber_id,
                $welcome ? 'follow_up' : 'newsletter');
        }

        return (
            (int) $enrollment->subscriber_id === (int) $message->subscriber_id &&
            (int) $enrollment->workspace_id === (int) $message->workspace_id
            && (bool) $enrollment->active
            && $enrollment->status === 'active'
            && \App\Services\RecipientPreferences::allows($message->workspace_id,$message->subscriber_id,'follow_up')
            && !DB::table('conversation_crm')->where('workspace_id',$message->workspace_id)
                ->where('subscriber_id',$message->subscriber_id)->where('follow_up_paused',true)->exists()
            && ! app(ReplyState::class)->hasReplied($message->workspace_id, $message->recipient_email)
        );
    }

    private function welcomeMaySend(Message $message): bool
    {
        $consent = DB::table('audience_welcome_deliveries as delivery')
            ->join('audience_consents as consent', 'delivery.consent_id', '=', 'consent.id')
            ->where('delivery.message_id', $message->id)
            ->select('consent.workspace_id', 'consent.status', 'consent.email')
            ->first();

        return ! $consent || (
            (int) $consent->workspace_id === (int) $message->workspace_id
            && $consent->status === 'confirmed'
            && strtolower(trim($consent->email)) === strtolower(trim($message->recipient_email))
            && ! app(ReplyState::class)->hasReplied($message->workspace_id, $message->recipient_email)
        );
    }
}
