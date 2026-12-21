<?php

use App\Http\Controllers\ConversationController;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;

Route::get('preferences/{hash}', [ConversationController::class, 'preferences'])->name('conversations.preferences');

Route::middleware(['auth', 'verified', RequireWorkspace::class])
    ->prefix('conversations')->name('conversations.')->group(function (): void {
        Route::get('/', [ConversationController::class, 'index'])->name('index');
        Route::get('{subscriber}', [ConversationController::class, 'show'])->whereNumber('subscriber')->name('show');
        Route::post('{subscriber}/crm', [ConversationController::class, 'update'])->whereNumber('subscriber')->name('update');
        Route::post('{subscriber}/items', [ConversationController::class, 'item'])->whereNumber('subscriber')->name('items.store');
        Route::post('{subscriber}/drafts/{draft}/queue', [ConversationController::class,'queue'])->whereNumber(['subscriber','draft'])->name('queue');
        Route::post('saved-replies', [ConversationController::class, 'savedReply'])->name('saved-replies.store');
    });
