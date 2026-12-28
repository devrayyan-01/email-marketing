<form class="wb-inline-actions my-3" method="post" action="{{ route('mailboxes.limits', $mailbox->id) }}">
    @csrf
    <input type="hidden" name="workspace_id" value="{{ $mailbox->workspace_id }}">
    <label>Daily maximum
        <input class="form-control" type="number" name="daily_limit" min="1" max="100000" required value="{{ $mailbox->daily_limit }}">
    </label>
    <label>Per minute
        <input class="form-control" type="number" name="minute_limit" min="1" max="1000" required value="{{ $mailbox->minute_limit }}">
    </label>
    <button class="btn btn-sm btn-primary" type="submit">Save limits</button>
</form>
<form method="post" action="{{ route('mailboxes.restart', $mailbox->id) }}">
    @csrf
    <input type="hidden" name="workspace_id" value="{{ $mailbox->workspace_id }}">
    <p class="text-muted">Restart at 25%. Today's usage and any pauses stay in place.</p>
    <button class="btn btn-sm btn-light" type="submit">Restart warm-up</button>
</form>
