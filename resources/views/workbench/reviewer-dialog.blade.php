<dialog id="campaign-reviewers" class="wb-inline-dialog" aria-labelledby="reviewer-heading">
    <header class="wb-form-heading">
        <h2 id="reviewer-heading">Campaign reviewers</h2>
        <button type="button" class="wb-form-close" aria-label="Close reviewers"><i class="fas fa-times" aria-hidden="true"></i></button>
    </header>
    <div class="wb-review-body">
        <strong data-review-name></strong>
        <p role="alert" hidden></p>
        <form method="post" action="{{ route('editor.reviewers') }}" hidden>
            @csrf
            <input type="hidden" name="workspace_id" value="{{ $workspace->id }}">
            <input type="hidden" name="campaign_id">
            <span>Reviewers (optional)</span>
            @include('workbench.people-picker', ['kind' => 'team'])
            <p>Reviewers can request changes. Only the owner and automation managers can approve.</p>
            <button type="submit" class="btn btn-primary">Save reviewers</button>
        </form>
    </div>
</dialog>
