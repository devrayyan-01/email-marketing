<?php

declare(strict_types=1);

use App\Http\Controllers\OutreachController;
use App\Http\Controllers\OutreachWebhookController;
use App\Http\Middleware\OwnsCurrentWorkspace;
use App\Http\Middleware\PreventRequestForgery;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;

Route::post('api/outreach/events', OutreachWebhookController::class)
    ->withoutMiddleware(PreventRequestForgery::class)
    ->name('outreach.events');

Route::middleware(['auth', 'verified', RequireWorkspace::class, OwnsCurrentWorkspace::class])
    ->prefix('outreach')->name('outreach.')->group(function (): void {
        Route::get('/', [OutreachController::class, 'index'])->name('index');
        Route::post('senders', [OutreachController::class, 'storeSender'])->name('senders.store');
        Route::post('senders/{sender}/check-dns', [OutreachController::class, 'checkDns'])->name('senders.check-dns');
        Route::post('campaign-senders', [OutreachController::class, 'bindSender'])->name('campaign-senders.store');
        Route::post('sequences', [OutreachController::class, 'storeSequence'])->name('sequences.store');
        Route::post('sequences/{sequence}/steps', [OutreachController::class, 'storeStep'])->name('steps.store');
        Route::post('sequences/{sequence}/enrollments', [OutreachController::class, 'enroll'])->name('enrollments.store');
        Route::post('sequences/{sequence}/activate', [OutreachController::class, 'activate'])->name('sequences.activate');
        Route::post('sequences/{sequence}/pause', [OutreachController::class, 'pause'])->name('sequences.pause');
    });
