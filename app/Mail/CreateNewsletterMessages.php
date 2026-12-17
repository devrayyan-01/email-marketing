<?php

declare(strict_types=1);

namespace App\Mail;

use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\Tag;
use Sendportal\Base\Pipelines\Campaigns\CreateMessages;

final class CreateNewsletterMessages extends CreateMessages
{
    protected function handleTag(Campaign $campaign, Tag $tag): void
    {
        if ($tag->purpose !== 'cold' && (int) $tag->workspace_id === (int) $campaign->workspace_id) {
            parent::handleTag($campaign, $tag);
        }
    }

    // Both whole-workspace and list campaigns pass through this chunk before queuing.
    protected function dispatchToSubscriber(Campaign $campaign, $subscribers)
    {
        parent::dispatchToSubscriber($campaign, $subscribers->reject(
            fn ($lead) => $lead->outreach_only || (int) $lead->workspace_id !== (int) $campaign->workspace_id
        ));
    }
}
