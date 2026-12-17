<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Services\WorkspaceActivity;
use App\Services\WorkspaceAnalytics;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class WorkspaceActivityController extends Controller
{
    public function recipients(Request $request, Workspace $workspace)
    {
        $user = $request->user();
        abort_unless($user->currentWorkspaceId() === (int) $workspace->id && $user->workspaces()->whereKey($workspace->id)->exists(), 403);
        $filters = $request->validate(['q' => 'nullable|string|max:255', 'after' => 'nullable|string|max:255']);
        $query = DB::table('sendportal_messages')->where('workspace_id', $workspace->id)
            ->whereNotNull('sent_at')->where('recipient_email', '<>', '')
            ->selectRaw('lower(recipient_email) AS email')->distinct()->orderBy('email');
        if (($filters['q'] ?? '') !== '') {
            $query->where('recipient_email', 'ilike', '%'.addcslashes($filters['q'], '\\%_').'%');
        }
        if (isset($filters['after'])) $query->whereRaw('lower(recipient_email) > ?', [$filters['after']]);
        $rows = $query->limit(26)->get()->pluck('email');
        $addresses = $rows->take(25)->values();
        return response()->json(['addresses' => $addresses, 'next' => $rows->count() > 25 ? $addresses->last() : null])
            ->header('Cache-Control', 'private, no-store');
    }

    public function overview(Request $request, Workspace $workspace, PerformanceDashboardController $dashboard)
    {
        $user = $request->user();
        abort_unless($user->currentWorkspaceId() === (int) $workspace->id
            && $user->workspaces()->whereKey($workspace->id)->exists(), 403);

        return DB::transaction(function () use ($request, $workspace, $dashboard) {
            // The version, chart series and lists must describe the same committed data.
            DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
            $revision = DB::table('workspace_activity')->where('workspace_id', $workspace->id)->value('revision') ?? 0;
            if ($request->boolean('dashboard')) {
                $initial = $request->user()->getAuthIdentifier().':'.$revision;
                if ($request->header('X-Initial-Panel') === $initial) {
                    return response()->noContent()->header('Cache-Control', 'private, no-store');
                }
                return response()->view('workbench.dashboard-content', $dashboard->dashboardData($request) + ['revision' => $revision])
                    ->header('Cache-Control', 'private, no-store');
            }
            $data = $dashboard->index()->getData();

            return response()->view('workbench.overview-content', $data + ['revision' => $revision])
                ->header('Cache-Control', 'private, no-store');
        });
    }

    public function show(Request $request, WorkspaceActivity $activity, WorkspaceAnalytics $analytics)
    {
        $workspace = $request->user()->currentWorkspace();
        abort_unless($workspace && $request->user()->workspaces()->whereKey($workspace->id)->exists(), 403);

        $days = $request->integer('days', 30);
        if ($request->routeIs('activity.trend')) {
            $data = $analytics->data($workspace->id, $days);
            $rows = collect($data['daily'])->reverse()->values();
            $size = \App\Support\TablePageSize::forRequest();
            $page = max(1, $request->integer('page', 1));
            $pages = new LengthAwarePaginator($rows->forPage($page, $size), $rows->count(), $size, $page, ['path' => $request->url()]);
            return view('activity.trend', $data + ['pages' => $pages->withQueryString()]);
        }
        if ($request->routeIs('activity.forms', 'activity.campaigns')) {
            return view('activity.detail', $analytics->data($workspace->id, $days) + ['isForms' => $request->routeIs('activity.forms')]);
        }
        $counts = $activity->snapshot($workspace->id);
        return view('activity.show', $analytics->data($workspace->id, $days, $request->validate(['recipient' => 'nullable|string|max:255'])['recipient'] ?? '') + [
            'workspace' => $workspace, 'counts' => $counts, 'revision' => $counts['revision'],
            'labels' => WorkspaceActivity::LABELS,
        ]);
    }

    public function analyticsContent(Request $request, Workspace $workspace, WorkspaceAnalytics $analytics)
    {
        abort_unless($request->user()->currentWorkspaceId() === (int) $workspace->id, 403);
        return DB::transaction(function () use ($request, $workspace, $analytics) {
            DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
            $revision = DB::table('workspace_activity')->where('workspace_id', $workspace->id)->value('revision') ?? 0;
            $data = $analytics->data($workspace->id, $request->integer('days', 30), $request->validate(['recipient' => 'nullable|string|max:255'])['recipient'] ?? '');
            return response()->view('activity.analytics-content', $data + compact('workspace', 'revision'))
                ->header('Cache-Control', 'private, no-store');
        });
    }

    public function snapshot(Request $request, Workspace $workspace, WorkspaceActivity $activity)
    {
        abort_unless($request->user()->currentWorkspaceId() === (int) $workspace->id
            && $request->user()->workspaces()->whereKey($workspace->id)->exists(), 403);

        return response()->json($activity->snapshot($workspace->id))->header('Cache-Control', 'private, no-store');
    }
}
