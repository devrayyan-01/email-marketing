<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Services\Content\MergeContentService;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\Message;

final class CampaignReportController extends Controller
{
    private const FILTERS = [
        'all' => 'true',
        'sent' => 'm.sent_at is not null',
        'delivered' => 'm.sent_at is not null and m.delivered_at is not null',
        'opened' => 'm.sent_at is not null and m.opened_at is not null',
        'clicked' => 'm.sent_at is not null and m.clicked_at is not null',
        'signedup' => "exists (select 1 from audience_consents a where a.workspace_id=m.workspace_id and a.source_message_id=m.id and a.subscriber_id=m.subscriber_id and a.status='confirmed')",
        'replied' => "exists (select 1 from outreach_events e where e.workspace_id=m.workspace_id and e.message_id=m.id and e.event_type='reply')",
        'converted' => "exists (select 1 from outreach_events e where e.workspace_id=m.workspace_id and e.message_id=m.id and e.event_type='conversion')",
        'bounced' => 'm.bounced_at is not null',
        'unsubscribed' => 'm.unsubscribed_at is not null',
        'complained' => 'm.complained_at is not null',
        'failed' => 'm.bounced_at is not null or m.complained_at is not null or exists (select 1 from marketing_incidents i where i.workspace_id=m.workspace_id and i.message_id=m.id)',
    ];

    public function index(Request $request, int $id)
    {
        $workspace = $request->user()->currentWorkspaceId();
        $campaign = Campaign::where('workspace_id', $workspace)->findOrFail($id);
        $metric = $request->query('metric', 'all');
        abort_unless(is_string($metric) && isset(self::FILTERS[$metric]), 404);

        $base = DB::table('sendportal_messages as m')
            ->where('m.workspace_id', $workspace)
            ->where('m.source_type', Campaign::class)
            ->where('m.source_id', $id);
        $aggregates = [];
        foreach (self::FILTERS as $key => $condition) {
            $aggregates[] = 'count(*) filter (where '.$condition.') as "'.$key.'"';
        }
        $counts = (array) (clone $base)->selectRaw(implode(', ', $aggregates))->first();

        $messages = clone $base;
        if ($metric !== 'all') $messages->whereRaw('('.self::FILTERS[$metric].')');
        $messages = $messages->select('m.id', 'm.recipient_email', 'm.subject', 'm.from_email',
                'm.sent_at', 'm.delivered_at', 'm.opened_at', 'm.clicked_at', 'm.bounced_at',
                'm.complained_at', 'm.unsubscribed_at')
            ->selectSub(DB::table('audience_consents as a')->whereColumn('a.workspace_id', 'm.workspace_id')
                ->whereColumn('a.source_message_id', 'm.id')->whereColumn('a.subscriber_id', 'm.subscriber_id')
                ->where('a.status', 'confirmed')->selectRaw('min(a.confirmed_at)'), 'signup_at')
            ->selectSub(DB::table('outreach_events as e')->whereColumn('e.workspace_id', 'm.workspace_id')
                ->whereColumn('e.message_id', 'm.id')->where('e.event_type', 'reply')
                ->selectRaw('min(e.occurred_at)'), 'replied_at')
            ->selectSub(DB::table('outreach_events as e')->whereColumn('e.workspace_id', 'm.workspace_id')
                ->whereColumn('e.message_id', 'm.id')->where('e.event_type', 'conversion')
                ->selectRaw('min(e.occurred_at)'), 'converted_at')
            ->leftJoin('marketing_incidents as i', function ($join) {
                $join->on('i.message_id', 'm.id')->on('i.workspace_id', 'm.workspace_id');
            })->addSelect('i.reason as failure_reason', 'i.message_id as incident_id', 'i.retryable')
            ->orderByDesc('m.sent_at')->orderByDesc('m.id')->paginate(100, ['*'], 'page', null, $counts[$metric])->withQueryString();

        $interval = (int) $request->query('interval', 24);
        if (!in_array($interval, [12, 24, 48], true)) $interval = 24;
        $from = now('UTC')->startOfHour()->subHours($interval - 1);
        $hourCounts = (clone $base)->where('m.opened_at', '>=', $from)
            ->selectRaw("date_trunc('hour', m.opened_at) as hour, count(*) as total")
            ->groupByRaw("date_trunc('hour', m.opened_at)")->get()
            ->mapWithKeys(static fn ($row) => [\Illuminate\Support\Carbon::parse($row->hour)->format('Y-m-d H:00:00') => (int) $row->total]);
        $maximum = max(1, (int) $hourCounts->max());
        $openHours = [];
        for ($offset = 0; $offset < $interval; $offset++) {
            $hour = $from->copy()->addHours($offset);
            $count = $hourCounts->get($hour->format('Y-m-d H:00:00'), 0);
            $openHours[] = ['label' => $hour->format('d M, H:i'), 'count' => $count,
                'height' => $count ? max(4, round(100 * $count / $maximum)) : 0];
        }
        $topLinks = DB::table('sendportal_message_urls')->where('source_type', Campaign::class)
            ->where('source_id', $id)->where('click_count', '>', 0)
            ->orderByDesc('click_count')->limit(10)->get(['url', 'click_count']);

        return view('workbench.campaign-report', compact('campaign', 'metric', 'counts', 'messages', 'interval', 'openHours', 'topLinks'));
    }

    public function legacy(Request $request, int $id)
    {
        Campaign::where('workspace_id', $request->user()->currentWorkspaceId())->findOrFail($id);
        $metric = $request->route()->defaults['metric'];
        return redirect()->route('sendportal.campaigns.reports.index', ['id' => $id, 'metric' => $metric] + $request->only('page'));
    }

    public function message(Request $request, int $id, int $message, MergeContentService $merger)
    {
        $workspace = $request->user()->currentWorkspaceId();
        Campaign::where('workspace_id', $workspace)->findOrFail($id);
        $record = Message::where('workspace_id', $workspace)
            ->where('source_type', Campaign::class)->where('source_id', $id)->findOrFail($message);
        $events = [];
        foreach (['Sent' => $record->sent_at, 'Delivered' => $record->delivered_at,
            'Opened' => $record->opened_at, 'Clicked' => $record->clicked_at,
            'Bounced' => $record->bounced_at, 'Complained' => $record->complained_at,
            'Unsubscribed' => $record->unsubscribed_at] as $label => $at) {
            if ($at) $events[] = ['label' => $label, 'at' => (string) $at];
        }
        $signup = DB::table('audience_consents')->where('workspace_id', $workspace)
            ->where('source_message_id', $record->id)->where('subscriber_id', $record->subscriber_id)
            ->where('status', 'confirmed')->min('confirmed_at');
        if ($signup) $events[] = ['label' => 'Confirmed signup', 'at' => $signup];
        foreach (['reply' => 'Replied', 'conversion' => 'Converted'] as $type => $label) {
            $at = DB::table('outreach_events')->where('workspace_id', $workspace)
                ->where('message_id', $record->id)->where('event_type', $type)->min('occurred_at');
            if ($at) $events[] = ['label' => $label, 'at' => $at];
        }
        $reason = DB::table('marketing_incidents')->where('workspace_id', $workspace)
            ->where('message_id', $record->id)->value('reason');
        return response()->json([
            'email' => $record->recipient_email,
            'subject' => $record->subject,
            'from' => $record->from_email,
            'html' => $record->submitted_html ?? $merger->handle($record),
            'historical' => $record->sent_at && $record->submitted_html === null,
            'events' => collect($events)->sortBy('at')->values(),
            'failure_reason' => $reason,
        ])->header('Cache-Control', 'private, no-store');
    }
}
