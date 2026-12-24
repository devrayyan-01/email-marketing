<?php

declare(strict_types=1);

namespace App\Providers;

use App\Livewire\Setup;
use App\Mail\DispatchSubscribedMessage;
use App\Mail\SmtpAdapter;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use RuntimeException;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Factories\MailAdapterFactory;
use Sendportal\Base\Models\EmailServiceType;
use Sendportal\Base\Services\Messages\DispatchMessage;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\Sendportal\Base\Http\Controllers\Api\SubscribersController::class, \App\Http\Controllers\LeadApiController::class);
        $this->app->bind(\Sendportal\Base\Http\Controllers\Subscribers\SubscribersController::class, \App\Http\Controllers\SubscriberCountryController::class);
        $this->app->bind(\Sendportal\Base\Http\Controllers\Subscribers\SubscribersImportController::class, \App\Http\Controllers\CountryImportController::class);
        $this->app->bind(\Sendportal\Base\Http\Controllers\Subscriptions\SubscriptionsController::class, \App\Http\Controllers\SubscriptionController::class);
        $this->app->bind(\Sendportal\Base\Services\Content\MergeContentService::class, \App\Mail\SafeContent::class);
        $this->app->bind(MailAdapterFactory::class, \App\Mail\WorkspaceMailFactory::class);
        $this->app->bind(DispatchMessage::class, DispatchSubscribedMessage::class);
        $this->app->bind(\Sendportal\Base\Http\Controllers\DashboardController::class, \App\Http\Controllers\PerformanceDashboardController::class);
        $this->app->bind(\Sendportal\Base\Http\Controllers\Campaigns\CampaignsController::class, \App\Http\Controllers\CampaignWorkbenchController::class);
        $this->app->bind(\Sendportal\Base\Http\Controllers\MessagesController::class, \App\Http\Controllers\MessageHistoryController::class);
        $this->app->bind(\Sendportal\Base\Http\Controllers\TemplatesController::class, \App\Http\Controllers\WorkspaceTemplateController::class);
    }

    public function boot(): void
    {
        \Illuminate\Support\Facades\Queue::looping(static function () {
            static $last = 0;
            if (time() - $last > 30) {
                $last = time();
                \Illuminate\Support\Facades\Cache::put('marketing.worker', $last, 300);
            }
        });
        config(['reverb.apps.apps.0.allowed_origins' => [parse_url(config('app.url'), PHP_URL_HOST)]]);
        RateLimiter::for('workspace-web', static function (Request $request) {
            $ip = $request->ip();
            if ($request->routeIs('outreach.events')) {
                return Limit::perMinute(120)->by('events:'.$ip);
            }
            if ($request->is('broadcasting/auth')) {
                return Limit::perMinute(60)->by('channel:'.($request->user()?->id ?? $ip));
            }
            if ($request->isMethodSafe()) {
                return Limit::none();
            }
            if ($request->is('login', 'invitation/*', 'invitations/*', 'register', 'password/*')) {
                return Limit::perMinute(12)->by('account:'.$ip);
            }
            if ($request->routeIs('editor.assets.upload')) {
                return Limit::perMinute(12)->by('upload:'.$request->user()?->id);
            }
            return Limit::perMinute(90)->by('write:'.($request->user()?->id ?? $ip));
        });
        view()->composer(['sendportal::tags.index', 'audience.index'], static function ($view) {
            $tags = $view->getData()['tags'];
            $sequences = auth()->user()->ownsCurrentWorkspace() && $tags->contains('purpose', 'cold')
                ? DB::table('outreach_sequences')->where('workspace_id', auth()->user()->currentWorkspaceId())
                    ->orderBy('name')->get(['id','name','active']) : collect();
            $view->with('sequences', $sequences);
        });
        view()->composer(['workbench.campaigns-content', 'workbench.campaign-tools-list', 'sendportal::subscribers.index', 'sendportal::subscribers.show', 'sendportal::subscribers.edit'], static function ($view) {
            $scope = in_array($view->name(), ['workbench.campaigns-content', 'workbench.campaign-tools-list'], true) ? 'campaign' : 'contact';
            $view->with('workflowStatuses', DB::table('workflow_statuses')
                ->where('workspace_id', Sendportal::currentWorkspaceId())
                ->where('scope', $scope)->orderBy('name')->pluck('name', 'id'));
        });
        view()->composer(['sendportal::campaigns.reports.recipients', 'sendportal::messages.show'], static function ($view) {
            $data = $view->getData();
            if (isset($data['message']) && !$data['message']->sent_at) return;
            $ids = isset($data['message']) ? [$data['message']->id] : $data['messages']->pluck('id');
            $outcomes = DB::table('sendportal_messages as m')
                ->where('m.workspace_id', Sendportal::currentWorkspaceId())
                ->whereIn('m.id', $ids)
                ->select('m.id')
                ->selectSub(DB::table('audience_consents as a')
                    ->whereColumn('a.workspace_id', 'm.workspace_id')
                    ->whereColumn('a.source_message_id', 'm.id')
                    ->whereColumn('a.subscriber_id', 'm.subscriber_id')
                    ->where('a.status', 'confirmed')->selectRaw('min(a.confirmed_at)'), 'signup_at')
                ->selectSub(DB::table('outreach_events as v')
                    ->whereColumn('v.workspace_id', 'm.workspace_id')
                    ->whereColumn('v.message_id', 'm.id')
                    ->where('v.event_type', 'conversion')->selectRaw('min(v.occurred_at)'), 'converted_at')
                ->get()->keyBy('id');
            $view->with('outcomes', $outcomes);
        });
        if (config('delivery.external')) {
            view()->composer(['sendportal::email_services.create','sendportal::email_services.edit'], static function ($view) {
                $view->with('emailServiceTypes', collect([EmailServiceType::SMTP=>'SMTP']));
                if ($service = $view->getData()['emailService'] ?? null) {
                    $copy = clone $service;
                    $copy->settings = array_intersect_key($service->settings, array_flip(['host','port','username','encryption']));
                    $view->with('emailService', $copy);
                }
            });
            \Illuminate\Support\Facades\Event::listen(\Illuminate\Mail\Events\MessageSending::class, static function ($event) {
                $policy = \App\Mail\DeliveryPolicy::current();
                $settings = config('mail.mailers.smtp');
                if (!\App\Mail\DeliveryPolicy::publicName((string) $settings['host'])
                    || !$settings['username'] || !$settings['password'] || !$settings['require_tls']) {
                    throw new \DomainException('Configure authenticated system SMTP before sending account mail.');
                }
                foreach (array_merge($event->message->getTo(), $event->message->getCc(), $event->message->getBcc()) as $address) {
                    $policy->recipient($address->getAddress());
                }
            });
        }
        Paginator::useBootstrap();
        Paginator::defaultView('workbench.record-pages');
        MailAdapterFactory::$adapterMap[EmailServiceType::SMTP] = SmtpAdapter::class;

        Sendportal::setCurrentWorkspaceIdResolver(
            static function () {
                /** @var User $user */
                $user = auth()->user();
                $request = request();
                $workspaceId = null;

                if ($user && $user->currentWorkspaceId()) {
                    $workspaceId = $user->currentWorkspaceId();
                } elseif ($request && ($apiToken = $request->bearerToken())) {
                    $workspaceId = ApiToken::resolveWorkspaceId($apiToken);
                }

                if (! $workspaceId) {
                    throw new RuntimeException('Current Workspace ID Resolver must not return a null value.');
                }

                return $workspaceId;
            }
        );

        Sendportal::setSidebarHtmlContentResolver(
            static function () {
                return view('layouts.sidebar.manageUsersMenuItem')->render();
            }
        );

        Sendportal::setHeaderHtmlContentResolver(
            static function () {
                return view('layouts.header.userManagementHeader')->render();
            }
        );

        Livewire::component('setup', Setup::class);
    }
}
