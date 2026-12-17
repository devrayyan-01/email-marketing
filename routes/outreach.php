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
        Route::get('browse/{page}', \App\Http\Controllers\RecordSelectionController::class)
            ->defaults('section', 'outreach')->name('choose');
        Route::get('/', [OutreachController::class, 'index'])->name('index');
        Route::post('senders', [OutreachController::class, 'storeSender'])->name('senders.store');
        Route::post('senders/{sender}/check-dns', [OutreachController::class, 'checkDns'])->name('senders.check-dns');
        Route::post('campaign-senders', [OutreachController::class, 'bindSender'])->name('campaign-senders.store');
        Route::post('list-enrollments', [OutreachController::class, 'enrollList'])->name('lists.enroll');
        Route::post('sequences', [OutreachController::class, 'storeSequence'])->name('sequences.store');
        Route::get('sequences/{sequence}', [OutreachController::class, 'sequence'])->whereNumber('sequence')->name('sequences.show');
        Route::post('sequences/{sequence}/steps', [OutreachController::class, 'storeStep'])->name('steps.store');
        Route::post('sequences/{sequence}/steps/{step}/routing', [OutreachController::class, 'routing'])->name('steps.routing');
        Route::post('sequences/{sequence}/enrollments', [OutreachController::class, 'enroll'])->name('enrollments.store');
        Route::post('sequences/{sequence}/audience', [OutreachController::class, 'autoAudience'])->name('audience.save');
        Route::post('sequences/{sequence}/activate', [OutreachController::class, 'activate'])->name('sequences.activate');
        Route::post('sequences/{sequence}/pause', [OutreachController::class, 'pause'])->name('sequences.pause');
        Route::post('sequences/{sequence}/status', [OutreachController::class, 'status'])->name('sequences.status');
    });
