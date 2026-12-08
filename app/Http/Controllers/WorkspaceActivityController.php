<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Services\WorkspaceActivity;
use App\Services\WorkspaceAnalytics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkspaceActivityController extends Controller
{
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
            return view('activity.trend', $analytics->data($workspace->id, $days));
        }
        if ($request->routeIs('activity.forms', 'activity.campaigns')) {
            return view('activity.detail', $analytics->data($workspace->id, $days) + ['isForms' => $request->routeIs('activity.forms')]);
        }
        $counts = $activity->snapshot($workspace->id);
        return view('activity.show', $analytics->data($workspace->id, $days) + [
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
            $data = $analytics->data($workspace->id, $request->integer('days', 30));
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
