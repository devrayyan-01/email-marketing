<a class="btn btn-light wb-form-launch" href="#new-workflow-status" data-form-title="Manage statuses" aria-haspopup="dialog">Create status</a>
<details data-form-section id="new-workflow-status"><summary>Create status</summary>
    <form class="wb-sequence-form" method="post" action="{{ route('workflow-statuses.store',$scope) }}">@csrf
        <label>Status name<input name="name" class="form-control" maxlength="64" required placeholder="{{ $scope === 'campaign' ? 'Ready for review' : 'Qualified' }}"></label>
        <button class="btn btn-primary">Create status</button>
    </form>
    @if($workflowStatuses->isNotEmpty())
        <form class="wb-sequence-form mt-4" method="post" action="{{ route('workflow-statuses.rename',$scope) }}">@csrf
            <label>Existing status
                <select name="status_id" class="form-control" required>
                    <option value="">Select a status</option>
                    @foreach($workflowStatuses as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                </select>
            </label>
            <label>New name<input name="name" class="form-control" maxlength="64" required placeholder="Updated status name"></label>
            <button class="btn btn-light">Rename status</button>
        </form>
    @endif
</details>
