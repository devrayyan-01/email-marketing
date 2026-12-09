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

    public function __invoke(Request $request, string $metric): View
    {
        $workspace = $request->user()->currentWorkspaceId();
        abort_unless($workspace && $request->user()->workspaces()->whereKey($workspace)->exists(), 403);
        $filters = $request->validate([
            'days' => 'sometimes|in:7,30,90', 'month' => 'sometimes|date_format:Y-m',
            'day' => 'sometimes|date_format:Y-m-d|before_or_equal:today',
            'months' => 'sometimes|in:3,6,12', 'all' => 'sometimes|in:1',
            'basis' => 'sometimes|in:sent', 'recipient' => 'sometimes|string|max:255',
            'q' => 'nullable|string|max:255', 'performance' => 'sometimes|in:1',
        ]);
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
        } elseif (!isset($filters['all'])) {
            $start = $now->startOfDay()->subDays((int) ($filters['days'] ?? 30) - 1);
        }

        $messages = isset(self::MESSAGE_EVENTS[$metric]);
        $showPerformance = $metric === 'sent' && (isset($filters['recipient']) || isset($filters['performance']));
        abort_unless($messages || in_array($metric, ['subscribed', 'unsubscribed'], true), 404);
        if ($messages) {
            $title = self::MESSAGE_EVENTS[$metric];
            $event = $metric === 'optouts' ? 'unsubscribed_at' : $metric.'_at';
            $query = DB::table('sendportal_messages')->select('id', 'recipient_email as email', 'subject');
            if ($showPerformance) {
                $title = 'Email performance';
                $query->addSelect('delivered_at', 'opened_at', 'clicked_at', 'unsubscribed_at', 'complained_at');
            }
            if (isset($filters['recipient'])) {
                $query->whereRaw('lower(recipient_email) = lower(?)', [$filters['recipient']]);
            } elseif (($filters['q'] ?? '') !== '') {
                $query->whereRaw("recipient_email ILIKE ? ESCAPE '\\'", ['%'.addcslashes($filters['q'], '\\%_').'%']);
            }
        } else {
            $title = $metric === 'subscribed' ? 'New subscribers' : 'Unsubscribed contacts';
            $event = $metric === 'subscribed' ? 'created_at' : 'unsubscribed_at';
            $query = DB::table('sendportal_subscribers')->select('id', 'email');
        }
        $dateField = $messages && isset($filters['basis']) ? 'sent_at' : $event;
        $query->where('workspace_id', $workspace)->whereNotNull($event);
        if ($start) $query->whereBetween($dateField, [$start, $end->format('Y-m-d H:i:s.u')]);
        $records = $query->addSelect($event.' as occurred_at')->orderByDesc($event)->orderByDesc('id')
            ->paginate(25)->withQueryString();

        return view('activity.records', compact('records', 'title', 'messages', 'start', 'end', 'dateField', 'filters', 'showPerformance'));
    }
}
