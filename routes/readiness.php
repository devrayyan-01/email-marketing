<?php

declare(strict_types=1);

use App\Http\Controllers\CampaignReadinessController;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth','verified',RequireWorkspace::class])->post('/campaigns/{id}/readiness', CampaignReadinessController::class)
    ->whereNumber('id')->name('campaigns.readiness');
