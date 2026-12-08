<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Services\WorkspaceActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Http\Controllers\DashboardController;

class WorkspaceActivityController extends Controller
{
    public function overview(Request $request, Workspace $workspace, DashboardController $dashboard)
    {
        $user = $request->user();
        abort_unless($user->currentWorkspaceId() === (int) $workspace->id
            && $user->workspaces()->whereKey($workspace->id)->exists(), 403);

        return DB::transaction(function () use ($workspace, $dashboard) {
            // The version, chart series and lists must describe the same committed data.
            DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
            $revision = DB::table('workspace_activity')->where('workspace_id', $workspace->id)->value('revision') ?? 0;
            $data = $dashboard->index()->getData();

            return response()->view('workbench.overview-content', $data + ['revision' => $revision])
                ->header('Cache-Control', 'private, no-store');
        });
    }

    public function show(Request $request, WorkspaceActivity $activity)
    {
        $workspace = $request->user()->currentWorkspace();
        abort_unless($workspace && $request->user()->workspaces()->whereKey($workspace->id)->exists(), 403);

        return view('activity.show', [
            'workspace' => $workspace, 'counts' => $activity->snapshot($workspace->id),
            'labels' => WorkspaceActivity::LABELS,
        ]);
    }

    public function snapshot(Request $request, Workspace $workspace, WorkspaceActivity $activity)
    {
        abort_unless($request->user()->workspaces()->whereKey($workspace->id)->exists(), 403);

        return response()->json($activity->snapshot($workspace->id))->header('Cache-Control', 'private, no-store');
    }
}
