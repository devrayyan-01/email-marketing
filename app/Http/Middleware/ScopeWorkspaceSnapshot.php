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
        $list = $request->isMethod('GET') && $request->routeIs(
            'sendportal.subscribers.index', 'audience.index', 'sendportal.templates.index',
            'outreach.index', 'sendportal.messages.index', 'sendportal.tags.index',
            'sendportal.campaigns.reports.index', 'sendportal.campaigns.reports.recipients', 'sendportal.campaigns.reports.opens',
            'sendportal.campaigns.reports.clicks', 'sendportal.campaigns.reports.bounces',
            'sendportal.campaigns.reports.unsubscribes', 'sendportal.campaigns.reports.sent'
        );

        if ($request->headers->has('X-Workspace-Snapshot')) {
            $workspace = $request->header('X-Workspace-Snapshot');
            $user = $request->user();
            abort_unless($request->isMethod('GET') && $user && (string) $user->currentWorkspaceId() === $workspace
                && $user->workspaces()->whereKey($workspace)->exists(), 403);
        } elseif ($list) {
            // Read before the controller fetches rows so a concurrent change
            // during rendering still triggers a fresh snapshot on connection.
            $workspace = $request->user()?->currentWorkspaceId();
        }

        if (isset($workspace)) {
            $revision = (int) DB::table('workspace_activity')->where('workspace_id', $workspace)->value('revision');
            $request->attributes->set('workspace_live_revision', $revision);

            // The first connection checks only for changes since this user's
            // initial list render. A save or reconnect always requests full HTML.
            if ($list && isset($user) && !$request->routeIs('outreach.index')
                && $request->header('X-Initial-List') === $user->getAuthIdentifier().':'.$revision) {
                return response()->noContent()->header('Cache-Control', 'private, no-store');
            }
        }

        return $next($request);
    }
}
