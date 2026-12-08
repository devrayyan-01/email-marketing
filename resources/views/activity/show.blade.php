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
        <div class="analytics-live-heading"><div><span class="analytics-panel-kicker">Live snapshot</span><h3 id="analytics-totals-heading">Workspace signals</h3><p>All-time counts across the current workspace</p></div></div>
        <div class="analytics-signal-groups">
            @php $audienceMax = max(1, (int) $counts['contacts'], (int) $counts['optouts']); @endphp
            <section class="analytics-signal-group" aria-labelledby="analytics-audience-signals"><h4 id="analytics-audience-signals">Audience</h4><p>Relative count within audience</p>
                @foreach(['contacts','optouts'] as $key)
                    <a class="analytics-signal-row" href="{{ route('sendportal.subscribers.index') }}"><span class="analytics-signal-label"><span>{{ $labels[$key] }}</span><strong data-count="{{ $key }}">{{ number_format($counts[$key]) }}</strong></span><span class="analytics-signal-track" aria-hidden="true"><span data-meter="{{ $key }}" style="width:{{ (int) $counts[$key] / $audienceMax * 100 }}%"></span></span></a>
                @endforeach
            </section>
            @php $campaignMax = max(1, (int) $counts['campaigns'], (int) $counts['queued'], (int) $counts['sending']); @endphp
            <section class="analytics-signal-group" aria-labelledby="analytics-campaign-signals"><h4 id="analytics-campaign-signals">Campaign flow</h4><p>Relative count within campaign flow</p>
                @foreach(['campaigns','queued','sending'] as $key)
                    @php $target = $key === 'campaigns' ? route('sendportal.campaigns.index', ['days' => 'all']) : route('sendportal.campaigns.index', ['status' => $key === 'queued' ? 2 : 3, 'days' => 'all']); @endphp
                    <a class="analytics-signal-row" href="{{ $target }}"><span class="analytics-signal-label"><span>{{ $labels[$key] }}</span><strong data-count="{{ $key }}">{{ number_format($counts[$key]) }}</strong></span><span class="analytics-signal-track" aria-hidden="true"><span data-meter="{{ $key }}" style="width:{{ (int) $counts[$key] / $campaignMax * 100 }}%"></span></span></a>
                @endforeach
            </section>
            @php $deliveryMax = max(1, ...array_map(fn ($key) => (int) $counts[$key], ['submitted','delivered','bounces','complaints','replies'])); @endphp
            <section class="analytics-signal-group" aria-labelledby="analytics-delivery-signals"><h4 id="analytics-delivery-signals">Delivery and response</h4><p>Relative count within delivery and response</p>
                @foreach(['submitted','delivered','bounces','complaints','replies'] as $key)
                    <a class="analytics-signal-row" href="{{ $key === 'replies' ? route('replies.index') : route('sendportal.messages.index') }}"><span class="analytics-signal-label"><span>{{ $labels[$key] }}</span><strong data-count="{{ $key }}">{{ number_format($counts[$key]) }}</strong></span><span class="analytics-signal-track" aria-hidden="true"><span data-meter="{{ $key }}" style="width:{{ (int) $counts[$key] / $deliveryMax * 100 }}%"></span></span></a>
                @endforeach
            </section>
        </div>
    </section>
    <a class="analytics-history-link" href="{{ route('activity.reports') }}">Campaign history and subscriber growth <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
</div>
@endsection

@push('css')<link rel="stylesheet" href="{{ asset('workbench/analytics.css') }}">@endpush
