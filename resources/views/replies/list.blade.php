<div id="reply-list" data-workspace="{{ $workspace }}" @isset($revision) data-revision="{{ $revision }}" @endisset
    data-contents="{{ hash('sha256', json_encode([$replies->items(), $replies->total(), $replies->currentPage()], JSON_THROW_ON_ERROR)) }}">
    <div class="wb-records" tabindex="0" aria-label="Received replies">
        <table class="table table-hover">
            <thead><tr><th scope="col">Contact</th><th scope="col">Subject</th><th scope="col">Received (UTC)</th></tr></thead>
            <tbody>
                @forelse($replies as $reply)
                    <tr>
                        <td>{{ $reply->contact ?? 'Unknown contact' }}</td>
                        <td><a href="{{ route('replies.show', ['id' => $reply->id, 'page' => $replies->currentPage()]) }}">{{ $reply->reply_subject ?: ($reply->original_subject ? 'In reply to '.$reply->original_subject : 'View reply') }}</a></td>
                        <td class="text-nowrap">{{ $reply->occurred_at }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="wb-empty-record">@include('workbench.empty', ['message' => 'No replies on this page'])</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($replies->hasPages() || $replies->currentPage() > 1)
        <div class="card-footer">{{ $replies->links() }}</div>
    @endif
</div>
