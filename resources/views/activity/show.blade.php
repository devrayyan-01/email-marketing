@extends('sendportal::layouts.app')
@section('heading', 'Live activity')
@section('content')
<section id="workspace-activity" data-revision="{{ $counts['revision'] }}"
    data-channel="workspaces.{{ $workspace->id }}.users.{{ auth()->id() }}"
    data-snapshot="{{ route('activity.snapshot', $workspace) }}"
    data-key="{{ config('broadcasting.connections.reverb.key') }}" data-token="{{ csrf_token() }}">
    <div class="d-flex align-items-baseline justify-content-between mb-3">
        <h2 class="h5">{{ $workspace->name }}</h2>
        <span class="text-muted" role="status" id="activity-status">Connecting…</span>
    </div>
    <div class="row">
        @foreach ($labels as $key => $label)
            <div class="col-6 col-lg-3 mb-3"><div class="card h-100"><div class="card-body">
                <div class="text-muted">{{ $label }}</div>
                <strong class="h3" data-count="{{ $key }}">{{ number_format($counts[$key]) }}</strong>
            </div></div></div>
        @endforeach
    </div>
    <a class="btn btn-light" href="{{ route('activity.reports') }}">Campaign history and subscriber growth</a>
</section>
<script defer src="{{ asset('js/workspace-activity.js') }}"></script>
@endsection
