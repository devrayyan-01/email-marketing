<form method="post" action="{{ route('outreach.sequences.status',$sequence->id) }}">@csrf
    <select class="form-control wb-status-select" name="status" aria-label="Status of {{ $sequence->name }}" data-auto-status>
        <option value="paused" @selected(!$sequence->active)>Paused</option>
        <option value="active" @selected($sequence->active) @disabled(!$hasSteps)>Active</option>
    </select>
    <noscript><button class="btn btn-sm btn-light">Save status</button></noscript>
</form>
