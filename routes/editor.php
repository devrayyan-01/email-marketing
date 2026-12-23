<?php

declare(strict_types=1);

use App\Http\Controllers\Editor\CampaignEditorController;
use App\Http\Controllers\Editor\CampaignReviewController;
use App\Http\Controllers\Editor\EditorAssetController;
use App\Http\Controllers\Editor\EditorSettingsController;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;

Route::get('/editor/assets/{id}', [EditorAssetController::class, 'show'])->whereUuid('id')->name('editor.assets.show');

Route::middleware(['auth', 'verified', RequireWorkspace::class])->prefix('editor')->name('editor.')->group(function (): void {
    Route::get('/', [CampaignEditorController::class, 'index'])->name('index');
    Route::get('campaigns/{id}', [CampaignEditorController::class, 'edit'])->name('campaigns.edit');
    Route::post('campaigns/{id}', [CampaignEditorController::class, 'save'])->name('campaigns.save');
    Route::post('campaigns/{id}/request-review', [CampaignReviewController::class, 'request'])->name('reviews.request');
    Route::post('campaigns/{id}/approve', [CampaignReviewController::class, 'approve'])->name('reviews.approve');
    Route::post('campaigns/{id}/reject', [CampaignReviewController::class, 'reject'])->name('reviews.reject');
    Route::get('campaigns/{id}/reviewers', [EditorSettingsController::class, 'options'])->whereNumber('id')->name('reviewers.options');
    Route::post('reviewers', [EditorSettingsController::class, 'reviewers'])->name('reviewers');
    Route::post('settings', [EditorSettingsController::class, 'update'])->name('settings.update');
    Route::get('assets', [EditorAssetController::class, 'index'])->name('assets.index');
    Route::post('assets', [EditorAssetController::class, 'upload'])->name('assets.upload');
});
