@extends('sendportal::layouts.app')

@section('title', __('Campaign editor'))
@section('heading', __('Campaign editor'))

@section('content')
    @php
        $canAssignReviewers = auth()->user()->ownsCurrentWorkspace();
    @endphp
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
                                <td><div class="wb-inline-actions">
                                    <a class="btn btn-light btn-sm" href="{{ route('editor.campaigns.edit', $campaign->id) }}">Open editor</a>
                                    @if($canAssignReviewers)
                                        @include('workbench.reviewer-button')
                                    @endif
                                </div></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            {{ $campaigns->links() }}
        </section>
    </div>
@endsection
