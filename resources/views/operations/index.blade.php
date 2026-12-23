@extends('sendportal::layouts.app')
@section('title', 'Sending control centre')
@section('heading', 'Sending control centre')
@section('content')
@php($base='sendportal.email_services.operations.')
<div class="wb-section-heading">
    <h2>{{ $settings?->paused ? 'Sending paused' : 'Delivery queue' }}</h2>
    <div class="wb-action-group">
        <a class="btn btn-light" href="{{ route('sendportal.campaigns.tools.active') }}">Sending now · {{ $sending }}</a>
        <form method="post" action="{{ route($base.($settings?->paused ? 'resume' : 'stop')) }}">
            @csrf
            <button class="btn {{ $settings?->paused ? 'btn-primary' : 'btn-danger' }}">{{ $settings?->paused ? 'Release emergency stop' : 'Stop workspace sending' }}</button>
        </form>
    </div>
</div>
@if($settings?->paused)
<p role="status">New submissions are paused. In-flight messages may finish. Releasing the stop lets eligible queued messages resume.</p>
@endif
<form class="wb-inline-actions my-3" method="post" action="{{ route($base.'frequency') }}">
    @csrf
    <label class="mb-0" for="cap">Emails per lead in 24 hours</label>
    <input type="number" class="form-control w-auto" name="cap" id="cap" min="1" max="500" value="{{ $settings?->daily_cap }}" placeholder="No default cap">
    <button class="btn btn-light">Save limit</button>
</form>
<nav class="nav nav-pills mb-3" aria-label="Delivery status">
    @foreach($states as $key=>$title)
    <a class="nav-link {{ $state===$key ? 'active' : '' }}" href="{{ route($base.'index',['state'=>$key]) }}">{{ $title }} · {{ number_format($counts[$key]??0) }}</a>
    @endforeach
</nav>
<div class="table-responsive">
<table class="table">
@if($state==='scheduled')
<thead><tr><th>Campaign</th><th>Subject</th><th>Scheduled for (UTC)</th></tr></thead>
<tbody>@forelse($items as $row)
<tr><td><a href="{{ route('sendportal.campaigns.status',$row->id) }}">{{ $row->name }}</a></td><td>{{ $row->subject }}</td><td>{{ $row->scheduled_at }}</td></tr>
@empty<tr><td colspan="3">No scheduled campaigns.</td></tr>@endforelse</tbody>
@else
<thead><tr><th>Recipient</th><th>Subject</th><th>Last event (UTC)</th><th>Details</th><th>Next check (UTC)</th><th>Actions</th></tr></thead>
<tbody>@forelse($items as $row)
<tr>
    <td>{{ $row->recipient_email }}</td><td>{{ $row->subject }}</td>
    <td>{{ $row->bounced_at ?? $row->delivered_at ?? $row->sent_at ?? $row->queued_at }}</td>
    <td>{{ $row->attempt ? 'SMTP outcome unknown. Confirm with the provider before reconciliation.' : ($row->hold ? ucfirst(str_replace('_',' ',$row->hold)) : ($row->reason ?? $states[$row->state])) }}</td>
    <td>{{ $row->retry_at }}</td>
    <td>
        @if($row->sent_at)
            <a href="{{ route('sendportal.messages.show',$row->id) }}" class="btn btn-light btn-sm">View email</a>
        @elseif(!$settings?->paused && !$row->attempt && !$row->hold && $row->retryable && $row->queued_at)
            <form method="post" action="{{ route($base.'retry',$row->id) }}">@csrf<button class="btn btn-light btn-sm">Queue retry</button></form>
        @endif
    </td>
</tr>
@empty<tr><td colspan="6">No messages in this view.</td></tr>@endforelse</tbody>
@endif
</table></div>
{{ $items->links() }}
@endsection
