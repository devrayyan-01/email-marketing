<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InsightsController;
use App\Http\Middleware\RequireWorkspace;
use App\Http\Middleware\OwnsCurrentWorkspace;

Route::middleware(['auth','verified',RequireWorkspace::class])->prefix('insights')
    ->name('activity.insights.')->controller(InsightsController::class)->group(function () {
        foreach (InsightsController::PAGES as $key=>$label) {
            Route::get($key === 'funnel' ? '/' : $key,'show')->defaults('section',$key)->name($key);
        }
        Route::post('save','save')->middleware(OwnsCurrentWorkspace::class)->name('save');
        Route::post('amount/{kind}/{id}','amount')->whereNumber('id')->whereIn('kind',['conversion','cost'])
            ->middleware(OwnsCurrentWorkspace::class)->name('amount');
    });
