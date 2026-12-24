<form method="post" action="{{ route('workflow-statuses.assign',[$scope,$record->id]) }}">@csrf
    <select aria-label="Custom status for {{ $scope === 'campaign' ? $record->name : $record->email }}" class="form-control wb-status-select" name="workflow_status_id" data-auto-status>
        <option value="">Unassigned</option>
        @foreach($workflowStatuses as $id=>$name)<option value="{{ $id }}" @selected($record->workflow_status_id==$id)>{{ $name }}</option>@endforeach
    </select>
    @unless($fallback ?? false)<noscript>@endunless<button class="btn btn-sm btn-light">Save status</button>@unless($fallback ?? false)</noscript>@endunless
</form>
