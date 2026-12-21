<?php

declare(strict_types=1);

namespace App\Mail;

use App\Services\Audience\NewsletterAudience;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Pipelines\Campaigns\CreateMessages;

final class CreateNewsletterMessages extends CreateMessages
{
    public function handle(Campaign $campaign, $next)
    {
        NewsletterAudience::forCampaign($campaign)->chunkById(1000, function ($recipients) use ($campaign): void {
            foreach ($recipients as $recipient) {
                $this->dispatch($campaign, $recipient);
            }
        });

        return $next($campaign);
    }
}
