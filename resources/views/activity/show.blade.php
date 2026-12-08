@extends('sendportal::layouts.app')
@section('title', 'Analytics')
@section('heading', 'Analytics')

@section('content')
<div class="analytics-workspace" id="workspace-activity" data-workspace="{{ $workspace->id }}" data-revision="{{ $counts['revision'] }}"
    data-channel="workspaces.{{ $workspace->id }}.users.{{ auth()->id() }}"
    data-snapshot="{{ route('activity.snapshot', $workspace) }}"
    data-analytics-snapshot="{{ route('activity.analytics-content', ['workspace' => $workspace->id, 'days' => $days]) }}"
    data-key="{{ config('broadcasting.connections.reverb.key') }}" data-token="{{ csrf_token() }}">
    <div class="analytics-heading">
        <div>
            <span class="analytics-eyebrow">{{ $workspace->name }} / Reports</span>
            <h2>Performance overview</h2>
            <p>Campaigns, audience, and forms in one place.</p>
        </div>
        <div class="analytics-heading-controls">
            <span class="analytics-live-badge"><span aria-hidden="true"></span><span id="activity-status" role="status">Connecting&hellip;</span></span>
            <form class="analytics-period-form" action="{{ route('activity.show') }}" method="get">
                <label for="analytics-days">Date range</label>
                <select id="analytics-days" name="days">
                    @foreach ([7, 30, 90] as $choice)<option value="{{ $choice }}" @selected((int) $days === $choice)>Last {{ $choice }} days</option>@endforeach
                </select>
                <button type="submit">Apply</button>
            </form>
        </div>
    </div>

    @include('activity.analytics-content')

    <section class="analytics-live-totals" aria-labelledby="analytics-totals-heading">
        <h3 id="analytics-totals-heading" class="analytics-data-title">Live workspace totals (all time)</h3>
        <div class="analytics-live-grid">
            @foreach ($labels as $key => $label)
                <div><span>{{ $label }}</span><strong data-count="{{ $key }}">{{ number_format($counts[$key]) }}</strong></div>
            @endforeach
        </div>
    </section>
    <a class="analytics-history-link" href="{{ route('activity.reports') }}">Campaign history and subscriber growth <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
</div>
<script defer src="{{ asset('js/workspace-activity.js') }}"></script>
@endsection

@push('css')<link rel="stylesheet" href="{{ asset('workbench/analytics.css') }}">@endpush
