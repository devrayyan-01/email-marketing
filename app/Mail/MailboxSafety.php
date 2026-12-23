<?php

declare(strict_types=1);

namespace App\Mail;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class MailboxSafety
{
    public function check(int $workspace, int $service, string $address, CarbonImmutable $now): ?array
    {
        $mailbox = DB::table('mailbox_connections')->where('workspace_id', $workspace)
            ->where('email_service_id', $service)->where('address', strtolower($address))
            ->lockForUpdate()->first();
        if (!$mailbox) return null;

        if ($mailbox->pause_reason) return ['reason' => 'mailbox_paused', 'retry_at' => $now->addDay()];
        if ($mailbox->credential_expires_at && $now->greaterThanOrEqualTo(CarbonImmutable::parse($mailbox->credential_expires_at))) {
            return $this->pause($mailbox->id, 'credential_expired', $now);
        }

        // Count distinct affected messages, never duplicate provider webhooks.
        $bad = DB::table('outreach_events as e')->join('sendportal_messages as m', 'm.id', '=', 'e.message_id')
            ->where('e.workspace_id', $workspace)->where('m.workspace_id', $workspace)
            ->whereRaw('lower(m.from_email) = ?', [strtolower($address)])->where('m.sent_at', '>=', $now->subDay())
            ->where(function ($query): void {
                $query->where('e.event_type', 'complaint')->orWhere(function ($bounce): void {
                    $bounce->where('e.event_type', 'bounce')->where(function ($class): void {
                        $class->whereNull('e.bounce_class')->orWhere('e.bounce_class', '<>', 'temporary');
                    });
                });
            })->distinct()->count('m.id');
        $sent = DB::table('sendportal_messages')->where('workspace_id', $workspace)
            ->whereRaw('lower(from_email) = ?', [strtolower($address)])->where('sent_at', '>=', $now->subDay())->count();
        if ($bad >= 3 && $sent >= 20 && $bad / $sent >= 0.05) {
            return $this->pause($mailbox->id, 'feedback_threshold', $now);
        }

        $limits = $this->limits($mailbox, $now);
        $daily = DB::table('sendportal_messages')->where('workspace_id', $workspace)
            ->whereRaw('lower(from_email) = ?', [strtolower($address)])->where('sent_at', '>=', $now->startOfDay())->count();
        if ($daily >= $limits['daily']) return ['reason' => 'mailbox_daily_limit', 'retry_at' => $now->addDay()->startOfDay()];
        $minute = DB::table('sendportal_messages')->where('workspace_id', $workspace)
            ->whereRaw('lower(from_email) = ?', [strtolower($address)])->where('sent_at', '>=', $now->startOfMinute())->count();
        if ($minute >= $limits['minute']) return ['reason' => 'mailbox_minute_limit', 'retry_at' => $now->addMinute()->startOfMinute()];
        return null;
    }

    public function limits(object $mailbox, CarbonImmutable $now): array
    {
        $days = $mailbox->ramp_started_at ? CarbonImmutable::parse($mailbox->ramp_started_at)->diffInDays($now) : 0;
        $fraction = $days < 7 ? 0.25 : ($days < 14 ? 0.5 : 1.0);
        return ['daily' => max(1, (int) floor($mailbox->daily_limit * $fraction)),
            'minute' => max(1, (int) floor($mailbox->minute_limit * $fraction))];
    }

    public function expiry(object $mailbox, CarbonImmutable $now): void
    {
        if (!$mailbox->credential_expires_at || $mailbox->pause_reason) return;
        $expires = CarbonImmutable::parse($mailbox->credential_expires_at, 'UTC');
        if ($now->greaterThanOrEqualTo($expires)) {
            $this->pause($mailbox->id, 'credential_expired', $now);
        } elseif ($now->greaterThanOrEqualTo($expires->subDays(7))) {
            $this->alert($mailbox, 'credential_expiring', 'Mailbox credential expires within seven days.', $now);
        }
    }

    private function pause(int $id, string $reason, CarbonImmutable $now): array
    {
        $mailbox = DB::table('mailbox_connections')->where('id', $id)->first();
        DB::table('mailbox_connections')->where('id', $id)->update(['pause_reason' => $reason, 'paused_at' => $now, 'updated_at' => $now]);
        if ($mailbox) {
            $message = $reason === 'feedback_threshold'
                ? 'Mailbox paused after frequent bounces or complaints. Review delivery feedback before resuming.'
                : 'Mailbox paused because its credential expired. Update the credential before resuming.';
            $this->alert($mailbox, $reason, $message, $now);
        }
        return ['reason' => 'mailbox_paused', 'retry_at' => $now->addDay()];
    }

    private function alert(object $mailbox, string $kind, string $body, CarbonImmutable $now): void
    {
        DB::table('mailbox_alerts')->insertOrIgnore(['workspace_id' => $mailbox->workspace_id,
            'mailbox_id' => $mailbox->id, 'kind' => $kind, 'body' => $body, 'created_at' => $now]);
    }
}
