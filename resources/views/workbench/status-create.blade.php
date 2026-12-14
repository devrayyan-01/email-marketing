<a class="btn btn-light wb-form-launch" href="#new-workflow-status" data-form-title="Create status" aria-haspopup="dialog">Create status</a>
<details data-form-section id="new-workflow-status"><summary>Create status</summary>
    <form class="wb-sequence-form" method="post" action="{{ route('workflow-statuses.store',$scope) }}">@csrf
        <label>Status name<input name="name" class="form-control" maxlength="64" required placeholder="{{ $scope === 'campaign' ? 'Ready for review' : 'Qualified' }}"></label>
        <button class="btn btn-primary">Create status</button>
    </form>
</details>
