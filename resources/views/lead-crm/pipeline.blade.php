@extends('sendportal::layouts.app')
@section('title', 'Sales pipeline')
@section('heading', 'Sales pipeline')
@push('css')
<link rel="stylesheet" href="{{ asset('workbench/pipeline.css').'?v='.filemtime(public_path('workbench/pipeline.css')) }}">
@endpush
@section('content')
<div class="pipeline-toolbar">
    <form method="get" action="{{ route('sendportal.subscribers.crm.pipeline') }}" data-standalone-search role="search">
        <label class="wb-grid-search">
            <i class="fas fa-search" aria-hidden="true"></i>
            <input type="search" name="search" aria-label="Search leads" placeholder="Search leads or companies" list="pipeline-suggestions" maxlength="191" value="{{ $search }}">
        </label>
        <datalist id="pipeline-suggestions"></datalist>
        <select class="form-control" name="stage" aria-label="Pipeline stage"><option value="">All stages</option>@foreach($stages as $stage)<option value="{{ $stage }}" @selected(($criteria['stage'] ?? '') === $stage)>{{ ucfirst($stage) }}</option>@endforeach</select>
        <select class="form-control" name="owner" aria-label="Owner"><option value="">All owners</option>@foreach($members as $member)<option value="{{ $member->id }}" @selected(($criteria['owner'] ?? '') == $member->id)>{{ $member->name }}</option>@endforeach</select>
        <input class="form-control" name="industry" placeholder="Industry" value="{{ $criteria['industry'] ?? '' }}" aria-label="Industry">
        <select class="form-control" name="status" aria-label="Subscription status"><option value="">All statuses</option>@foreach(['prospect','subscribed','unsubscribed'] as $status)<option value="{{ $status }}" @selected(($criteria['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
        <button class="btn btn-light" type="submit">Apply filters</button>
        <a class="btn btn-light" href="{{ route('sendportal.subscribers.crm.pipeline') }}">Clear filters</a>
    </form>
    <div class="wb-action-group">
        @include('lead-crm.view-switch')
        <div class="pipeline-arrows" hidden>
            <button class="btn btn-light" type="button" aria-label="Previous stage" data-shift="-1"><i class="fas fa-chevron-left" aria-hidden="true"></i></button>
            <button class="btn btn-light" type="button" aria-label="Next stage" data-shift="1"><i class="fas fa-chevron-right" aria-hidden="true"></i></button>
        </div>
    </div>
</div>
<div class="lead-pipeline" id="lead-pipeline" role="region" aria-label="Sales stages" tabindex="0" data-fit-workspace>
    @foreach($columns as $stage=>$cards)
        <section class="lead-pipeline-column" data-stage="{{ $stage }}" aria-label="{{ ucfirst($stage) }} stage">
            <header>
                <h2 id="stage-{{ $stage }}">{{ ucfirst($stage) }}</h2>
                <span class="pipeline-count">{{ number_format($cards->total()) }}</span>
            </header>
            <div class="pipeline-stack" tabindex="0" role="region" aria-labelledby="stage-{{ $stage }}">
                @forelse($cards as $lead)
                    @include('lead-crm.partials.card')
                @empty
                    <p>{{ array_filter(\Illuminate\Support\Arr::only($criteria, ['search','stage','owner','industry','status']), fn ($value) => $value !== null && $value !== '') ? 'No matches' : 'No leads' }}</p>
                @endforelse
            </div>
            @if($cards->hasPages())
                <nav class="pipeline-pages wb-action-group" aria-label="{{ ucfirst($stage) }} pages">
                    @if(!$cards->onFirstPage())
                        <a class="btn btn-light" rel="prev" aria-label="Previous {{ $stage }} leads" href="{{ $cards->previousPageUrl() }}#stage-{{ $stage }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
                    @endif
                    <span>{{ $cards->currentPage() }} / {{ number_format($cards->lastPage()) }}</span>
                    @if($cards->hasMorePages())
                        <a class="btn btn-light" rel="next" aria-label="Next {{ $stage }} leads" href="{{ $cards->nextPageUrl() }}#stage-{{ $stage }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></a>
                    @endif
                </nav>
            @endif
        </section>
    @endforeach
</div>
@endsection
@push('js')
<script defer src="{{ asset('workbench/fit-workspace.js').'?v='.filemtime(public_path('workbench/fit-workspace.js')) }}"></script>
<script defer src="{{ asset('workbench/pipeline.js').'?v='.filemtime(public_path('workbench/pipeline.js')) }}"></script>
@endpush
