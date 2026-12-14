<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Outreach\ReplyState;
use App\Outreach\EnrollRecipients;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Events\MessageDispatchEvent;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\Message;

final class DispatchOutreachFollowups extends Command
{
    protected $signature = 'outreach:dispatch-followups';

    protected $description = 'Queue due follow-up messages and retry messages delayed by the shared sending budget';

    public function handle(ReplyState $replies): int
    {
        $now = CarbonImmutable::now('UTC');
        $enroller = app(EnrollRecipients::class);
        $automations = DB::table('outreach_sequences')->where('active',true)->whereNotNull('audience_source_type')->lazyById(100);
        foreach ($automations as $sequence) {
            try {
                $enroller->enroll($sequence->workspace_id,$sequence->id,[$sequence->audience_source_type=>$sequence->audience_source_id],true);
            } catch (\Illuminate\Validation\ValidationException $error) {
                // A deleted audience stops new enrollments without interrupting other sequences.
                report($error);
            }
        }

        $due = DB::table('outreach_enrollments as enrollment')
            ->join('outreach_sequences as sequence', 'sequence.id', '=', 'enrollment.sequence_id')
            ->where('enrollment.status', 'active')->where('sequence.active', true)
            ->select('enrollment.id')->lazyById(200, 'enrollment.id', 'id');

        foreach ($due as $row) {
            $id = $row->id;
            DB::transaction(function () use ($id, $now, $replies): void {
                $enrollment = DB::table('outreach_enrollments')->where('id', $id)->lockForUpdate()->first();
                if (! $enrollment || $enrollment->status !== 'active'
                    || ! DB::table('outreach_sequences')->where('id', $enrollment->sequence_id)->where('active', true)->exists()) {
                    return;
                }

                $subscriber = DB::table('sendportal_subscribers')->where('id', $enrollment->subscriber_id)
                    ->where('workspace_id', $enrollment->workspace_id)->first();
                if (! $subscriber || $subscriber->unsubscribed_at || $replies->hasReplied($enrollment->workspace_id, $subscriber->email)
                    || DB::table('outreach_suppressions')->where('workspace_id', $enrollment->workspace_id)
                        ->where('email', strtolower(trim($subscriber->email)))->exists()) {
                    DB::table('outreach_enrollments')->where('id', $id)->update(['status' => 'stopped', 'updated_at' => $now]);
                    return;
                }

                $last = DB::table('outreach_sequence_messages as mapping')
                    ->join('outreach_sequence_steps as step', 'mapping.step_id', '=', 'step.id')
                    ->join('sendportal_messages as message', 'mapping.message_id', '=', 'message.id')
                    ->where('mapping.enrollment_id', $id)->orderByDesc('step.position')
                    ->first(['step.position', 'message.id', 'message.sent_at', 'message.opened_at', 'message.clicked_at']);
                if ($last && ! $last->sent_at) {
                    return;
                }

                $position = $last ? $last->position + 1 : 1;
                $step = DB::table('outreach_sequence_steps')->where('sequence_id', $enrollment->sequence_id)
                    ->where('position', $position)->first();
                if (! $step) {
                    DB::table('outreach_enrollments')->where('id', $id)->update(['status' => 'complete', 'updated_at' => $now]);
                    return;
                }

                $base = $last ? CarbonImmutable::parse($last->sent_at, 'UTC') : CarbonImmutable::parse($enrollment->started_at, 'UTC');
                if ($now->lessThan($base->addHours($step->delay_hours))) {
                    return;
                }

                $alternate = match ($step->routing) {
                    'split' => hexdec(substr(hash('sha256', $step->id.':'.$enrollment->subscriber_id), 0, 4)) % 2 === 1,
                    'opened' => $last && $last->opened_at,
                    'clicked' => $last && $last->clicked_at,
                    'converted' => $last && DB::table('outreach_events')->where('workspace_id',$enrollment->workspace_id)
                        ->where('message_id',$last->id)->where('event_type','conversion')->exists(),
                    default => false,
                };
                $campaign = Campaign::query()->whereKey($alternate ? $step->alternate_campaign_id : $step->campaign_id)
                    ->where('workspace_id', $enrollment->workspace_id)->whereNotNull('email_service_id')->first();
                if (! $campaign || ! $campaign->subject || ! $campaign->content || ! $campaign->from_email) {
                    DB::table('outreach_enrollments')->where('id', $id)->update(['status' => 'stopped', 'updated_at' => $now]);
                    return;
                }

                $message = Message::create([
                    'workspace_id' => $enrollment->workspace_id,
                    'subscriber_id' => $subscriber->id,
                    'source_type' => Campaign::class,
                    'source_id' => $campaign->id,
                    'recipient_email' => $subscriber->email,
                    'subject' => $campaign->subject,
                    'from_name' => $campaign->from_name ?: $campaign->from_email,
                    'from_email' => $campaign->from_email,
                    'queued_at' => $now,
                ]);
                DB::table('outreach_sequence_messages')->insert([
                    'enrollment_id' => $id, 'step_id' => $step->id, 'message_id' => $message->id, 'variant' => $alternate ? 'B' : 'A',
                ]);
                DB::afterCommit(static function () use ($message): void {
                    event(new MessageDispatchEvent($message));
                });
            }, 3);
        }

        $retryIds = DB::table('outreach_deferred_messages')->where('retry_at', '<=', $now)
            ->orderBy('retry_at')->limit(200)->pluck('message_id');
        foreach ($retryIds as $messageId) {
            DB::transaction(function () use ($messageId, $now): void {
                $held = DB::table('outreach_deferred_messages')->where('message_id', $messageId)->lockForUpdate()->first();
                if (! $held || CarbonImmutable::parse($held->retry_at, 'UTC')->greaterThan($now)) {
                    return;
                }
                $message = Message::find($messageId);
                if (! $message || $message->sent_at) {
                    DB::table('outreach_deferred_messages')->where('message_id', $messageId)->delete();
                    return;
                }
                DB::table('outreach_deferred_messages')->where('message_id', $messageId)
                    ->update(['reason' => 'dispatched', 'retry_at' => $now->addMinutes(2), 'updated_at' => $now]);
                DB::afterCommit(static function () use ($message): void {
                    event(new MessageDispatchEvent($message));
                });
            }, 3);
        }

        return self::SUCCESS;
    }
}
