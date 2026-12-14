<form method="post" action="{{ route('notifications.read-all', $workspaceId) }}" data-read-all>
    @csrf
    <button class="btn btn-sm btn-light" type="submit">Mark all as read</button>
</form>
