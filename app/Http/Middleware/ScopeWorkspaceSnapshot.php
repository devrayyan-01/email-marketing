<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ScopeWorkspaceSnapshot
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->headers->has('X-Workspace-Snapshot')) {
            $workspace = $request->header('X-Workspace-Snapshot');
            $user = $request->user();
            abort_unless($request->isMethod('GET') && $user && (string) $user->currentWorkspaceId() === $workspace
                && $user->workspaces()->whereKey($workspace)->exists(), 403);
            $request->attributes->set('workspace_live_revision', (int) DB::table('workspace_activity')
                ->where('workspace_id', $workspace)->value('revision'));
        }

        return $next($request);
    }
}
