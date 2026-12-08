<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Middleware\ReviewerReadOnly;
use App\Services\Editor\CampaignApprovalGate;
use Illuminate\Support\ServiceProvider;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;

final class EditorServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app['router']->pushMiddlewareToGroup('web', ReviewerReadOnly::class);

        Campaign::saving(static function (Campaign $campaign): void {
            if ($campaign->isDirty('status_id')
                && (int) $campaign->status_id === CampaignStatus::STATUS_QUEUED) {
                app(CampaignApprovalGate::class)->assertCanQueue($campaign);
            }
        });
    }
}
