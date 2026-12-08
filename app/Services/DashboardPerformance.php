<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class DashboardPerformance
{
    /**
     * The chart counts events in their calendar month. The recipient table instead
     * groups messages sent during the selected period, including later outcomes.
     */
    public function data(int $workspace, string $search = '', int $period = 6): array
    {
        $period = $this->period($period);
        $now = CarbonImmutable::now();
        $firstMonth = $now->startOfMonth()->subMonths($period - 1);
        $priorMonth = $now->startOfMonth()->subMonth();
        $seriesStart = $firstMonth->lessThan($priorMonth) ? $firstMonth : $priorMonth;

        $series = [];
        foreach (['sent', 'delivered', 'opened'] as $event) {
            $series[$event] = $this->monthlyCounts('sendportal_messages', $event.'_at', $workspace, $seriesStart, $now);
        }
        $series['subscribed'] = $this->monthlyCounts('sendportal_subscribers', 'created_at', $workspace, $seriesStart, $now);
        $series['unsubscribed'] = $this->monthlyCounts('sendportal_subscribers', 'unsubscribed_at', $workspace, $seriesStart, $now);

        $months = [];
        $metrics = [];
        foreach (['sent', 'delivered', 'subscribed', 'unsubscribed'] as $name) {
            $current = $series[$name][$now->format('Y-m')] ?? 0;
            $previous = $series[$name][$priorMonth->format('Y-m')] ?? 0;
            $metrics[$name] = [
                'value' => $current,
                'change' => $previous > 0 ? round(($current - $previous) * 100 / $previous, 1) : null,
                'trend' => [],
            ];
        }

        for ($i = 0; $i < $period; $i++) {
            $month = $firstMonth->addMonths($i);
            $key = $month->format('Y-m');
            $months[] = [
                'month' => $key,
                'label' => $month->format('M'),
                'sent' => $series['sent'][$key] ?? 0,
                'delivered' => $series['delivered'][$key] ?? 0,
                'opened' => $series['opened'][$key] ?? 0,
            ];
            foreach ($metrics as $name => &$metric) {
                $metric['trend'][] = $series[$name][$key] ?? 0;
            }
            unset($metric);
        }

        $cohort = DB::table('sendportal_messages')
            ->where('workspace_id', $workspace)
            ->where('sent_at', '>=', $now->startOfMonth())
            ->where('sent_at', '<=', $now)
            ->selectRaw('count(*) AS sent, count(delivered_at) AS delivered, count(opened_at) AS opened')
            ->first();
        $sent = (int) $cohort->sent;

        return [
            'current_month' => $now->format('Y-m'),
            'metrics' => $metrics,
            'months' => $months,
            'performance' => $this->performanceRows($workspace, $search, $period)
                ->paginate(25)
                ->withPath(route('sendportal.dashboard'))
                ->appends(['q' => $search, 'period' => $period]),
            'geography' => [],
            'delivery_rate' => $sent ? round((int) $cohort->delivered * 100 / $sent, 1) : null,
            'open_rate' => $sent ? round((int) $cohort->opened * 100 / $sent, 1) : null,
        ];
    }

    /**
     * The same ordered, workspace-scoped result is used by pagination and CSV export.
     */
    public function performanceRows(int $workspace, string $search = '', int $period = 6): Builder
    {
        $period = $this->period($period);
        $now = CarbonImmutable::now();
        $start = $now->startOfMonth()->subMonths($period - 1);
        $search = trim($search);

        $grouped = DB::table('sendportal_messages AS m')
            ->where('m.workspace_id', $workspace)
            ->where('m.sent_at', '>=', $start)
            ->where('m.sent_at', '<=', $now)
            ->when($search !== '', fn (Builder $query) => $query->whereRaw(
                "m.recipient_email ILIKE ? ESCAPE '\\'",
                ['%'.addcslashes($search, '\\%_').'%']
            ))
            ->groupByRaw('lower(m.recipient_email)')
            ->selectRaw('min(m.id) AS id, min(m.recipient_email) AS email, max(m.sent_at) AS date')
            ->selectRaw('count(*) AS sent, count(m.clicked_at) AS clicked, count(m.delivered_at) AS delivered')
            ->selectRaw('count(m.unsubscribed_at) AS unsubscribed, count(m.complained_at) AS complained, count(m.opened_at) AS opened');

        return DB::query()->fromSub($grouped, 'performance')
            ->select('performance.*')
            ->orderByDesc('date')
            ->orderBy('email')
            ->orderBy('id');
    }

    private function monthlyCounts(string $table, string $column, int $workspace, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $rows = DB::table($table)
            ->where('workspace_id', $workspace)
            ->where($column, '>=', $start)
            ->where($column, '<=', $end)
            ->selectRaw("to_char(date_trunc('month', {$column}), 'YYYY-MM') AS month, count(*) AS total")
            ->groupByRaw("date_trunc('month', {$column})")
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $counts[$row->month] = (int) $row->total;
        }

        return $counts;
    }

    private function period(int $period): int
    {
        return in_array($period, [3, 6, 12], true) ? $period : 6;
    }
}
