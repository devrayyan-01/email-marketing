<?php

declare(strict_types=1);

use App\Http\Controllers\AudienceController;
use App\Http\Controllers\WorkflowStatusController;
use App\Http\Controllers\Auth\InvitationSignupController;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', RequireWorkspace::class])->prefix('workflow-statuses')->group(function () {
    Route::post('{scope}', [WorkflowStatusController::class,'store'])->whereIn('scope',['campaign','contact'])->name('workflow-statuses.store');
    Route::post('{scope}/rename', [WorkflowStatusController::class,'rename'])->whereIn('scope',['campaign','contact'])->name('workflow-statuses.rename');
    Route::post('{scope}/{record}', [WorkflowStatusController::class,'assign'])->whereIn('scope',['campaign','contact'])->whereNumber('record')->name('workflow-statuses.assign');
});

Route::middleware(['auth', 'verified', RequireWorkspace::class])->get('/templates/signup-forms/create', [AudienceController::class, 'createForm'])
    ->name('sendportal.templates.signup');

Route::middleware(['auth', 'verified', RequireWorkspace::class])->prefix('audience')->name('audience.')->group(function () {
    Route::get('/', [AudienceController::class, 'index'])->name('index');
    Route::get('/forms/{form}/edit', [AudienceController::class, 'createForm'])->whereNumber('form')->name('forms.edit');
    Route::put('/forms/{form}', [AudienceController::class, 'storeForm'])->whereNumber('form')->name('forms.update');
    Route::post('/forms', [AudienceController::class, 'storeForm'])->name('forms.store');
    Route::post('/forms/{form}/steps', [AudienceController::class, 'storeStep'])->name('steps.store');
    Route::post('/segments', [AudienceController::class, 'storeSegment'])->name('segments.store');
    Route::get('/leads', [AudienceController::class, 'leads'])->name('leads');
    Route::post('/lists/{tag}/purpose', [AudienceController::class, 'updatePurpose'])->whereNumber('tag')->name('lists.purpose');
    Route::post('/lists', [AudienceController::class, 'storeList'])->name('lists.store');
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
