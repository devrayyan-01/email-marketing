@extends('sendportal::layouts.app')
@section('title', __('Campaign details'))
@section('heading', __('Campaign details'))

@section('content')
    <section class="wb-list-section" aria-labelledby="campaign-status-name">
        <header class="wb-section-heading">
            <h2 id="campaign-status-name">{{ $campaign->name }}</h2>
            <div class="wb-action-group">
                @if(\App\Http\Controllers\AutomationController::allowed(auth()->user()))
                    <a class="btn btn-light" href="{{ route('sendportal.campaigns.controls.index', $campaign->id) }}">Controls</a>
                @endif
                <a class="btn btn-light" href="{{ route('sendportal.campaigns.tools.testing', $campaign->id) }}">Testing centre</a>
                @if($campaign->draft)
                    <a class="btn btn-primary" href="{{ route('sendportal.campaigns.edit', $campaign->id) }}">Edit campaign</a>
                @else
                    <a class="btn btn-primary" href="{{ route('sendportal.campaigns.reports.index', $campaign->id) }}">View report</a>
                @endif
            </div>
        </header>
        <div class="wb-records" tabindex="0">
            <table class="table" aria-label="Campaign details">
                <thead><tr><th>Subject</th><th>From</th><th>Delivery status</th><th>Scheduled (UTC)</th><th>Submitted</th></tr></thead>
                <tbody><tr><td>{{ $campaign->subject ?: 'No subject' }}</td><td>{{ $campaign->from_email }}</td>
                    <td>@include('sendportal::campaigns.partials.status')</td><td>{{ $campaign->scheduled_at ?: 'Unscheduled' }}</td>
                    <td>{{ number_format($progress->submitted) }} of {{ number_format($progress->total) }}</td></tr></tbody>
            </table>
        </div>
    </section>
@endsection
