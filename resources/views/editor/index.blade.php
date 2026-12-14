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
                    <ul class="wb-review-team">
                        @forelse ($team as $member)
                            <li>
                                <div class="wb-row-identity">
                                    <span class="wb-row-avatar" aria-hidden="true">{{ Str::upper(Str::substr($member->name, 0, 1)) }}</span>
                                    <span>{{ $member->name }}<small>{{ $member->email }}</small></span>
                                </div>
                                @if ($member->id !== auth()->id() && $member->pivot->role !== 'owner')
                                    <form method="post" action="{{ route('editor.team.role', $member->id) }}" class="wb-action-group">
                                        @csrf
                                        <select name="role" class="form-control" aria-label="Role for {{ $member->name }}">
                                            <option value="member" @selected($member->pivot->role === 'member')>Member</option>
                                            <option value="reviewer" @selected($member->pivot->role === 'reviewer')>Reviewer</option>
                                        </select>
                                        <button class="btn btn-light" type="submit">Update</button>
                                    </form>
                                @else
                                    <span class="wb-usage">{{ ucfirst($member->pivot->role) }}</span>
                                @endif
                            </li>
                        @empty
                            <li>No teammates yet</li>
                        @endforelse
                    </ul>
                    @if ($team->count() > 1)
                        <p>Reviewers can approve or reject designs. They can&rsquo;t edit or send campaigns. Adding a reviewer disables API tokens without an assigned user.</p>
                    @endif
                </section>
            </aside>
        @endif
    </div>
@endsection
