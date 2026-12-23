<?php

declare(strict_types=1);

namespace App\Http\Controllers\Editor;

use App\Http\Controllers\Controller;
use App\Services\Editor\RenderCampaignHtml;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;

final class CampaignEditorController extends Controller
{
    public function index(Request $request)
    {
        $workspaceId = $request->user()->currentWorkspaceId();
        $campaigns = Campaign::query()->where('workspace_id', $workspaceId)
            ->where('status_id', CampaignStatus::STATUS_DRAFT)
            ->orderByDesc('id')->paginate(\App\Support\TablePageSize::forRequest(25));
        $reviews = DB::table('campaign_review_requests')
            ->where('workspace_id', $workspaceId)
            ->whereIn('status', ['requested', 'approved', 'rejected'])
            ->orderByDesc('id')->get()->unique('campaign_id')->keyBy('campaign_id');
        $versions = DB::table('campaign_design_versions')
            ->where('workspace_id', $workspaceId)
            ->whereIn('campaign_id', $campaigns->pluck('id'))
            ->orderByDesc('version')->get()->unique('campaign_id')->keyBy('campaign_id');
        $workspace = $request->user()->currentWorkspace();
        return view('editor.index', compact('campaigns','reviews','versions','workspace'));
    }

    public function permissions(Request $request)
    {
        return view('users.reviews', ['workspace' => $request->user()->currentWorkspace()]);
    }

    public function reviewers(Request $request)
    {
        $workspaceId = $request->user()->currentWorkspaceId();
        $workspace = $request->user()->currentWorkspace();
        $team = $request->user()->ownsCurrentWorkspace() ? $workspace->users : collect();
        $reviewDrafts = $team->isEmpty() ? collect() : Campaign::where('workspace_id', $workspaceId)
            ->where('status_id', CampaignStatus::STATUS_DRAFT)->orderByDesc('id')->get(['id', 'name']);
        $assignments = $team->isEmpty() ? collect() : DB::table('campaign_reviewers')
            ->where('workspace_id', $workspaceId)->whereIn('campaign_id', $reviewDrafts->pluck('id'))
            ->get()->groupBy('campaign_id')->map(fn ($rows) => $rows->pluck('user_id'));

        return view('users.reviewers', compact('workspace', 'team', 'assignments', 'reviewDrafts'));
    }

    public function edit(Request $request, int $id)
    {
        $workspaceId = $request->user()->currentWorkspaceId();
        $campaign = Campaign::query()->where('workspace_id', $workspaceId)->findOrFail($id);
        $version = DB::table('campaign_design_versions')->where('workspace_id', $workspaceId)
            ->where('campaign_id', $id)->orderByDesc('version')->first();
        $review = DB::table('campaign_review_requests')->where('workspace_id', $workspaceId)
            ->where('campaign_id', $id)->orderByDesc('id')->first();
        $reviewRequired = (bool) DB::table('workspaces')->where('id', $workspaceId)->value('campaign_review_required');
        $role = DB::table('workspace_users')->where('workspace_id', $workspaceId)
            ->where('user_id', $request->user()->id)->value('role');
        $canReview = \App\Http\Controllers\AutomationController::allowed($request->user()) || in_array($role, ['owner', 'reviewer'], true) || ($role === 'member' &&
            DB::table('campaign_reviewers')->where('workspace_id', $workspaceId)
                ->where('campaign_id', $id)->where('user_id', $request->user()->id)->exists());
        $reviewCurrent = $review && $version
            && (int) $review->design_version_id === (int) $version->id
            && hash_equals($version->content_sha256, hash('sha256', (string) $campaign->content))
            && $campaign->template_id === null;

        return view('editor.edit', compact('campaign', 'version', 'review', 'reviewCurrent', 'reviewRequired', 'role', 'canReview'));
    }

    public function save(Request $request, RenderCampaignHtml $renderer, int $id): RedirectResponse
    {
        $data = $request->validate([
            'design_json' => ['required', 'json', 'max:2097152'],
            'html' => ['required', 'string', 'max:1048576'],
            'version' => ['required', 'integer', 'min:0'],
        ]);
        $workspaceId = $request->user()->currentWorkspaceId();
        $rendered = $renderer->render($data['html'], $workspaceId);

        DB::transaction(function () use ($id, $workspaceId, $request, $data, $rendered): void {
            $campaign = Campaign::query()->where('workspace_id', $workspaceId)->lockForUpdate()->findOrFail($id);
            if ($campaign->status_id !== CampaignStatus::STATUS_DRAFT) {
                throw ValidationException::withMessages(['campaign' => 'Only draft campaigns can be edited.']);
            }
            $latestVersion = (int) DB::table('campaign_design_versions')
                ->where('workspace_id', $workspaceId)->where('campaign_id', $id)->max('version');
            if ($latestVersion !== (int) $data['version']) {
                throw ValidationException::withMessages(['version' => 'This campaign changed in another tab. Reload before saving.']);
            }
            DB::table('campaign_design_versions')->insert([
                'workspace_id' => $workspaceId,
                'campaign_id' => $id,
                'version' => $latestVersion + 1,
                'design_json' => $data['design_json'],
                'rendered_html' => $rendered,
                'content_sha256' => hash('sha256', $rendered),
                'created_by' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            // The preview and dispatcher read Campaign::content, so keep it identical to the saved version.
            $campaign->content = $rendered;
            $campaign->template_id = null;
            $campaign->save();
        });

        return redirect()->route('editor.campaigns.edit', $id)->with('success', 'Design saved.');
    }
}
