<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class AnalyticsRecordsController extends Controller
{
    private const MESSAGE_EVENTS = [
        'sent' => 'Sent emails', 'delivered' => 'Delivered emails', 'opened' => 'Opened emails',
        'clicked' => 'Clicked emails', 'bounced' => 'Bounced emails', 'complained' => 'Spam complaints',
        'optouts' => 'Emails with an unsubscribe',
    ];

    public function __invoke(Request $request, ?string $metric = null): View
    {
        $workspace = $request->user()->currentWorkspaceId();
        abort_unless($workspace && $request->user()->workspaces()->whereKey($workspace)->exists(), 403);
        $types = ['all' => 'All records'] + self::MESSAGE_EVENTS + [
            'subscribed' => 'New subscribers', 'unsubscribed' => 'Unsubscribed contacts',
            'performance' => 'Email performance',
        ];
        $type = $metric ?? $request->query('type', 'all');
        abort_unless(is_string($type) && isset($types[$type]), 404);
        $eventType = $type === 'performance' ? 'sent' : $type;
        $filters = $request->validate([
            'days' => 'sometimes|in:7,30,90', 'month' => 'sometimes|date_format:Y-m',
            'day' => 'sometimes|date_format:Y-m-d|before_or_equal:today',
            'months' => 'sometimes|in:3,6,12', 'all' => 'sometimes|in:1',
            'basis' => 'sometimes|in:sent', 'recipient' => 'sometimes|string|max:255',
            'q' => 'nullable|string|max:255', 'performance' => 'sometimes|in:1',
        ]);
        if ($metric !== null && !array_intersect_key($filters, array_flip(['day', 'month', 'months', 'days', 'all']))) {
            $filters['days'] = 30;
        }
        $now = CarbonImmutable::now();
        $end = $now;
        $start = null;
        if (isset($filters['day'])) {
            $start = CarbonImmutable::createFromFormat('!Y-m-d', $filters['day']);
            $end = $start->endOfDay()->min($now);
        } elseif (isset($filters['month'])) {
            $start = CarbonImmutable::createFromFormat('!Y-m', $filters['month']);
            $end = $start->endOfMonth()->min($now);
        } elseif (isset($filters['months'])) {
            $start = $now->startOfMonth()->subMonths((int) $filters['months'] - 1);
        } elseif (!isset($filters['all']) && isset($filters['days'])) {
            $start = $now->startOfDay()->subDays((int) ($filters['days'] ?? 30) - 1);
        }

        $combined = $type === 'all';
        $messages = isset(self::MESSAGE_EVENTS[$eventType]);
        $showPerformance = $type === 'performance' || ($metric === 'sent' && (isset($filters['recipient']) || isset($filters['performance'])));
        if ($showPerformance) $type = 'performance';
        $title = $types[$type];

        if ($combined) {
            $messageRows = DB::table('sendportal_messages')->where('workspace_id', $workspace)
                ->selectRaw("id, recipient_email as email, subject, created_at, 'message' as kind");
            $contactRows = DB::table('sendportal_subscribers')->where('workspace_id', $workspace)
                ->selectRaw("id, email, null as subject, created_at, 'contact' as kind");
            $query = DB::query()->fromSub($messageRows->unionAll($contactRows), 'workspace_records')
                ->select('id', 'email', 'subject', 'kind');
            $event = 'created_at';
        } elseif ($messages) {
            $event = $eventType === 'optouts' ? 'unsubscribed_at' : $eventType.'_at';
            $query = DB::table('sendportal_messages')->select('id', 'recipient_email as email', 'subject');
            if ($showPerformance) {
                $query->addSelect('delivered_at', 'opened_at', 'clicked_at', 'unsubscribed_at', 'complained_at');
            }
        } else {
            $event = $type === 'subscribed' ? 'created_at' : 'unsubscribed_at';
            $query = DB::table('sendportal_subscribers')->select('id', 'email');
            if ($type === 'subscribed') $query->where('outreach_only', false);
        }
        $dateField = $messages && isset($filters['basis']) ? 'sent_at' : $event;
        if (!$combined) $query->where('workspace_id', $workspace)->whereNotNull($event);
        $emailColumn = $messages ? 'recipient_email' : 'email';
        if (isset($filters['recipient'])) {
            $query->whereRaw("lower($emailColumn) = lower(?)", [$filters['recipient']]);
        } elseif (($filters['q'] ?? '') !== '') {
            $query->where($emailColumn, 'ilike', '%'.addcslashes($filters['q'], '\\%_').'%');
        }
        if ($start) $query->whereBetween($dateField, [$start, $end->format('Y-m-d H:i:s.u')]);
        $query->addSelect($event.' as occurred_at')->orderByDesc($event)->orderByDesc('id');
        if ($combined) $query->orderBy('kind');
        $records = $query->paginate(\App\Support\TablePageSize::forRequest())->withQueryString();

        return view('activity.records', compact('records', 'title', 'messages', 'combined', 'types', 'type', 'start', 'end', 'dateField', 'filters', 'showPerformance'));
    }
}
