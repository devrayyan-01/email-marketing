<?php

declare(strict_types=1);

use App\Http\Controllers\AudienceController;
use App\Http\Controllers\Auth\InvitationSignupController;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', RequireWorkspace::class])->get('/templates/signup-forms/create', [AudienceController::class, 'createForm'])
    ->name('sendportal.templates.signup');

Route::middleware(['auth', 'verified', RequireWorkspace::class])->prefix('audience')->name('audience.')->group(function () {
    Route::get('/', [AudienceController::class, 'index'])->name('index');
    Route::post('/forms', [AudienceController::class, 'storeForm'])->name('forms.store');
    Route::post('/forms/{form}/steps', [AudienceController::class, 'storeStep'])->name('steps.store');
    Route::post('/segments', [AudienceController::class, 'storeSegment'])->name('segments.store');
    Route::post('/segments/{segment}/refresh', [AudienceController::class, 'refreshSegment'])->name('segments.refresh');
});

Route::middleware('throttle:10,1')->prefix('join')->name('audience.public.')->group(function () {
    Route::get('/{publicId}', [AudienceController::class, 'showPublic'])->name('show');
    Route::post('/{publicId}', [AudienceController::class, 'subscribe'])->name('subscribe');
    Route::get('/confirm/{token}', [AudienceController::class, 'showConfirm'])->name('confirm');
    Route::post('/confirm/{token}', [AudienceController::class, 'confirm'])->name('confirm.submit');
});

Route::middleware(['guest', 'throttle:10,1'])->prefix('invitation')->name('invitation.signup.')->group(function () {
    Route::get('/{token}/accept', [InvitationSignupController::class, 'show'])->name('show');
    Route::post('/{token}/accept', [InvitationSignupController::class, 'store'])->name('store');
});
