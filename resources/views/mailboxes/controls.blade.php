<div class="wb-action-group wb-mailbox-actions">
    @if($mailbox->warmup_days < 14)
        <form method="post" action="{{ route($mailbox->warmup_stopped ? 'mailboxes.warmup.start' : 'mailboxes.warmup.stop', $mailbox->id) }}">
            @csrf
            <input type="hidden" name="workspace_id" value="{{ $mailbox->workspace_id }}">
            <button type="submit" class="btn btn-sm btn-light"
                    title="{{ $mailbox->warmup_stopped ? 'Resume earning active days' : 'Stop earning active days without pausing delivery' }}">
                {{ $mailbox->warmup_stopped ? 'Start warm-up' : 'Stop warm-up' }}
            </button>
        </form>
    @endif
    <form method="post" action="{{ route($mailbox->pause_reason ? 'mailboxes.resume' : 'mailboxes.pause', $mailbox->id) }}">
        @csrf
        <input type="hidden" name="workspace_id" value="{{ $mailbox->workspace_id }}">
        <button type="submit" class="btn btn-sm btn-light">{{ $mailbox->pause_reason ? 'Clear pause' : 'Pause' }}</button>
    </form>
    @unless($inline ?? false)
        <a class="btn btn-sm btn-light" href="{{ route('sendportal.email_services.operations.index', ['mailbox'=>$mailbox->id]) }}">Controls</a>
        <details class="wb-limit-fields">
            <summary class="btn btn-sm btn-light">Manage limits</summary>
            @include('mailboxes.limits')
        </details>
    @endunless
</div>
