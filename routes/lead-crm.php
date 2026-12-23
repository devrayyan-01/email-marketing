<?php

use App\Http\Controllers\LeadCrmController;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', RequireWorkspace::class])->prefix('leads')->name('sendportal.subscribers.crm.')->group(function (): void {
    Route::get('manage', [LeadCrmController::class, 'index'])->name('index');
    Route::post('manage/filters', [LeadCrmController::class, 'saveFilter'])->name('filters.store');
    Route::post('manage/bulk', [LeadCrmController::class, 'bulk'])->name('bulk');
    Route::get('pipeline', [LeadCrmController::class, 'pipeline'])->name('pipeline');
    Route::get('{subscriber}/profile', [LeadCrmController::class, 'show'])->whereNumber('subscriber')->name('show');
    Route::put('{subscriber}/profile', [LeadCrmController::class, 'update'])->whereNumber('subscriber')->name('update');
    Route::post('{subscriber}/notes', [LeadCrmController::class, 'note'])->whereNumber('subscriber')->name('note');
    Route::post('{subscriber}/reminders', [LeadCrmController::class, 'reminder'])->whereNumber('subscriber')->name('reminder');
    Route::put('{subscriber}/stage', [LeadCrmController::class, 'stage'])->whereNumber('subscriber')->name('stage');
    Route::put('{subscriber}/preferences', [LeadCrmController::class, 'preferences'])->whereNumber('subscriber')->name('preferences');
    Route::post('{subscriber}/merge', [LeadCrmController::class, 'merge'])->whereNumber('subscriber')->name('merge');
});
