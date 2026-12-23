<div data-form-section id="campaign-policy" class="card">
    <div class="card-header">Approval settings</div>
    <div class="card-body">
        <form method="post" action="{{ route('editor.settings.update') }}">
            @csrf
            <input type="hidden" name="workspace_id" value="{{ $workspace->id }}">
            <input type="hidden" name="campaign_review_required" value="0">
            <label class="wb-review-choice">
                <input type="checkbox" name="campaign_review_required" value="1"
                       @checked(old('campaign_review_required', $workspace->campaign_review_required)) aria-describedby="editor-review-scope">
                Require design approval
            </label>
            <p id="editor-review-scope">Another authorized teammate must approve all sends, including scheduled campaigns and welcome emails.</p>
            <div class="wb-action-group">
                <button class="btn btn-primary" type="submit">Save settings</button>
            </div>
        </form>
    </div>
</div>
