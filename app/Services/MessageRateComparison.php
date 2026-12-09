<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class MessageRateComparison
{
    /** Measure both periods by send date so each outcome belongs to its original denominator. */
    public static function forWorkspace(int $workspace, CarbonImmutable $previousStart, CarbonImmutable $start, CarbonImmutable $end, string $recipient = ''): array
    {
        $rows = DB::table('sendportal_messages')
            ->where('workspace_id', $workspace)
            ->whereBetween('sent_at', [$previousStart, $end])
            ->when($recipient !== '', fn ($query) => $query->whereRaw('lower(recipient_email) = lower(?)', [$recipient]))
            ->selectRaw('CASE WHEN sent_at >= ? THEN 1 ELSE 0 END AS period', [$start])
            ->selectRaw('count(*) AS sent, count(delivered_at) AS delivered, count(opened_at) AS opened,
                count(clicked_at) AS clicked, count(unsubscribed_at) AS optouts,
                count(complained_at) AS complained, count(bounced_at) AS bounced')
            ->groupBy('period')->get()->keyBy('period');

        $comparison = [];
        foreach (['current' => 1, 'previous' => 0] as $period => $key) {
            $row = $rows->get($key);
            $sent = (int) ($row->sent ?? 0);
            $counts = $rates = [];
            foreach (['delivered', 'opened', 'clicked', 'optouts', 'complained', 'bounced'] as $metric) {
                $counts[$metric] = (int) ($row->$metric ?? 0);
                $rates[$metric] = $sent ? round($counts[$metric] * 100 / $sent, 1) : null;
            }
            $comparison[$period] = compact('sent', 'counts', 'rates');
        }

        return $comparison;
    }
}
