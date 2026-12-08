<?php

declare(strict_types=1);

namespace App\Http\Controllers\Editor;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class EditorSettingsController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->ownsCurrentWorkspace(), 403);
        $data = $request->validate(['campaign_review_required' => ['required', 'boolean']]);
        DB::table('workspaces')->where('id', $request->user()->currentWorkspaceId())->update([
            'campaign_review_required' => (bool) $data['campaign_review_required'],
            'updated_at' => now(),
        ]);
        return back()->with('success', 'Review setting updated.');
    }

    public function role(Request $request, int $userId): RedirectResponse
    {
        abort_unless($request->user()->ownsCurrentWorkspace(), 403);
        $data = $request->validate(['role' => ['required', 'in:member,reviewer']]);
        $workspaceId = $request->user()->currentWorkspaceId();
        abort_if($userId === $request->user()->id, 422);
        $updated = DB::table('workspace_users')
            ->where('workspace_id', $workspaceId)->where('user_id', $userId)
            ->where('role', '!=', 'owner')->update(['role' => $data['role'], 'updated_at' => now()]);
        abort_unless($updated, 404);
        return back()->with('success', 'Team role updated.');
    }
}
