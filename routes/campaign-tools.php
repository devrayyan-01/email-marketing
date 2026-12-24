<?php

use App\Http\Controllers\CampaignToolsController;
use App\Http\Controllers\CampaignReportController;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', RequireWorkspace::class])->prefix('campaign-tools')->group(function () {
    foreach (['scheduled', 'active', 'archived', 'folders', 'calendar'] as $page) {
        Route::get($page, [CampaignToolsController::class, 'list'])->defaults('page', $page)->name('sendportal.campaigns.tools.'.$page);
    }
    Route::post('folders', [CampaignToolsController::class, 'createFolder'])->name('sendportal.campaigns.tools.folders.create');
    Route::post('{id}/folder', [CampaignToolsController::class, 'assignFolder'])->whereNumber('id')->name('sendportal.campaigns.tools.folders.assign');
    Route::post('{id}/archive', [CampaignToolsController::class, 'archive'])->whereNumber('id')->name('sendportal.campaigns.tools.archive');
    Route::get('{id}/versions', [CampaignToolsController::class, 'versions'])->whereNumber('id')->name('sendportal.campaigns.tools.versions');
    Route::post('{id}/versions', [CampaignToolsController::class, 'snapshot'])->whereNumber('id')->name('sendportal.campaigns.tools.snapshot');
    Route::post('{id}/restore/{version}', [CampaignToolsController::class, 'restore'])->whereNumber('id')->whereNumber('version')->name('sendportal.campaigns.tools.restore');
    Route::post('{id}/restore-design/{version}', [CampaignToolsController::class, 'restoreDesign'])->whereNumber('id')->whereNumber('version')->name('sendportal.campaigns.tools.restore-design');
    Route::get('{id}/resend', [CampaignToolsController::class, 'resendForm'])->whereNumber('id')->name('sendportal.campaigns.tools.resend');
    Route::post('{id}/resend', [CampaignToolsController::class, 'resend'])->whereNumber('id')->name('sendportal.campaigns.tools.resend.store');
    Route::get('{id}/export', [CampaignToolsController::class, 'export'])->whereNumber('id')->name('sendportal.campaigns.tools.export');
    Route::get('{id}/notes', [CampaignToolsController::class, 'notes'])->whereNumber('id')->name('sendportal.campaigns.tools.notes');
    Route::post('{id}/notes', [CampaignToolsController::class, 'addNote'])->whereNumber('id')->name('sendportal.campaigns.tools.notes.store');
    Route::post('{id}/template', [CampaignToolsController::class, 'saveTemplate'])->whereNumber('id')->name('sendportal.campaigns.tools.template');
    Route::get('{id}/testing', [CampaignToolsController::class, 'testing'])->whereNumber('id')->name('sendportal.campaigns.tools.testing');
    Route::get('{id}/preview', [CampaignToolsController::class, 'preview'])->whereNumber('id')->name('sendportal.campaigns.tools.preview');
});

Route::middleware(['auth', 'verified', RequireWorkspace::class])->prefix('campaigns/{id}/report')->where(['id' => '[0-9]+'])->group(function () {
    foreach (['replies', 'conversions', 'failed', 'timeline', 'activity'] as $page) {
        Route::get($page, [CampaignToolsController::class, 'report'])->defaults('page', $page)->name('sendportal.campaigns.reports.'.$page);
    }
});

// Registered after Sendportal's routes so existing report URLs and names retain
// their public contract while sharing one campaign-scoped report.
Route::middleware(['auth', 'verified', RequireWorkspace::class])->prefix('campaigns/{id}/report')->where(['id' => '[0-9]+'])->group(function () {
    Route::get('/', [CampaignReportController::class, 'index'])->name('sendportal.campaigns.reports.index');
    Route::get('messages/{message}', [CampaignReportController::class, 'message'])->whereNumber('message')
        ->name('sendportal.campaigns.reports.message');
    foreach (['sent-emails' => 'sent', 'recipients' => 'all', 'opens' => 'opened',
        'clicks' => 'clicked', 'bounces' => 'bounced', 'unsubscribes' => 'unsubscribed',
        'replies' => 'replied', 'conversions' => 'converted', 'failed' => 'failed'] as $page => $metric) {
        $name = $page === 'sent-emails' ? 'sent' : $page;
        Route::get($page, [CampaignReportController::class, 'legacy'])->defaults('metric', $metric)
            ->name('sendportal.campaigns.reports.'.$name);
    }
});
