<?php

declare(strict_types=1);

namespace App\Services\Audience;

use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;
use Sendportal\Base\Services\Campaigns\CampaignDispatchService;

final class AudienceCampaignDispatchService extends CampaignDispatchService
{
    public function __construct(private readonly SegmentMembership $membership)
    {
    }

    public function handle(Campaign $campaign)
    {
        $fresh = Campaign::where('workspace_id', $campaign->workspace_id)->find($campaign->id);
        if ($fresh && $fresh->status_id === CampaignStatus::STATUS_QUEUED) {
            $ids = DB::table('audience_segments as segment')
                ->join('sendportal_campaign_tag as selection', 'selection.tag_id', '=', 'segment.target_tag_id')
                ->where('segment.workspace_id', $fresh->workspace_id)
                ->where('selection.campaign_id', $fresh->id)
                ->pluck('segment.id');
            foreach ($ids as $id) {
                $this->membership->refresh((int) $id, (int) $fresh->workspace_id);
            }
        }
        return parent::handle($campaign);
    }
}
