<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Sendportal\Base\Http\Resources\Subscriber;

final class LeadApiResource extends Subscriber
{
    public function toArray($request): array
    {
        return parent::toArray($request) + [
            'subscription_state' => $this->unsubscribed_at ? 'unsubscribed' :
                ($this->outreach_only ? 'prospect' : 'subscribed'),
        ];
    }
}
