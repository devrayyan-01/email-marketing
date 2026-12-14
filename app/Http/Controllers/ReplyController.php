<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ReplyController extends Controller
{
    private function replies(int $workspace): Builder
    {
        // Keep historical events even when the original sent message has been deleted.
        return DB::table('outreach_events as e')
            ->leftJoin('sendportal_messages as m', function (JoinClause $join) {
                $join->on('m.id', '=', 'e.message_id')->on('m.workspace_id', '=', 'e.workspace_id');
            })
            ->where('e.workspace_id', $workspace)->where('e.event_type', 'reply')
            ->select('e.id', 'e.occurred_at', 'e.reply_subject', 'm.subject as original_subject')
            ->selectRaw('coalesce(e.reply_from, m.recipient_email) as contact');
    }

    private function listing(int $workspace): array
    {
        $replies = $this->replies($workspace)->orderByDesc('e.occurred_at')->orderByDesc('e.id')
            ->paginate(\App\Support\TablePageSize::forRequest(25))->withPath(route('replies.index'));
        return compact('replies', 'workspace');
    }

    public function index(Request $request)
    {
        return response()->view('replies.index', $this->listing($request->user()->currentWorkspaceId()))
            ->header('Cache-Control', 'private, no-store');
    }

    public function snapshot(Request $request, int $workspace)
    {
        abort_unless($workspace === $request->user()->currentWorkspaceId(), 403);
        return DB::transaction(function () use ($workspace) {
            DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
            $revision = DB::table('workspace_activity')->where('workspace_id', $workspace)->value('revision') ?? 0;
            return response()->view('replies.list', $this->listing($workspace) + compact('revision'))
                ->header('Cache-Control', 'private, no-store');
        });
    }

    public function show(Request $request, int $id)
    {
        $reply = $this->replies($request->user()->currentWorkspaceId())
            ->addSelect('e.reply_text', 'm.id as original_id')->where('e.id', $id)->first();
        abort_if($reply === null, 404);
        return response()->view('replies.show', ['reply' => $reply])
            ->header('Cache-Control', 'private, no-store');
    }
}
