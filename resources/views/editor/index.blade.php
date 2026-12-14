@extends('sendportal::layouts.app')

@section('title', __('Campaign editor'))
@section('heading', __('Campaign editor'))

@section('content')
    <div class="wb-editor-layout wb-editor-home">
        <section class="wb-editor-canvas" aria-labelledby="editor-drafts">
            <header class="wb-section-heading">
                <h2 id="editor-drafts">Draft campaigns</h2>
                @if ($workspace->pivot?->role !== 'reviewer')
                    <a class="btn btn-primary" href="{{ route('sendportal.campaigns.create') }}"><i class="fas fa-plus" aria-hidden="true"></i> Create campaign</a>
                @endif
            </header>
            @if ($campaigns->isEmpty())
                <div class="wb-drafts-empty">
                    <i class="fas fa-pen-nib" aria-hidden="true"></i>
                    <span>{{ $campaigns->total() ? 'No drafts on this page' : 'No draft campaigns yet' }}</span>
                </div>
            @else
                <div class="table-responsive wb-records" tabindex="0" aria-labelledby="editor-drafts">
                    <table class="table">
                        <thead><tr><th scope="col">Campaign</th><th scope="col">Review</th><th scope="col">Action</th></tr></thead>
                        <tbody>
                        @foreach ($campaigns as $campaign)
                            @php
                                $review = $reviews[$campaign->id] ?? null;
                                $version = $versions[$campaign->id] ?? null;
                                $currentReview = $review && $version && (int) $review->design_version_id === (int) $version->id
                                    && hash_equals($version->content_sha256, hash('sha256', (string) $campaign->content))
                                    && $campaign->template_id === null;
                            @endphp
                            <tr>
                                <th scope="row">{{ $campaign->name }}</th>
                                <td>{{ $review ? ($currentReview ? ucfirst($review->status) : 'Outdated review') : 'Not requested' }}</td>
                                <td><a class="btn btn-light btn-sm" href="{{ route('editor.campaigns.edit', $campaign->id) }}">Open editor</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            {{ $campaigns->links() }}
        </section>

        @if (auth()->user()->ownsCurrentWorkspace())
            <aside class="wb-editor-settings" aria-labelledby="editor-review">
                <h2 id="editor-review">Review settings</h2>
                <form method="post" action="{{ route('editor.settings.update') }}">
                    @csrf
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
                            <label>Campaign
                                <select class="form-control" name="campaign_id" required>
                                    @foreach ($reviewDrafts as $draft)
                                        <option value="{{ $draft->id }}" @selected(session('review_campaign') == $draft->id) data-selected="{{ json_encode($assignments->get($draft->id, [])) }}">{{ $draft->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <script type="application/json" data-team>@json($members)</script>
                            @include('workbench.people-picker', ['kind' => 'team'])
                            <p>Additional reviewers for this draft. Workspace owners and reviewers already have access.</p>
                            <button class="btn btn-primary" type="submit" disabled>Save reviewers</button>
                        </form>
                    @elseif ($members->isEmpty())
                        <p>No additional members in this workspace.</p>
                        <a class="btn btn-light" href="{{ route('users.index') }}">Manage members</a>
                    @else
                        <p>No draft campaigns yet.</p>
                    @endif
                    @if ($team->count() > 1)
                        <details class="wb-team-role">
                            <summary>Workspace roles</summary>
                            <form method="post" data-role-update>
                                @csrf
                                <label>Teammate
                                    <select class="form-control" data-person required>
                                        <option value="">Select a teammate</option>
                                        @foreach ($team as $member)
                                            @if ($member->id !== auth()->id() && $member->pivot->role !== 'owner')
                                                <option value="{{ route('editor.team.role', $member->id) }}" data-role="{{ $member->pivot->role }}">{{ $member->name }} ({{ $member->email }})</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </label>
                                <label>Workspace role
                                    <select class="form-control" name="role">
                                        <option value="member">Member</option>
                                        <option value="reviewer">Reviewer</option>
                                    </select>
                                </label>
                                <p>Workspace reviewers cannot edit or send. Adding one disables API tokens without an assigned user.</p>
                                <button class="btn btn-light" type="submit" disabled>Update role</button>
                            </form>
                        </details>
                    @endif
                </section>
            </aside>
        @endif
    </div>
@endsection
