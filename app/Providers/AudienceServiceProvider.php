<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Audience\AudienceCampaignDispatchService;
use Illuminate\Support\ServiceProvider;
use Sendportal\Base\Services\Campaigns\CampaignDispatchService;

final class AudienceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(\Sendportal\Base\Http\Requests\CampaignDispatchRequest::class, \App\Http\TargetedDispatchRequest::class);
        $this->app->bind(\Sendportal\Base\Http\Controllers\Campaigns\CampaignDispatchController::class, \App\Http\Controllers\TargetedDispatchController::class);
        $this->app->bind(CampaignDispatchService::class, AudienceCampaignDispatchService::class);
    }
}
