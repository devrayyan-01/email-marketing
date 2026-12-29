<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;

final class CampaignWorkbench
{
    public static function active(int $workspace): Builder
    {
        return Campaign::where('workspace_id', $workspace)->whereNull('archived_at')
            ->where(fn (Builder $state) => $state->where('status_id', CampaignStatus::STATUS_SENDING)
                ->orWhere(fn (Builder $due) => $due->where('status_id', CampaignStatus::STATUS_QUEUED)
                    ->where(fn (Builder $time) => $time->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now('UTC')))));
    }

    public static function scheduled(int $workspace): Builder
    {
        return Campaign::where('workspace_id', $workspace)->whereNull('archived_at')
            ->where('status_id', CampaignStatus::STATUS_QUEUED)->where('scheduled_at', '>', now('UTC'));
    }

    public const VIEWS = ['all'=>'All', 'draft'=>'Draft', 'scheduled'=>'Scheduled',
        'active'=>'Active', 'sent'=>'Sent', 'cancelled'=>'Cancelled', 'archived'=>'Archived'];

    public static function listing(int $workspace, string $tab, int $folder): Builder
    {
        $query = match ($tab) {
            'scheduled' => self::scheduled($workspace),
            'active' => self::active($workspace),
            'archived' => Campaign::where('workspace_id', $workspace)->whereNotNull('archived_at'),
            default => Campaign::where('workspace_id', $workspace)->whereNull('archived_at'),
        };

        return $query->when($folder > 0, fn (Builder $q) => $q->where('folder_id', $folder));
    }

    public function data(int $workspace, string $search, int|string $days, array $statuses, string $path, string $tab = 'all', int $folder = 0, bool $includeInsights = true): array
    {
        $allDates = $days === 'all';
        $days = $allDates ? 'all' : (in_array($days, [7, 30, 90], true) ? $days : 30);
        $chartDays = $allDates ? 90 : $days;
        $now = CarbonImmutable::now();
        $start = $now->startOfDay()->subDays($chartDays - 1);
        $search = trim($search);

        $base = self::listing($workspace, $tab, $folder)->whereIn('status_id', $statuses)
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $matching) use ($search): void {
                $like = '%'.addcslashes($search, '\\%_').'%';
                $matching->whereRaw("name ILIKE ? ESCAPE '\\'", [$like])
                    ->orWhereRaw("subject ILIKE ? ESCAPE '\\'", [$like]);
            }))
            ->when(! $allDates, fn (Builder $query) => $query->where(function (Builder $query) use ($workspace, $start, $now): void {
                $query->whereBetween('created_at', [$start, $now])
                    ->orWhereExists(function ($messages) use ($workspace, $start, $now): void {
                        $messages->selectRaw('1')->from('sendportal_messages AS activity')
                            ->whereColumn('activity.source_id', 'sendportal_campaigns.id')
                            ->where('activity.source_type', Campaign::class)
                            ->where('activity.workspace_id', $workspace)
                            ->where(function ($dates) use ($start, $now): void {
                                foreach (['sent_at', 'delivered_at', 'opened_at', 'clicked_at'] as $column) {
                                    $dates->orWhereBetween('activity.'.$column, [$start, $now]);
                                }
                            });
                    });
            }));

        // A list row needs a preview flag, never the full HTML email or audience payload.
        $campaigns = (clone $base)
            ->select(['id', 'name', 'subject', 'folder_id', 'workflow_status_id', 'status_id',
                'created_at', 'archived_at', 'template_id', 'save_as_draft', 'workspace_id'])
            ->selectRaw("nullif(trim(content), '') is not null as has_content")
            ->with('status')->when($tab === 'scheduled', fn ($q) => $q->orderBy('scheduled_at'))->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(\App\Support\TablePageSize::forRequest(25))->withPath($path)->appends([
                'tab' => $tab, 'folder' => $folder ?: null, 'q' => $search,
                'days' => $days,
                'status' => request()->query('status', 'all'),
            ]);
        $ids = $campaigns->getCollection()->pluck('id')->all();
        $rowCounts = DB::table('sendportal_messages')->where('workspace_id', $workspace)
            ->where('source_type', Campaign::class)->whereIn('source_id', $ids)
            ->groupBy('source_id')
            ->selectRaw('source_id, count(*) AS total, count(sent_at) AS sent, count(delivered_at) AS delivered, count(opened_at) AS opened, count(clicked_at) AS clicked')
            ->get()->keyBy('source_id');
        $sequenceIds = DB::table('outreach_sequence_steps AS step')
            ->join('outreach_sequences AS sequence', 'sequence.id', '=', 'step.sequence_id')
            ->where('sequence.workspace_id', $workspace)->whereIn('step.campaign_id', $ids)
            ->pluck('step.campaign_id')->flip();
        $welcomeIds = DB::table('audience_welcome_steps AS step')
            ->join('audience_forms AS form', 'form.id', '=', 'step.form_id')
            ->where('step.workspace_id', $workspace)->where('form.workspace_id', $workspace)
            ->whereIn('step.campaign_id', $ids)
            ->pluck('step.campaign_id')->flip();
        $paused = DB::table('campaign_send_pauses')->where('workspace_id', $workspace)
            ->whereIn('campaign_id', $ids)->pluck('campaign_id')->flip();
        $campaignRows = [];
        foreach ($campaigns as $campaign) {
            $id = $campaign->id;
            $counts = $rowCounts->get($id);
            $sent = (int) ($counts->sent ?? 0);
            $campaignRows[$id] = [
                'paused' => $paused->has($id),
                // Same eligibility as Campaign::canBeCancelled, using the grouped counts
                // instead of loading two message counts per sent draft.
                'can_cancel' => $campaign->queued || $campaign->sending
                    || ($campaign->sent && $campaign->save_as_draft && $sent < (int) ($counts->total ?? 0)),
                'type' => $sequenceIds->has($id) ? 'Sequence' : ($welcomeIds->has($id) ? 'Welcome' : 'Email'),
                'sent' => $sent,
                'delivered' => (int) ($counts->delivered ?? 0),
                'opened' => (int) ($counts->opened ?? 0),
                'clicked' => (int) ($counts->clicked ?? 0),
                'delivery_rate' => $this->rate((int) ($counts->delivered ?? 0), $sent),
                'open_rate' => $this->rate((int) ($counts->opened ?? 0), $sent),
                'click_rate' => $this->rate((int) ($counts->clicked ?? 0), $sent),
            ];
        }

        if (!$includeInsights) {
            return compact('campaigns', 'campaignRows');
        }

        $matchingIds = (clone $base)->select('id');
        $dailySeries = [];
        $dailySeries['created'] = DB::query()->fromSub((clone $base)->select('id', 'created_at'), 'campaign')
            ->whereBetween('created_at', [$start, $now])
            ->selectRaw("to_char(date_trunc('day', created_at), 'YYYY-MM-DD') AS day, count(*) AS total")
            ->groupByRaw("date_trunc('day', created_at)")->pluck('total', 'day')->all();
        foreach (['sent', 'opened', 'clicked', 'delivered'] as $event) {
            $column = $event.'_at';
            $dailySeries[$event] = DB::table('sendportal_messages')
                ->where('workspace_id', $workspace)->where('source_type', Campaign::class)
                ->whereIn('source_id', clone $matchingIds)->whereBetween($column, [$start, $now])
                ->selectRaw("to_char(date_trunc('day', {$column}), 'YYYY-MM-DD') AS day, count(*) AS total")
                ->groupByRaw("date_trunc('day', {$column})")->pluck('total', 'day')->all();
        }
        $daily = [];
        for ($i = 0; $i < $chartDays; $i++) {
            $day = $start->addDays($i);
            $key = $day->format('Y-m-d');
            $daily[] = [
                'date' => $key,
                'label' => $day->format('j M'),
                'created' => (int) ($dailySeries['created'][$key] ?? 0),
                'sent' => (int) ($dailySeries['sent'][$key] ?? 0),
                'opened' => (int) ($dailySeries['opened'][$key] ?? 0),
                'clicked' => (int) ($dailySeries['clicked'][$key] ?? 0),
            ];
        }

        $cohort = DB::table('sendportal_messages')->where('workspace_id', $workspace)
            ->where('source_type', Campaign::class)->whereIn('source_id', clone $matchingIds)
            ->whereBetween('sent_at', [$start, $now])
            ->selectRaw('count(*) AS sent, count(delivered_at) AS delivered, count(opened_at) AS opened, count(clicked_at) AS clicked')
            ->selectRaw('count(*) FILTER (WHERE clicked_at IS NOT NULL) AS engaged_clicked')
            ->selectRaw('count(*) FILTER (WHERE clicked_at IS NULL AND opened_at IS NOT NULL) AS opened_only')
            ->selectRaw('count(*) FILTER (WHERE clicked_at IS NULL AND opened_at IS NULL AND delivered_at IS NOT NULL) AS delivered_only')
            ->selectRaw('count(*) FILTER (WHERE clicked_at IS NULL AND opened_at IS NULL AND delivered_at IS NULL) AS sent_only')
            ->first();
        $sent = (int) $cohort->sent;

        return [
            'campaigns' => $campaigns,
            'campaignRows' => $campaignRows,
            'campaignWorkbench' => [
                'days' => $days,
                'chartDays' => $chartDays,
                'daily' => $daily,
                'summary' => [
                    'campaigns' => $campaigns->total(),
                    'sent' => (int) array_sum($dailySeries['sent']),
                    'delivered' => (int) array_sum($dailySeries['delivered']),
                    'opened' => (int) array_sum($dailySeries['opened']),
                    'clicked' => (int) array_sum($dailySeries['clicked']),
                    'delivery_rate' => $this->rate((int) $cohort->delivered, $sent),
                    'open_rate' => $this->rate((int) $cohort->opened, $sent),
                    'click_rate' => $this->rate((int) $cohort->clicked, $sent),
                ],
                'engagement' => [
                    'clicked' => (int) $cohort->engaged_clicked,
                    'opened_only' => (int) $cohort->opened_only,
                    'delivered_only' => (int) $cohort->delivered_only,
                    'sent_only' => (int) $cohort->sent_only,
                ],
            ],
        ];
    }

    private function rate(int $numerator, int $denominator): ?float
    {
        return $denominator > 0 ? round($numerator * 100 / $denominator, 1) : null;
    }
}
