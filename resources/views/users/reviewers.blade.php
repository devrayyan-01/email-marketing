@extends('sendportal::layouts.app')
@section('title', 'Assign reviewers')
@section('heading', 'Assign reviewers')
@section('content')
<div class="wb-list-page access-reviews">
    <section class="wb-list-section wb-editor-settings" aria-labelledby="editor-team">
        <header class="wb-section-heading"><h2 id="editor-team">Campaign and reviewers</h2></header>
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
        @else
            <p>No draft campaigns yet.</p>
        @endif
    </section>
</div>
@endsection
