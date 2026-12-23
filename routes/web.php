<?php

use App\Http\Controllers\Auth\ApiTokenController;
use App\Http\Controllers\Workspaces\PermissionController;
use App\Http\Controllers\Workspaces\WorkspaceUsersController;
use App\Http\Controllers\Editor\CampaignEditorController;
use App\Http\Middleware\OwnsCurrentWorkspace;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Sendportal\Base\Facades\Sendportal;

Auth::routes(
    [
        'verify' => config('sendportal-host.auth.register', false),
        'register' => config('sendportal-host.auth.register', false),
        'reset' => config('sendportal-host.auth.password_reset'),
    ]
);

Route::get('setup', 'SetupController@index')->name('setup');

// Auth.
Route::middleware('auth')->namespace('Auth')->group(
    static function (Router $authRouter) {
        // Profile.
        $authRouter->middleware('verified')->name('profile.')->prefix('profile')->group(
            static function (
                Router $profileRouter
            ) {
                $profileRouter->get('/', 'ProfileController@show')->name('show');
                $profileRouter->get('/edit', 'ProfileController@edit')->name('edit');
                $profileRouter->put('/', 'ProfileController@update')->name('update');

                // Password
                $profileRouter->name('password.')->prefix('password')->group(
                    static function (
                        Router $passwordRouter
                    ) {
                        $passwordRouter->get('/edit', 'ChangePasswordController@edit')->name('edit');
                        $passwordRouter->put('/', 'ChangePasswordController@update')->name('update');
                    }
                );
            }
        );

        // API Tokens.
        $authRouter->middleware('verified')->name('api-tokens.')->prefix('api-tokens')->group(static function (Router $apiTokenRouter) {
            $apiTokenRouter->get('/', [ApiTokenController::class, 'index'])->name('index');
            $apiTokenRouter->post('/', [ApiTokenController::class, 'store'])->name('store');
            $apiTokenRouter->delete('{tokenid}', [ApiTokenController::class, 'destroy'])->name('destroy');
        });
    }
);

// Permission control. Ordinary member actions remain owner-only.
Route::middleware(['auth','verified', RequireWorkspace::class])->name('users.')->group(function () {
    Route::get('users', [WorkspaceUsersController::class, 'index'])->name('index');
    Route::get('permissions/roles', [PermissionController::class, 'guide'])->name('guide');
    Route::post('permissions/roles/{id}', [PermissionController::class, 'update'])->whereNumber('id')->name('role');
    Route::middleware(OwnsCurrentWorkspace::class)->group(function () {
        Route::get('permissions/managers', [PermissionController::class, 'managers'])->name('managers');
        Route::get('permissions/reviews/assign', [CampaignEditorController::class, 'reviewers'])->name('reviewers');
        Route::get('permissions/reviews', [CampaignEditorController::class, 'permissions'])->name('reviews');
    });
});
Route::namespace('Workspaces')
    ->middleware(['auth', 'verified', RequireWorkspace::class, OwnsCurrentWorkspace::class])
    ->name('users.')
    ->prefix('users')
    ->group(
        static function (Router $workspacesRouter) {
            $workspacesRouter->delete('{userId}', 'WorkspaceUsersController@destroy')->name('destroy');

            // Invitations.
            $workspacesRouter->name('invitations.')->prefix('invitations')
                ->group(
                    static function (Router $invitationsRouter) {
                        $invitationsRouter->post('/', 'WorkspaceInvitationsController@store')->name('store');
                        $invitationsRouter->delete('{invitation}', 'WorkspaceInvitationsController@destroy')
                            ->name('destroy');
                    }
                );
        }
    );

// Workspace Management.
Route::namespace('Workspaces')->middleware(
    [
        'auth',
        'verified',
        RequireWorkspace::class,
    ]
)->group(
    static function (Router $workspaceRouter) {
        $workspaceRouter->resource('workspaces', 'WorkspacesController')->except(
            [
                'create',
                'show',
                'destroy',
            ]
        );

        // Workspace Switching.
        $workspaceRouter->get('workspaces/{workspace}/switch', 'SwitchWorkspaceController@switch')
            ->name('workspaces.switch');

        // Invitations.
        $workspaceRouter->post('workspaces/invitations/{invitation}/accept', 'PendingInvitationController@accept')
            ->name('workspaces.invitations.accept');
        $workspaceRouter->post('workspaces/invitations/{invitation}/reject', 'PendingInvitationController@reject')
            ->name('workspaces.invitations.reject');
    }
);

Route::middleware(['auth', 'verified', RequireWorkspace::class])->group(
    static function () {
        Sendportal::webRoutes();
    }
);

Route::post('delivery-mode', [\App\Http\Controllers\DeliveryModeController::class, 'update'])
    ->middleware(['auth', 'verified', RequireWorkspace::class, OwnsCurrentWorkspace::class])
    ->name('delivery.mode');

Sendportal::publicWebRoutes();

require __DIR__.'/activity.php';
require __DIR__.'/audience.php';
require __DIR__.'/outreach.php';
require __DIR__.'/automations.php';
require __DIR__.'/mailboxes.php';
require __DIR__.'/conversations.php';
require __DIR__.'/readiness.php';
require __DIR__.'/editor.php';
