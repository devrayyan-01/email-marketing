<?php

use App\Http\Controllers\WorkspaceActivityController;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\Workspace;

Route::get('/local-preview-access', function (Request $request) {
    $operator = $request->user();
    abort_unless($operator && $operator->ownsCurrentWorkspace()
        && !Workspace::where('owner_id', '<>', $operator->id)->exists(), 403);
    return response()->noContent();
});

Route::middleware(['auth', 'verified', RequireWorkspace::class])->group(function () {
    Route::get('/dashboard/overview/{workspace}', [WorkspaceActivityController::class, 'overview'])->whereNumber('workspace')->name('activity.overview');
    Route::get('/campaign-reports', [\Sendportal\Base\Http\Controllers\DashboardController::class, 'index'])->name('activity.reports');
    Route::get('/live-activity', [WorkspaceActivityController::class, 'show'])->name('activity.show');
    Route::get('/live-activity/{workspace}', [WorkspaceActivityController::class, 'snapshot'])->whereNumber('workspace')->name('activity.snapshot');
});
