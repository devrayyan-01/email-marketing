<?php

declare(strict_types=1);

namespace App\Mail;

use Sendportal\Base\Models\Campaign;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class SendControl
{
    public static function configure(int $workspace, bool $paused, ?int $cap): void
    {
        DB::table('workspace_send_controls')->upsert([[
            'workspace_id'=>$workspace, 'paused'=>$paused, 'daily_cap'=>$cap, 'updated_at'=>now('UTC')
        ]], ['workspace_id'], ['paused','daily_cap','updated_at']);
    }

    public static function paused(int $workspace): bool
    {
        return (bool) DB::table('workspace_send_controls')->where('workspace_id',$workspace)->value('paused');
    }

    // Called while holding the existing dispatch lock, before consuming mailbox or shared quota.
    public static function hold(object $message, CarbonImmutable $now): ?array
    {
        $workspace = $message->workspace_id;
        $settings = DB::table('workspace_send_controls')->where('workspace_id',$workspace)->first();
        if ($settings?->paused) {
            return ['reason'=>'workspace_paused','retry_at'=>$now->addMinutes(5)];
        }
        if (($message->source_type ?? null) === Campaign::class
            && DB::table('campaign_send_pauses')->where('workspace_id', $workspace)
                ->where('campaign_id', $message->source_id)->exists()) {
            return ['reason'=>'campaign_paused','retry_at'=>$now->addMinutes(5)];
        }
        $profile = DB::table('lead_profiles')->where('workspace_id',$workspace)
            ->where('subscriber_id',$message->subscriber_id)->first(['daily_cap','merged_into_id']);
        $caps = array_filter([$profile?->daily_cap, $settings?->daily_cap], static fn ($value) => $value !== null);
        $limit = $caps ? min($caps) : null;
        if ($profile?->merged_into_id || $limit === 0) {
            return ['reason'=>$profile?->merged_into_id ? 'merged_lead' : 'contact_blocked','retry_at'=>null];
        }
        if ($limit === null) return null;

        $boundary = DB::table('sendportal_messages')->where('workspace_id',$workspace)
            ->whereRaw('lower(recipient_email) = ?', [strtolower(trim($message->recipient_email))])
            ->where('sent_at','>',$now->subDay())->orderByDesc('sent_at')
            ->offset($limit - 1)->value('sent_at');
        if (!$boundary) return null;
        return ['reason'=>'contact_limit','retry_at'=>CarbonImmutable::parse($boundary,'UTC')->addDay()->addSecond()];
    }

    public static function record(object $message, string $reason, bool $retryable = false): void
    {
        DB::table('marketing_incidents')->upsert([[
            'message_id'=>$message->id,'workspace_id'=>$message->workspace_id,
            'reason'=>$reason,'retryable'=>$retryable,'updated_at'=>now('UTC'),
        ]],['message_id'],['reason','retryable','updated_at']);
    }
}
