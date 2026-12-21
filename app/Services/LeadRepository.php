<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Sendportal\Base\Repositories\Subscribers\PostgresSubscriberTenantRepository;

final class LeadRepository extends PostgresSubscriberTenantRepository
{
    protected function applyStatusFilter(Builder $instance, array $filters): void
    {
        \App\Services\Audience\AudienceTags::filter($instance, \Sendportal\Base\Facades\Sendportal::currentWorkspaceId(), $filters);
        $status = $filters['status'] ?? null;
        if (in_array($status, ['prospect', 'subscribed'], true)) {
            $instance->whereNull('unsubscribed_at')->where('outreach_only', $status === 'prospect');
            return;
        }

        parent::applyStatusFilter($instance, $filters);
    }
}
