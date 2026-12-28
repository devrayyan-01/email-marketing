<div class="wb-action-group wb-mailbox-actions">
    <form method="post" action="{{ route($mailbox->pause_reason ? 'mailboxes.resume' : 'mailboxes.pause', $mailbox->id) }}">
        @csrf
        <input type="hidden" name="workspace_id" value="{{ $mailbox->workspace_id }}">
        <button type="submit" class="btn btn-sm btn-light">{{ $mailbox->pause_reason ? 'Clear pause' : 'Pause' }}</button>
    </form>
    @unless($inline ?? false)
        <details class="wb-limit-fields">
            <summary class="btn btn-sm btn-light">Manage limits</summary>
            @include('mailboxes.limits')
        </details>
    @endunless
</div>
