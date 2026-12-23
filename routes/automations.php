<?php

use App\Http\Controllers\AutomationController;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth','verified',RequireWorkspace::class])
    ->prefix('automations')->name('automations.')->controller(AutomationController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('new', 'editor')->name('create');
        Route::get('templates', 'templates')->name('templates');
        Route::post('/', 'save')->name('store');
        Route::post('managers', 'managers')->name('managers');
        Route::get('{id}/edit', 'editor')->whereNumber('id')->name('edit');
        Route::put('{id}', 'save')->whereNumber('id')->name('update');
        Route::post('{id}/status', 'toggle')->whereNumber('id')->name('status');
        Route::post('{id}/publish', 'publish')->whereNumber('id')->name('publish');
        Route::post('{id}/release', 'release')->whereNumber('id')->name('release');
        Route::get('{id}/results', 'results')->whereNumber('id')->name('results');
        Route::get('{id}/runs', 'runs')->whereNumber('id')->name('runs');
        Route::get('{id}/simulate', 'simulate')->whereNumber('id')->name('simulate');
        Route::get('{id}/runs/{run}/history', 'history')->whereNumber(['id','run'])->name('history');
        Route::post('{id}/runs/{run}', 'decision')->whereNumber(['id','run'])->name('decision');
    });
