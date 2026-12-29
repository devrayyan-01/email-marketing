@extends('sendportal::layouts.app')
@section('title', isset($campaign) ? 'Campaign controls' : 'Sending control centre')
@section('heading', isset($campaign) ? 'Campaign controls' : 'Sending control centre')
@section('content')
@php
    $scoped = isset($campaign);
    $base = 'sendportal.email_services.operations.';
    $control = 'sendportal.campaigns.controls.';
@endphp
<div class="wb-operations">
@if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
@if($scoped)
    <div class="wb-section-heading">
        <h2>{{ $campaign->name }}</h2>
        <div class="wb-action-group">
            <a class="btn btn-light" href="{{ route('sendportal.campaigns.status', $campaign->id) }}">Campaign details</a>
            <a class="btn btn-light" href="{{ route('sendportal.campaigns.reports.index', $campaign->id) }}">View report</a>
            <form method="post" action="{{ route($control.($pause ? 'resume' : 'pause'), $campaign->id) }}">
                @csrf
                <input type="hidden" name="workspace_id" value="{{ $campaign->workspace_id }}">
                <button class="btn {{ $pause ? 'btn-primary' : 'btn-light' }}">{{ $pause ? 'Resume campaign' : 'Pause campaign' }}</button>
            </form>
        </div>
    </div>
    <div class="wb-inline-actions mb-3" role="status">
        @include('sendportal::campaigns.partials.status')
        @if($pause)<span class="badge badge-warning">Sending paused</span>@endif
        @if($settings?->paused)<span class="badge badge-warning">Workspace stop active</span>@endif
        @if(!config('delivery.external'))<span class="text-muted">External sending off</span>@endif
        @if($campaign->scheduled_at)<span>Scheduled for {{ $campaign->scheduled_at }} UTC</span>@endif
    </div>
    @if($pause)<p>New submissions are on hold. Resuming keeps the original schedule and all sending limits.</p>@endif
@else
<div class="wb-section-heading">
    <h2>{{ $settings?->paused ? 'Sending paused' : 'Delivery queue' }}</h2>
    <div class="wb-action-group">
        <a class="btn btn-light" href="{{ route($base.'health') }}">System health</a>
        <a class="btn btn-light" href="{{ route($base.'audit') }}">Activity log</a>
        <a class="btn btn-light" href="{{ route('sendportal.campaigns.tools.active') }}">Sending now · {{ $sending }}</a>
        <form method="post" action="{{ route($base.($settings?->paused ? 'resume' : 'stop')) }}">
            @csrf
            <input type="hidden" name="workspace_id" value="{{ auth()->user()->currentWorkspaceId() }}">
            <button class="btn {{ $settings?->paused ? 'btn-primary' : 'btn-danger' }}">{{ $settings?->paused ? 'Release emergency stop' : 'Stop workspace sending' }}</button>
        </form>
    </div>
</div>
@if($settings?->paused)
<p role="status">New submissions are paused. In-flight messages may finish. Releasing the stop lets eligible queued messages resume.</p>
@endif
@include('workbench.delivery-mode')
<details class="wb-mailbox-panel mb-3" @if(request()->filled('mailbox') || session()->has('mailbox_changed') || $errors->any()) open @endif>
    <summary class="btn btn-light"><i class="fas fa-sliders-h" aria-hidden="true"></i> Mailbox controls</summary>
    @if($mailbox)
        <form class="wb-inline-actions my-3" method="get" action="{{ route($base.'index') }}">
            <input type="hidden" name="state" value="{{ $state }}">
            <label for="mailbox" class="mb-0">Mailbox</label>
            <select class="form-control" id="mailbox" name="mailbox">
                @foreach($mailboxes as $option)
                    <option value="{{ $option->id }}" @selected($option->id === $mailbox->id)>{{ $option->address }} · {{ $option->label }} · SMTP #{{ $option->email_service_id }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-light">Open mailbox</button>
        </form>
        <div class="wb-section-heading wb-mailbox-current">
            <div>
                <strong>{{ $mailbox->address }}</strong>
                @if($mailbox->pause_reason)<span class="badge badge-warning">Paused · {{ str_replace('_', ' ', $mailbox->pause_reason) }}</span>@endif
                @include('mailboxes.warmup')
            </div>
            @include('mailboxes.controls', ['inline' => true])
        </div>
        <div class="wb-limit-fields">@include('mailboxes.limits')</div>
    @endif
    <div class="wb-action-group mt-3">
        <a href="{{ route('mailboxes.index') }}" class="btn btn-light btn-sm">All mailboxes</a>
        <a href="{{ route('mailboxes.create') }}" class="btn btn-light btn-sm">Add mailbox</a>
        <a href="{{ route('mailboxes.domains') }}" class="btn btn-light btn-sm">Sending domains</a>
    </div>
</details>
<form class="wb-inline-actions my-3" method="post" action="{{ route($base.'frequency') }}">
    @csrf
    <input type="hidden" name="workspace_id" value="{{ auth()->user()->currentWorkspaceId() }}">
    <label class="mb-0" for="cap">Workspace limit per lead in 24 hours</label>
    <input type="number" class="form-control" name="cap" id="cap" min="1" max="500" value="{{ $settings?->daily_cap }}" placeholder="No default cap">
    <button class="btn btn-light">Save limit</button>
</form>
@endif
@if(isset($sender))
    <div class="wb-inline-actions mb-3">
        <strong>Messages from {{ $sender->address }}</strong>
        <a class="btn btn-light btn-sm" href="{{ route($base.'index', ['state'=>$state]) }}">All senders</a>
    </div>
@endif
<nav class="wb-view-switch wb-delivery-states mb-3" aria-label="Delivery status">
    @foreach($states as $key=>$title)
    <a @if($state === $key) aria-current="page" @endif href="{{ $scoped ? route($control.'index', ['id'=>$campaign->id, 'state'=>$key]) : route($base.'index',['state'=>$key,'mailbox'=>$sender?->id]) }}">{{ $title }} · {{ number_format($counts[$key]??0) }}</a>
    @endforeach
</nav>
<div class="table-responsive">
<table class="table">
@if($state==='scheduled')
<thead><tr><th>Campaign</th><th>Subject</th><th>Scheduled for (UTC)</th>@unless($scoped)<th>Actions</th>@endunless</tr></thead>
<tbody>@forelse($items as $row)
<tr><td><a href="{{ route('sendportal.campaigns.status',$row->id) }}">{{ $row->name }}</a></td><td>{{ $row->subject }}</td><td>{{ $row->scheduled_at }}</td>
    @unless($scoped)<td><a class="btn btn-light btn-sm" href="{{ route($control.'index', $row->id) }}">Controls</a></td>@endunless
</tr>
@empty<tr><td colspan="{{ $scoped ? 3 : 4 }}">No scheduled campaigns.</td></tr>@endforelse</tbody>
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
        @elseif(!$scoped && !$settings?->paused && !$row->attempt && !$row->hold && $row->retryable && $row->queued_at)
            <form method="post" action="{{ route($base.'retry',$row->id) }}">@csrf<button class="btn btn-light btn-sm">Queue retry</button></form>
        @endif
    </td>
</tr>
@empty<tr><td colspan="6">No messages in this view.</td></tr>@endforelse</tbody>
@endif
</table></div>
{{ $items->links() }}
</div>
@endsection
