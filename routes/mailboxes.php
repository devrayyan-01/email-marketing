<?php

use App\Http\Controllers\MailboxController;
use App\Http\Middleware\OwnsCurrentWorkspace;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', RequireWorkspace::class, OwnsCurrentWorkspace::class])
    ->prefix('mailboxes')->name('mailboxes.')->group(function (): void {
        Route::get('/', [MailboxController::class, 'index'])->name('index');
        Route::get('/new', [MailboxController::class, 'create'])->name('create');
        Route::get('/domains', [MailboxController::class, 'domains'])->name('domains');
        Route::post('/', [MailboxController::class, 'store'])->name('store');
        Route::post('/{mailbox}/limits', [MailboxController::class, 'limits'])->whereNumber('mailbox')->name('limits');
        Route::post('/{mailbox}/restart', [MailboxController::class, 'restart'])->whereNumber('mailbox')->name('restart');
        Route::post('/{mailbox}/warmup/start', [MailboxController::class, 'warmup'])->whereNumber('mailbox')->name('warmup.start');
        Route::post('/{mailbox}/warmup/stop', [MailboxController::class, 'warmup'])->whereNumber('mailbox')->name('warmup.stop');
        Route::post('/{mailbox}/pause', [MailboxController::class, 'pause'])->name('pause');
        Route::post('/{mailbox}/resume', [MailboxController::class, 'resume'])->name('resume');
    });
