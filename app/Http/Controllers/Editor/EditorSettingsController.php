<?php

declare(strict_types=1);

namespace App\Http\Controllers\Editor;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;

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

    public function reviewers(Request $request): RedirectResponse
    {
        abort_unless($request->user()->ownsCurrentWorkspace(), 403);
        $data = $request->validate([
            'campaign_id' => ['required', 'integer'],
            'reviewers' => ['array'], 'reviewers.*' => ['integer', 'distinct', 'min:1'],
            'selection_present' => ['required', 'accepted'],
        ]);
        $workspace = $request->user()->currentWorkspaceId();
        $ids = $data['reviewers'] ?? [];
        DB::transaction(function () use ($data, $workspace, $ids): void {
            $draft = Campaign::where('workspace_id', $workspace)->where('status_id', CampaignStatus::STATUS_DRAFT)
                ->lockForUpdate()->findOrFail($data['campaign_id']);
            $members = DB::table('workspace_users')->where('workspace_id', $workspace)
                ->where('role', 'member')->whereIn('user_id', $ids)->lockForUpdate()->pluck('user_id');
            if ($members->count() !== count($ids)) {
                throw ValidationException::withMessages(['reviewers' => 'Choose current workspace members.']);
            }
            $scope = ['workspace_id' => $workspace, 'campaign_id' => $draft->id];
            DB::table('campaign_reviewers')->where($scope)->delete();
            DB::table('campaign_reviewers')->insert($members->map(fn ($id) => $scope + ['user_id' => $id])->all());
        });

        return back()->with('success', 'Campaign reviewers updated.')->with('review_campaign', $data['campaign_id']);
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
