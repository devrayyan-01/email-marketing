<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ReviewerReadOnly
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user || ! $user->currentWorkspaceId()) {
            return $next($request);
        }

        $role = DB::table('workspace_users')
            ->where('workspace_id', $user->currentWorkspaceId())
            ->where('user_id', $user->id)
            ->value('role');

        if ($role !== 'reviewer') {
            return $next($request);
        }

        if ($request->routeIs('api-tokens.*', 'sendportal.email_services.*', 'sendportal.campaigns.duplicate')) {
            abort(403);
        }

        if (! $request->isMethodSafe()
            && ! $request->routeIs('logout', 'notifications.open', 'notifications.read-all')
            && ! $request->is('broadcasting/auth')
            && ! $request->routeIs('editor.reviews.approve', 'editor.reviews.reject')) {
            abort(403, 'Reviewers can only review campaigns.');
        }

        return $next($request);
    }
}
