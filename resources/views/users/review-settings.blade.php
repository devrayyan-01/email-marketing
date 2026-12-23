<aside class="wb-editor-settings" aria-labelledby="editor-review">
    <h2 id="editor-review">Review settings</h2>
    <form method="post" action="{{ route('editor.settings.update') }}">
        @csrf
        <input type="hidden" name="workspace_id" value="{{ $workspace->id }}">
        <input type="hidden" name="campaign_review_required" value="0">
        <label class="wb-review-choice">
            <input type="checkbox" name="campaign_review_required" value="1"
                   @checked(old('campaign_review_required', $workspace->campaign_review_required)) aria-describedby="editor-review-scope">
            Require design approval
        </label>
        <p id="editor-review-scope">Another teammate must approve all sends, including scheduled campaigns and welcome emails.</p>
        <div class="wb-action-group">
            <button class="btn btn-light" type="submit">Save setting</button>
        </div>
    </form>

    <section aria-labelledby="editor-team">
        <h2 id="editor-team">Team review access</h2>
        @php
            $members = $team->filter(fn ($person) => $person->pivot->role === 'member')
                ->map(fn ($person) => $person->only('id', 'name', 'email'))->values();
        @endphp
        @if ($reviewDrafts->isNotEmpty() && $members->isNotEmpty())
            <form method="post" action="{{ route('editor.reviewers') }}" data-review-assignments>
                @csrf
                <input type="hidden" name="workspace_id" value="{{ $workspace->id }}">
                <label>Campaign
                    <select class="form-control" name="campaign_id" required>
                        @foreach ($reviewDrafts as $draft)
                            <option value="{{ $draft->id }}" @selected(session('review_campaign') == $draft->id) data-selected="{{ json_encode($assignments->get($draft->id, [])) }}">{{ $draft->name }}</option>
                        @endforeach
                    </select>
                </label>
                <script type="application/json" data-team>@json($members)</script>
                @include('workbench.people-picker', ['kind' => 'team'])
                <p>Reviewers can request changes. Only the owner and designated managers can approve.</p>
                <button class="btn btn-primary" type="submit" disabled>Save reviewers</button>
            </form>
        @elseif ($members->isEmpty())
            <p>No additional members in this workspace.</p>
            <a class="btn btn-light" href="{{ route('users.index') }}">Manage members</a>
        @else
            <p>No draft campaigns yet.</p>
        @endif
        @if(request()->routeIs('editor.index'))
            <a class="btn btn-light mt-3" href="{{ route('users.index') }}">Manage workspace roles</a>
        @endif
    </section>
</aside>
