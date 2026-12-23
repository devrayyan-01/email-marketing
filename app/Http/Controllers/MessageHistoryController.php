<?php

namespace App\Http\Controllers;

use App\Support\TablePageSize;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Http\Controllers\MessagesController;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\Message;

final class MessageHistoryController extends MessagesController
{
    public function campaign(int $id): View
    {
        $workspace = Sendportal::currentWorkspaceId();
        $campaign = Campaign::where('workspace_id', $workspace)->findOrFail($id);
        $messages = Message::where('workspace_id', $workspace)
            ->where('source_type', Campaign::class)->where('source_id', $campaign->id)
            ->whereNotNull('sent_at')
            ->orderByDesc('sent_at')->orderByDesc('id')
            ->paginate(TablePageSize::ROWS, [
                'id', 'recipient_email', 'subject', 'from_email', 'sent_at', 'delivered_at',
                'opened_at', 'clicked_at', 'bounced_at', 'complained_at', 'unsubscribed_at',
            ]);

        return view('sendportal::campaigns.reports.sent', compact('campaign', 'messages'));
    }

    public function show(int $messageId): View
    {
        $message = $this->messageRepo->find(Sendportal::currentWorkspaceId(), $messageId);
        abort_unless($message, 404);
        $content = $message->submitted_html ?? $this->mergeContentService->handle($message);
        $subject = $message->sent_at ? $message->subject : $this->mergeSubjectService->handle($message);

        $campaign = $message->sent_at && $message->source_type === Campaign::class
            ? Campaign::where('workspace_id', Sendportal::currentWorkspaceId())->find($message->source_id, ['id', 'name'])
            : null;

        return view('sendportal::messages.show', compact('content', 'message', 'subject', 'campaign'));
    }

    public function send(): RedirectResponse
    {
        $message = $this->messageRepo->find(Sendportal::currentWorkspaceId(), request('id'), ['subscriber']);
        abort_unless($message, 404);
        return $this->reportSubmissions(collect([$message]));
    }

    public function sendSelected(): RedirectResponse
    {
        $ids = request()->validate(['messages' => 'required|array', 'messages.*' => 'integer'])['messages'];
        $messages = $this->messageRepo->getWhereIn(Sendportal::currentWorkspaceId(), $ids, ['subscriber']);
        return $this->reportSubmissions($messages);
    }

    private function reportSubmissions($messages): RedirectResponse
    {
        $submitted = $messages->filter(fn (Message $message) => !$message->sent_at && $this->dispatchMessage->handle($message) !== null)->count();
        $skipped = $messages->count() - $submitted;
        return redirect()->route('sendportal.messages.draft')->with('success', "{$submitted} submitted to transport. {$skipped} already sent, held or deferred.");
    }
}
