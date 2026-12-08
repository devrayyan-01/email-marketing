<?php

declare(strict_types=1);

namespace App\Services\Editor;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\Message;

final class CampaignApprovalGate
{
    public function canDispatch(Message $message): bool
    {
        if (! $message->isCampaign()) {
            return true;
        }

        $campaign = Campaign::query()
            ->where('id', $message->source_id)
            ->where('workspace_id', $message->workspace_id)
            ->first();

        return $campaign !== null && $this->isApproved($campaign);
    }

    public function assertCanQueue(Campaign $campaign): void
    {
        if (! $this->isApproved($campaign)) {
            throw ValidationException::withMessages([
                'campaign' => 'This campaign needs approval of its current content before sending.',
            ]);
        }
    }

    public function isApproved(Campaign $campaign): bool
    {
        $required = DB::table('workspaces')
            ->where('id', $campaign->workspace_id)
            ->value('campaign_review_required');

        if (! $required) {
            return true;
        }

        $latestReview = DB::table('campaign_review_requests')
            ->where('workspace_id', $campaign->workspace_id)
            ->where('campaign_id', $campaign->id)
            ->orderByDesc('id')->first();

        if (! $latestReview || $latestReview->status !== 'approved') {
            return false;
        }

        $approval = DB::table('campaign_design_versions')
            ->where('id', $latestReview->design_version_id)
            ->where('workspace_id', $campaign->workspace_id)
            ->where('campaign_id', $campaign->id)
            ->first();

        if (! $approval) {
            return false;
        }

        $latestVersionId = DB::table('campaign_design_versions')
            ->where('workspace_id', $campaign->workspace_id)
            ->where('campaign_id', $campaign->id)
            ->orderByDesc('version')
            ->value('id');

        return (int) $latestVersionId === (int) $latestReview->design_version_id
            && hash_equals($approval->content_sha256, hash('sha256', (string) $campaign->content))
            && hash_equals($approval->content_sha256, hash('sha256', $approval->rendered_html))
            && $campaign->template_id === null;
    }
}
