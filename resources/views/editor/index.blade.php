@extends('sendportal::layouts.app')

@section('title', __('Campaign editor'))
@section('heading', __('Campaign editor'))

@section('content')
    <div class="card mb-4">
        <div class="card-header card-header-accent">Draft campaigns</div>
        <div class="card-body">
            <p>Design your campaign and request a teammate's review before sending when approval is enabled.</p>
            <p><a class="btn btn-primary" href="{{ route('sendportal.campaigns.create') }}">Create campaign</a></p>
            <div class="table-responsive wb-records" tabindex="0" aria-label="Draft campaigns"><table class="table table-striped">
                <thead><tr><th>Campaign</th><th>Review</th><th>Action</th></tr></thead>
                <tbody>
                @forelse ($campaigns as $campaign)
                    @php
                        $review = $reviews[$campaign->id] ?? null;
                        $version = $versions[$campaign->id] ?? null;
                        $currentReview = $review && $version && (int) $review->design_version_id === (int) $version->id
                            && hash_equals($version->content_sha256, hash('sha256', (string) $campaign->content))
                            && $campaign->template_id === null;
                    @endphp
                    <tr>
                        <td>{{ $campaign->name }}</td>
                        <td>{{ $review ? ($currentReview ? ucfirst($review->status) : 'Outdated review') : 'Not requested' }}</td>
                        <td><a class="btn btn-light btn-sm" href="{{ route('editor.campaigns.edit', $campaign->id) }}">Open editor</a></td>
                    </tr>
                @empty
                    <tr><td colspan="3">@include('workbench.empty', ['message' => 'No draft campaigns yet.'])</td></tr>
                @endforelse
                </tbody>
            </table></div>
            {{ $campaigns->links() }}
        </div>
    </div>

    @if (auth()->user()->ownsCurrentWorkspace())
        <details class="card mb-4 wb-disclosure" @if($errors->any()) open @endif>
            <summary class="card-header">Review settings</summary>
            <div class="card-body">
                <form method="post" action="{{ route('editor.settings.update') }}">
                    @csrf
                    <input type="hidden" name="campaign_review_required" value="0">
                    <label><input type="checkbox" name="campaign_review_required" value="1" {{ $workspace->campaign_review_required ? 'checked' : '' }}> Require an approved visual design before campaigns can be sent</label>
                    <button class="btn btn-primary ml-3" type="submit">Save setting</button>
                </form>
                <p class="text-muted mt-2">When enabled, queued and scheduled campaigns, including welcome messages, need approval. The reviewer must be a different teammate.</p>
            </div>
        </details>
        <div class="card mb-4">
            <div class="card-header">Team review access</div>
            <div class="card-body">
                <p>Reviewers can read campaigns and approve or reject submitted designs. They cannot change campaigns or send mail.</p>
                <p class="text-muted">Workspace API tokens created before user attribution stop working while a reviewer exists. Create a new token from an owner or member account for any integration that still needs access.</p>
                <div class="table-responsive wb-records" tabindex="0" aria-label="Team review access"><table class="table">
                    <thead><tr><th>Teammate</th><th>Role</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($team as $member)
                        <tr><td>{{ $member->name }} ({{ $member->email }})</td><td>{{ ucfirst($member->pivot->role) }}</td><td>
                            @if ($member->id !== auth()->id() && $member->pivot->role !== 'owner')
                                <form method="post" action="{{ route('editor.team.role', $member->id) }}" class="form-inline">
                                    @csrf
                                    <select name="role" class="form-control form-control-sm mr-2"><option value="member" {{ $member->pivot->role === 'member' ? 'selected' : '' }}>Member</option><option value="reviewer" {{ $member->pivot->role === 'reviewer' ? 'selected' : '' }}>Reviewer</option></select>
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Update</button>
                                </form>
                            @endif
                        </td></tr>
                    @empty
                        <tr><td colspan="3">@include('workbench.empty', ['message' => 'No teammates yet.'])</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
        </div>
    @endif
@endsection
