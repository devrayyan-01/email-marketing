<?php

declare(strict_types=1);

namespace App\Http\Controllers\Editor;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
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
        abort_unless($request->integer('workspace_id') === $request->user()->currentWorkspaceId(), 409);
        $data = $request->validate(['campaign_review_required' => ['required', 'boolean']]);
        DB::table('workspaces')->where('id', $request->user()->currentWorkspaceId())->update([
            'campaign_review_required' => (bool) $data['campaign_review_required'],
            'updated_at' => now(),
        ]);
        return back()->with('success', 'Review setting updated.');
    }

    public function options(Request $request, int $id): JsonResponse
    {
        abort_unless($request->user()->ownsCurrentWorkspace(), 403);
        $workspace = $request->user()->currentWorkspaceId();
        $draft = Campaign::where('workspace_id', $workspace)->where('status_id', CampaignStatus::STATUS_DRAFT)
            ->findOrFail($id, ['id', 'name']);
        $people = DB::table('workspace_users as wu')->join('users as u', 'u.id', '=', 'wu.user_id')
            ->where('wu.workspace_id', $workspace)->where('wu.role', 'member')
            ->orderBy('u.name')->orderBy('u.id')->get(['u.id', 'u.name', 'u.email']);
        $selected = DB::table('campaign_reviewers')->where('workspace_id', $workspace)
            ->where('campaign_id', $id)->pluck('user_id');

        return response()->json(['name' => $draft->name, 'people' => $people, 'selected' => $selected])
            ->header('Cache-Control', 'private, no-store');
    }

    public function reviewers(Request $request): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->ownsCurrentWorkspace(), 403);
        abort_unless($request->integer('workspace_id') === $request->user()->currentWorkspaceId(), 409);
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

        return $request->expectsJson()
            ? response()->json(['saved' => true])
            : back()->with('success', 'Campaign reviewers updated.');
    }
}
