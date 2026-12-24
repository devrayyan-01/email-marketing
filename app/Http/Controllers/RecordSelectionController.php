<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Campaign;

final class RecordSelectionController extends Controller
{
    public const SOURCES = [
        'journeys' => ['automations', 'name', 'flow'],
        'outreach' => ['outreach_sequences', 'name', 'sequence'],
        'campaigns' => ['sendportal_campaigns', 'name', 'campaign'],
        'templates' => ['sendportal_templates', 'name', 'template'],
        'subscribers' => ['sendportal_subscribers', 'email', 'subscriber'],
        'messages' => ['sendportal_messages', 'subject', 'message'],
        'replies' => ['outreach_events', 'reply_subject', 'reply'],
    ];

    public const COLLECTIONS = [
        'subscribers' => 'sendportal.subscribers.index',
        'templates' => 'sendportal.templates.index',
        'messages' => 'sendportal.messages.index',
        'replies' => 'replies.index',
    ];

    // These are also the stable destinations in the secondary navigation.
    public const PAGES = [
        'journeys' => ['results' => ['Step results', 'automations.results']],
        'outreach' => ['details' => ['Follow-up sequence', 'outreach.sequences.show']],
        'campaigns' => [
            'status' => ['Campaign status', 'sendportal.campaigns.status'],
            'report' => ['Campaign report', 'sendportal.campaigns.reports.index'],
            'sent-emails' => ['Sent emails', 'sendportal.campaigns.reports.sent'],
            'recipients' => ['Recipients', 'sendportal.campaigns.reports.recipients'],
            'opens' => ['Opens', 'sendportal.campaigns.reports.opens'],
            'clicks' => ['Clicks', 'sendportal.campaigns.reports.clicks'],
            'bounces' => ['Bounces', 'sendportal.campaigns.reports.bounces'],
            'unsubscribes' => ['Unsubscribes', 'sendportal.campaigns.reports.unsubscribes'],
            'replies' => ['Replies', 'sendportal.campaigns.reports.replies'],
            'conversions' => ['Conversions', 'sendportal.campaigns.reports.conversions'],
            'failed' => ['Failed emails', 'sendportal.campaigns.reports.failed'],
            'timeline' => ['Delivery timeline', 'sendportal.campaigns.reports.timeline'],
            'activity' => ['Activity history', 'sendportal.campaigns.reports.activity'],
        ],
        'templates' => ['details' => ['Template details', 'sendportal.templates.show']],
        'subscribers' => ['details' => ['Lead details', 'sendportal.subscribers.show']],
        'messages' => ['details' => ['Message details', 'sendportal.messages.show']],
        'replies' => ['details' => ['Reply details', 'replies.show']],
    ];

    public function __invoke(Request $request, string $page)
    {
        $section = $request->route()->defaults['section'];
        abort_unless(isset(self::PAGES[$section][$page]), 404);
        $workspace = $request->user()->currentWorkspaceId();
        abort_unless($request->user()->workspaces()->whereKey($workspace)->exists(), 403);
        if (!$request->wantsJson() && isset(self::COLLECTIONS[$section])) {
            return redirect()->route(self::COLLECTIONS[$section]);
        }
        [$label, $destination] = self::PAGES[$section][$page];
        [$table, $column, $noun] = self::SOURCES[$section];
        $query = DB::table($table)->where('workspace_id', $workspace);
        if ($section === 'campaigns' && $page !== 'status') $query->where('status_id', '<>', 1);
        if ($section === 'journeys') {
            abort_unless(AutomationController::allowed($request->user()), 403);
            $query->where('is_template', false);
        }
        if ($section === 'replies') $query->where('event_type', 'reply');
        $search = $request->validate(['q' => 'nullable|string|max:255'])['q'] ?? '';
        if ($search !== '') $query->where($column, 'ilike', '%'.addcslashes($search, '\\%_').'%');
        if ($section === 'campaigns' && $page !== 'status') {
            // A report with actual sends is the useful default when newer
            // campaigns have completed without producing any messages.
            $sentMessages = DB::table('sendportal_messages as report_messages')
                ->selectRaw('1')
                ->whereColumn('report_messages.workspace_id', $table.'.workspace_id')
                ->whereColumn('report_messages.source_id', $table.'.id')
                ->where('report_messages.source_type', Campaign::class)
                ->whereNotNull('report_messages.sent_at');
            $query->orderByRaw('exists ('.$sentMessages->toSql().') desc', $sentMessages->getBindings());
        }
        $context = match (true) {
            $section === 'outreach' => $request->only('view'),
            $section === 'campaigns' && $page === 'report' => $request->only('metric', 'interval'),
            default => [],
        };
        $query->orderByDesc('id');
        if ($request->wantsJson()) {
            $records = $query->simplePaginate(25, ['id', $column.' as label']);
            return response()->json([
                'items' => $records->map(static fn ($row) => [
                    'label' => $row->label ?: ucfirst($noun).' #'.$row->id,
                    'url' => route($destination, [$row->id] + $context),
                ])->values(),
                'more' => $records->hasMorePages(),
            ])->header('Cache-Control', 'private, no-store');
        }
        $id = $query->value('id');
        return $id ? redirect()->route($destination, [$id] + $context) : view('workbench.record-empty', compact('label', 'noun'));
    }
}
