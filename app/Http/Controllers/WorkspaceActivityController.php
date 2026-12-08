<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Services\WorkspaceActivity;
use Illuminate\Http\Request;

class WorkspaceActivityController extends Controller
{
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
