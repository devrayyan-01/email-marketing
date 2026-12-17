<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\LeadQualification;
use Sendportal\Base\Models\Subscriber;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        parent::boot();

        $this->app->bind(\Sendportal\Base\Repositories\Subscribers\PostgresSubscriberTenantRepository::class, \App\Services\LeadRepository::class);
        $this->app->bind(\Sendportal\Base\Pipelines\Campaigns\CreateMessages::class, \App\Mail\CreateNewsletterMessages::class);
        $this->app->scoped(LeadQualification::class);
        Subscriber::creating(static function (Subscriber $lead): void {
            app(LeadQualification::class)->creating($lead);
        });
    }
}
