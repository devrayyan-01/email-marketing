@extends('sendportal::layouts.app')
@section('title', 'Analytics')
@section('heading', 'Analytics')

@section('content')
<div class="analytics-workspace" data-chart-destination id="workspace-activity" data-workspace="{{ $workspace->id }}" data-revision="{{ $counts['revision'] }}"
    data-channel="workspaces.{{ $workspace->id }}.users.{{ auth()->id() }}"
    data-snapshot="{{ route('activity.snapshot', $workspace) }}"
    data-analytics-snapshot="{{ route('activity.analytics-content', ['workspace' => $workspace->id, 'days' => $days, 'recipient' => $recipient]) }}"
    data-key="{{ config('broadcasting.connections.reverb.key') }}" data-token="{{ csrf_token() }}">
    <div class="analytics-heading">
        <div>
            <span class="analytics-eyebrow">{{ $workspace->name }} / Reports</span>
            <h2>Performance overview</h2>
        </div>
        <div class="analytics-heading-controls">
            <span class="analytics-live-badge"><span aria-hidden="true"></span><span id="activity-status" role="status">Connecting&hellip;</span></span>
        </div>
    </div>

    @include('activity.analytics-content')

    <section class="analytics-live-totals" aria-labelledby="analytics-totals-heading">
        <div class="analytics-live-heading"><div><h3 id="analytics-totals-heading">Workspace signals</h3><p>All time</p></div></div>
        <div class="analytics-signal-groups">
            @php
                $signalGroups = [
                    ['Audience', 'fa-user-friends', 'contacts', ['contacts', 'optouts']],
                    ['Campaign flow', 'fa-paper-plane', 'campaigns', ['campaigns', 'queued', 'sending']],
                    ['Delivery and response', 'fa-inbox', 'messages', ['submitted', 'delivered', 'bounces', 'complaints', 'replies']],
                ];
                $targets = [
                    'contacts' => route('sendportal.subscribers.index'),
                    'optouts' => route('activity.records', ['metric' => 'unsubscribed', 'all' => 1]),
                    'replies' => route('replies.index'),
                    'campaigns' => route('sendportal.campaigns.index', ['days' => 'all']),
                ];
                foreach (['queued' => 2, 'sending' => 3] as $key => $status) {
                    $targets[$key] = route('sendportal.campaigns.index', ['status' => $status, 'days' => 'all']);
                }
                foreach (['submitted' => 'sent', 'delivered' => 'delivered', 'bounces' => 'bounced', 'complaints' => 'complained'] as $key => $metric) {
                    $targets[$key] = route('activity.records', ['metric' => $metric, 'all' => 1]);
                }
            @endphp
            @foreach($signalGroups as [$group, $icon, $population, $keys])
                <section class="analytics-signal-group" aria-label="{{ $group }}">
                    <h4><i class="fas {{ $icon }}" aria-hidden="true"></i>{{ $group }}</h4>
                    @foreach($keys as $key)
                        @php
                            // Replies are inbound events. A single email can receive several.
                            $base = $key === 'replies' ? 'replies' : $population;
                            $total = $counts[$base];
                            $count = $counts[$key];
                            $pageSize = 32;
                        @endphp
                        <div class="analytics-signal-row" data-signal="{{ $key }}" data-base="{{ $base }}" data-total="{{ $total }}" data-filled="{{ $count }}" data-page-size="{{ $pageSize }}">
                            <a class="analytics-signal-link" href="{{ $targets[$key] }}">
                                <span class="analytics-signal-label"><span>{{ $labels[$key] }}</span><strong><span data-count="{{ $key }}">{{ number_format($count) }}</span>@if ($base !== $key)<small> / <span data-signal-total>{{ number_format($total) }}</span></small>@endif</strong></span>
                                <span class="analytics-unit-track" data-meter="{{ $key }}" aria-hidden="true">@for ($i = 0; $i < min($pageSize, $total); $i++)<i @class(['filled' => $i < $count])></i>@endfor</span>
                            </a>
                            <div class="analytics-unit-pages" @if($total <= $pageSize) hidden @endif>
                                <button type="button" data-step="-1" aria-label="Previous {{ $labels[$key] }} dashes" disabled>&lsaquo;</button>
                                <span data-unit-range aria-live="polite">1&ndash;{{ min($pageSize, $total) }}</span>
                                <button type="button" data-step="1" aria-label="Next {{ $labels[$key] }} dashes">&rsaquo;</button>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endforeach
        </div>
    </section>
</div>
@endsection

@push('css')<link rel="stylesheet" href="{{ asset('workbench/analytics.css') }}">@endpush
