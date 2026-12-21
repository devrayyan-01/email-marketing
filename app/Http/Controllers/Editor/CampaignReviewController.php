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

final class CampaignReviewController extends Controller
{
    public function request(Request $request, int $id): RedirectResponse
    {
        $workspaceId = $request->user()->currentWorkspaceId();
        DB::transaction(function () use ($workspaceId, $id, $request): void {
            $campaign = Campaign::query()->where('workspace_id', $workspaceId)->lockForUpdate()->findOrFail($id);
            if ($campaign->status_id !== CampaignStatus::STATUS_DRAFT) {
                throw ValidationException::withMessages(['campaign' => 'Only a draft can be submitted for review.']);
            }
            $version = DB::table('campaign_design_versions')->where('workspace_id', $workspaceId)
                ->where('campaign_id', $id)->orderByDesc('version')->first();
            if (! $version || ! hash_equals($version->content_sha256, hash('sha256', (string) $campaign->content))) {
                throw ValidationException::withMessages(['campaign' => 'Save the current design before requesting review.']);
            }
            DB::table('campaign_review_requests')->insert([
                'workspace_id' => $workspaceId,
                'campaign_id' => $id,
                'design_version_id' => $version->id,
                'status' => 'requested',
                'requested_by' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
        return back()->with('success', 'Review requested.');
    }

    public function approve(Request $request, int $id): RedirectResponse
    {
        return $this->decide($request, $id, 'approved');
    }

    public function reject(Request $request, int $id): RedirectResponse
    {
        return $this->decide($request, $id, 'rejected');
    }

    private function decide(Request $request, int $id, string $decision): RedirectResponse
    {
        $workspaceId = $request->user()->currentWorkspaceId();
        abort_unless(in_array($decision, ['approved', 'rejected'], true), 404);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);

        DB::transaction(function () use ($workspaceId, $id, $request, $decision, $data): void {
            $campaign = Campaign::query()->where('workspace_id', $workspaceId)->lockForUpdate()->findOrFail($id);
            $actor = $request->user()->id;
            $role = DB::table('workspace_users')->where('workspace_id', $workspaceId)
                ->where('user_id', $actor)->value('role');
            $assigned = $role === 'member' && DB::table('campaign_reviewers')->where('workspace_id', $workspaceId)
                ->where('campaign_id', $id)->where('user_id', $actor)->exists();
            $manager = \App\Http\Controllers\AutomationController::allowed($request->user());
            abort_unless($manager || ($decision === 'rejected' && ($role === 'reviewer' || $assigned)), 403);
            $review = DB::table('campaign_review_requests')->where('workspace_id', $workspaceId)
                ->where('campaign_id', $id)->orderByDesc('id')->first();
            $version = DB::table('campaign_design_versions')->where('workspace_id', $workspaceId)
                ->where('campaign_id', $id)->orderByDesc('version')->first();
            if (! $review || $review->status !== 'requested' || ! $version
                || (int) $review->design_version_id !== (int) $version->id
                || ! hash_equals($version->content_sha256, hash('sha256', (string) $campaign->content))) {
                throw ValidationException::withMessages(['campaign' => 'The review is stale. Request review of the current design.']);
            }
            if ((int) $review->requested_by === (int) $actor || (int) $version->created_by === (int) $actor) {
                throw ValidationException::withMessages(['campaign' => 'A different teammate must review this campaign.']);
            }
            DB::table('campaign_review_requests')->where('id', $review->id)->update([
                'status' => $decision,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'note' => $data['note'] ?? null,
                'updated_at' => now(),
            ]);
        });
        return back()->with('success', ucfirst($decision).'.');
    }
}
