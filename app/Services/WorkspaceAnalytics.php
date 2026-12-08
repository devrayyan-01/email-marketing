<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Campaign;

final class WorkspaceAnalytics
{
    public function data(int $workspace, int $days): array
    {
        $days = in_array($days, [7, 30, 90], true) ? $days : 30;
        $now = CarbonImmutable::now();
        $start = $now->startOfDay()->subDays($days - 1);

        $sources = [
            'sent' => ['sendportal_messages', 'sent_at'],
            'delivered' => ['sendportal_messages', 'delivered_at'],
            'opened' => ['sendportal_messages', 'opened_at'],
            'clicked' => ['sendportal_messages', 'clicked_at'],
            'bounced' => ['sendportal_messages', 'bounced_at'],
            'complained' => ['sendportal_messages', 'complained_at'],
            'submitted' => ['audience_consents', 'requested_at'],
            'confirmed' => ['audience_consents', 'confirmed_at'],
        ];
        $series = [];
        $totals = [];
        foreach ($sources as $name => [$table, $column]) {
            $series[$name] = $this->dailyCounts($table, $column, $workspace, $start, $now);
            $totals[$name] = array_sum($series[$name]);
        }

        $daily = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->addDays($i);
            $key = $day->format('Y-m-d');
            $daily[] = [
                'date' => $key,
                'label' => $day->format('j M'),
                'sent' => $series['sent'][$key] ?? 0,
                'delivered' => $series['delivered'][$key] ?? 0,
                'opened' => $series['opened'][$key] ?? 0,
                'clicked' => $series['clicked'][$key] ?? 0,
                'submitted' => $series['submitted'][$key] ?? 0,
                'confirmed' => $series['confirmed'][$key] ?? 0,
            ];
        }

        // Rates describe one sent-message cohort, so late outcomes cannot make
        // their numerators larger than the denominator from a different cohort.
        $messageCohort = DB::table('sendportal_messages')
            ->where('workspace_id', $workspace)
            ->whereBetween('sent_at', [$start, $now])
            ->selectRaw('count(*) AS sent, count(delivered_at) AS delivered, count(opened_at) AS opened, count(clicked_at) AS clicked')
            ->first();
        $sentCohort = (int) $messageCohort->sent;

        $consentCohort = DB::table('audience_consents')
            ->where('workspace_id', $workspace)
            ->whereBetween('requested_at', [$start, $now])
            ->selectRaw('count(*) AS submitted, count(confirmed_at) AS confirmed')
            ->first();
        $submittedCohort = (int) $consentCohort->submitted;

        $forms = DB::table('audience_forms AS form')
            ->leftJoin('audience_consents AS consent', function ($join) use ($workspace, $start, $now) {
                $join->on('consent.form_id', '=', 'form.id')
                    ->where('consent.workspace_id', '=', $workspace)
                    ->whereBetween('consent.requested_at', [$start, $now]);
            })
            ->where('form.workspace_id', $workspace)
            ->groupBy('form.id', 'form.name')
            ->selectRaw('form.id, form.name, count(consent.id) AS submitted, count(consent.confirmed_at) AS confirmed')
            ->orderByDesc('submitted')
            ->orderBy('form.name')
            ->orderBy('form.id')
            ->get()
            ->map(function ($row): array {
                $submitted = (int) $row->submitted;
                $confirmed = (int) $row->confirmed;

                return [
                    'id' => (int) $row->id,
                    'name' => $row->name,
                    'submitted' => $submitted,
                    'confirmed' => $confirmed,
                    'confirmation_rate' => $this->rate($confirmed, $submitted),
                ];
            })->all();

        $campaigns = DB::table('sendportal_campaigns AS campaign')
            ->leftJoin('sendportal_messages AS message', function ($join) use ($workspace, $start, $now) {
                $join->on('message.source_id', '=', 'campaign.id')
                    ->where('message.source_type', '=', Campaign::class)
                    ->where('message.workspace_id', '=', $workspace)
                    ->whereBetween('message.sent_at', [$start, $now]);
            })
            ->where('campaign.workspace_id', $workspace)
            ->groupBy('campaign.id', 'campaign.name')
            ->selectRaw('campaign.id, campaign.name, count(message.id) AS sent, count(message.delivered_at) AS delivered, count(message.opened_at) AS opened, count(message.clicked_at) AS clicked, count(message.bounced_at) AS bounced, count(message.complained_at) AS complained')
            ->orderByDesc('sent')
            ->orderBy('campaign.id')
            ->get()
            ->map(function ($row): array {
                $sent = (int) $row->sent;

                return [
                    'id' => (int) $row->id,
                    'name' => $row->name,
                    'sent' => $sent,
                    'delivered' => (int) $row->delivered,
                    'opened' => (int) $row->opened,
                    'clicked' => (int) $row->clicked,
                    'bounced' => (int) $row->bounced,
                    'complained' => (int) $row->complained,
                    'delivery_rate' => $this->rate((int) $row->delivered, $sent),
                    'open_rate' => $this->rate((int) $row->opened, $sent),
                    'click_rate' => $this->rate((int) $row->clicked, $sent),
                ];
            })->all();

        return [
            'days' => $days,
            'daily' => $daily,
            'kpis' => [
                'sent' => $totals['sent'],
                'delivered' => $totals['delivered'],
                'opened' => $totals['opened'],
                'clicked' => $totals['clicked'],
                'bounced' => $totals['bounced'],
                'complained' => $totals['complained'],
                'delivered_in_cohort' => (int) $messageCohort->delivered,
                'opened_in_cohort' => (int) $messageCohort->opened,
                'clicked_in_cohort' => (int) $messageCohort->clicked,
                'delivery_rate' => $this->rate((int) $messageCohort->delivered, $sentCohort),
                'open_rate' => $this->rate((int) $messageCohort->opened, $sentCohort),
                'click_rate' => $this->rate((int) $messageCohort->clicked, $sentCohort),
            ],
            'conversions' => [
                'submitted' => $totals['submitted'],
                'confirmed' => $totals['confirmed'],
                'cohort_confirmed' => (int) $consentCohort->confirmed,
                'confirmation_rate' => $this->rate((int) $consentCohort->confirmed, $submittedCohort),
            ],
            'forms' => $forms,
            'campaigns' => $campaigns,
        ];
    }

    private function dailyCounts(string $table, string $column, int $workspace, CarbonImmutable $start, CarbonImmutable $now): array
    {
        $rows = DB::table($table)
            ->where('workspace_id', $workspace)
            ->whereBetween($column, [$start, $now])
            ->selectRaw("to_char(date_trunc('day', {$column}), 'YYYY-MM-DD') AS day, count(*) AS total")
            ->groupByRaw("date_trunc('day', {$column})")
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $counts[$row->day] = (int) $row->total;
        }

        return $counts;
    }

    private function rate(int $numerator, int $denominator): ?float
    {
        return $denominator > 0 ? round($numerator * 100 / $denominator, 1) : null;
    }
}
