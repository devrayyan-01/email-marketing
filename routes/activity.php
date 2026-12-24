<?php

use App\Http\Controllers\WorkspaceActivityController;
use App\Http\Controllers\ReplyController;
use App\Http\Controllers\NotificationController;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\Workspace;

Route::get('/local-preview-access', function (Request $request) {
    $operator = $request->user();
    abort_unless($operator && $operator->ownsCurrentWorkspace()
        && !Workspace::where('owner_id', '<>', $operator->id)->exists(), 403);
    return response()->noContent();
});

Route::middleware(['auth', 'verified', RequireWorkspace::class])->group(function () {
    Route::get('/reports/performance', [\App\Http\Controllers\CampaignWorkbenchController::class, 'performance'])->name('reports.performance');
    Route::view('/reports', 'workbench.reports')->name('reports.index');
    foreach (array_keys(\App\Http\Controllers\RecordSelectionController::PAGES) as $section) {
        if ($section === 'outreach') continue;
        $prefix = $section === 'replies' ? 'replies' : 'sendportal.'.$section;
        Route::get('/browse/'.$section.'/{page}', \App\Http\Controllers\RecordSelectionController::class)
            ->defaults('section', $section)->name($prefix.'.choose');
    }
    Route::get('/performance/recipients/{workspace}', [WorkspaceActivityController::class, 'recipients'])->whereNumber('workspace')->name('performance.recipients');
    Route::get('/dashboard/records/{metric?}', \App\Http\Controllers\AnalyticsRecordsController::class)->name('dashboard.records');
    Route::get('/dashboard/export', [\App\Http\Controllers\PerformanceDashboardController::class, 'export'])->name('dashboard.export');
    Route::get('/dashboard/geography/{workspace}/{country}', [\App\Http\Controllers\PerformanceDashboardController::class, 'countryLeads'])
        ->whereNumber('workspace')->where('country', '[A-Z]{2}')->name('dashboard.country-leads');
    Route::get('/campaigns/{id}/report/sent-emails', [\App\Http\Controllers\MessageHistoryController::class, 'campaign'])
        ->whereNumber('id')->name('sendportal.campaigns.reports.sent');
    Route::get('/campaigns/workbench/live/{workspace}', [\App\Http\Controllers\CampaignWorkbenchController::class, 'live'])->whereNumber('workspace')->name('campaigns.live');
    Route::get('/campaigns/workbench/thumbnail/{campaign}', [\App\Http\Controllers\CampaignThumbnailController::class, 'show'])->whereNumber('campaign')->name('campaigns.thumbnail');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::prefix('notifications/{workspace}')->where(['workspace' => '[0-9]+'])->name('notifications.')->group(function () {
        Route::get('recent', [NotificationController::class, 'recent'])->name('recent');
        Route::post('read-all', [NotificationController::class, 'readAll'])->name('read-all');
        Route::post('open/{key}', [NotificationController::class, 'open'])->name('open');
    });
    Route::get('/replies', [ReplyController::class, 'index'])->name('replies.index');
    Route::view('/replies/example', 'workbench.record-empty', ['label' => 'Reply details', 'noun' => 'reply'])->name('replies.example');
    Route::get('/replies/snapshot/{workspace}', [ReplyController::class, 'snapshot'])->whereNumber('workspace')->name('replies.snapshot');
    Route::get('/replies/{id}', [ReplyController::class, 'show'])->whereNumber('id')->name('replies.show');
    Route::get('/dashboard/overview/{workspace}', [WorkspaceActivityController::class, 'overview'])->whereNumber('workspace')->name('activity.overview');
    Route::get('/campaign-reports', [\Sendportal\Base\Http\Controllers\DashboardController::class, 'index'])->name('activity.reports');
    Route::get('/analytics', [WorkspaceActivityController::class, 'show'])->name('activity.show');
    Route::get('/analytics/records/{metric?}', fn (Request $request, ?string $metric = null) =>
        redirect()->route('dashboard.records', ['metric' => $metric] + $request->query()))->name('activity.records');
    Route::get('/analytics/trend', [WorkspaceActivityController::class, 'show'])->name('activity.trend');
    Route::get('/analytics/forms', [WorkspaceActivityController::class, 'show'])->name('activity.forms');
    Route::get('/analytics/campaigns', [WorkspaceActivityController::class, 'show'])->name('activity.campaigns');
    Route::get('/analytics/content/{workspace}', [WorkspaceActivityController::class, 'analyticsContent'])->whereNumber('workspace')->name('activity.analytics-content');
    Route::get('/live-activity', fn (Request $request) => redirect()->route('activity.show', $request->only('days')));
    Route::get('/live-activity/{workspace}', [WorkspaceActivityController::class, 'snapshot'])->whereNumber('workspace')->name('activity.snapshot');
});
