<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Outreach\ReplyState;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Events\MessageDispatchEvent;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\Message;
use Sendportal\Base\Models\Subscriber;

final class DispatchWelcomeStep implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly int $deliveryId)
    {
        $this->onQueue('default');
    }

    public function handle(): void
    {
        $messageId = DB::transaction(function (): ?int {
            $delivery = DB::table('audience_welcome_deliveries')->where('id', $this->deliveryId)->lockForUpdate()->first();
            if (! $delivery || $delivery->status !== 'pending') {
                return null;
            }
            $consent = DB::table('audience_consents')->where('id', $delivery->consent_id)->where('workspace_id', $delivery->workspace_id)->first();
            $step = DB::table('audience_welcome_steps')->where('id', $delivery->step_id)->where('workspace_id', $delivery->workspace_id)->first();
            if (! $consent || ! $step || $consent->status !== 'confirmed') {
                $this->stop();
                return null;
            }
            $subscriber = Subscriber::where('workspace_id', $delivery->workspace_id)->whereKey($consent->subscriber_id)
                ->whereRaw('lower(email) = lower(?)', [$consent->email])->whereNull('unsubscribed_at')->where('outreach_only',false)->first();
            if (! $subscriber || (class_exists(ReplyState::class) && app(ReplyState::class)->hasReplied($delivery->workspace_id, $consent->email))) {
                $this->stop();
                return null;
            }
            $campaign = Campaign::where('workspace_id', $delivery->workspace_id)->find($step->campaign_id);
            if (! $campaign) {
                $this->stop();
                return null;
            }
            $message = Message::create([
                'workspace_id' => $delivery->workspace_id,
                'subscriber_id' => $subscriber->id,
                'source_type' => Campaign::class,
                'source_id' => $campaign->id,
                'recipient_email' => $subscriber->email,
                'subject' => $campaign->subject,
                'from_name' => $campaign->from_name,
                'from_email' => $campaign->from_email,
                'queued_at' => now(),
            ]);
            DB::table('audience_welcome_deliveries')->where('id', $this->deliveryId)->update([
                'status' => 'queued', 'message_id' => $message->id, 'dispatched_at' => now(), 'updated_at' => now(),
            ]);
            return $message->id;
        });
        if ($messageId) {
            $message = Message::find($messageId);
            if ($message) {
                event(new MessageDispatchEvent($message));
            }
        }
    }

    private function stop(): void
    {
        DB::table('audience_welcome_deliveries')->where('id', $this->deliveryId)
            ->update(['status' => 'stopped', 'updated_at' => now()]);
    }
}
