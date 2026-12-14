<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\NotificationFeed;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class NotificationController extends Controller
{
    private function feed(Request $request, int $workspace): NotificationFeed
    {
        abort_unless($workspace === $request->user()->currentWorkspaceId(), 403);
        return new NotificationFeed($workspace, $request->user()->id);
    }

    public function index(Request $request)
    {
        $request->validate(['filter' => ['sometimes', 'string', Rule::in(NotificationFeed::FILTERS)]]);
        $filter = $request->query('filter', 'all');
        $workspaceId = $request->user()->currentWorkspaceId();
        $feed = $this->feed($request, $workspaceId);
        $items = $feed->page($filter, $request->integer('page', 1), 15)->withQueryString();
        $hasUnread = $feed->items('unread')->exists();
        $filters = NotificationFeed::FILTERS;
        return response()->view('notifications.index', compact('workspaceId', 'items', 'filter', 'filters', 'hasUnread'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function recent(Request $request, int $workspace)
    {
        $feed = $this->feed($request, $workspace);
        $items = $feed->latest(take: 5)->get();
        $unread = $feed->items('unread')->limit(100)->pluck('activity.event_key')->count();
        return response()->view('notifications.recent', ['workspaceId' => $workspace, 'items' => $items, 'unread' => $unread])
            ->header('Cache-Control', 'private, no-store');
    }

    public function open(Request $request, int $workspace, string $key)
    {
        return redirect()->to($this->feed($request, $workspace)->open($key));
    }

    public function readAll(Request $request, int $workspace)
    {
        $this->feed($request, $workspace)->markAllRead();
        return $request->expectsJson() ? response()->noContent() : back();
    }
}
