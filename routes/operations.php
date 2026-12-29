<?php

use App\Http\Controllers\OperationsController;
use App\Http\Middleware\OwnsCurrentWorkspace;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth','verified',RequireWorkspace::class])
    ->prefix('campaign-tools/{id}/controls')->where(['id'=>'[0-9]+'])
    ->name('sendportal.campaigns.controls.')->group(function () {
        Route::get('/', [OperationsController::class, 'campaign'])->name('index');
        Route::post('/pause', [OperationsController::class, 'pauseCampaign'])->name('pause');
        Route::post('/resume', [OperationsController::class, 'resumeCampaign'])->name('resume');
    });

Route::middleware(['auth','verified',RequireWorkspace::class,OwnsCurrentWorkspace::class])
    ->prefix('operations')->name('sendportal.email_services.operations.')->group(function () {
        Route::get('/', [OperationsController::class,'index'])->name('index');
        Route::post('/stop', [OperationsController::class,'stop'])->name('stop');
        Route::post('/resume', [OperationsController::class,'resume'])->name('resume');
        Route::post('/frequency', [OperationsController::class,'frequency'])->name('frequency');
        Route::post('/retry/{id}', [OperationsController::class,'retry'])->whereNumber('id')->name('retry');
        Route::get('/health', [OperationsController::class,'health'])->name('health');
        Route::get('/audit', [OperationsController::class,'audit'])->name('audit');
    });
