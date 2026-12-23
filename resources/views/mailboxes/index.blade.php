@extends('sendportal::layouts.app')
@section('title', 'Mailboxes & providers')
@section('heading', 'Mailboxes & providers')

@section('content')
<div class="wb-list-page">
    <header class="wb-section-heading"><h2>Provider settings</h2>
        <a class="btn btn-light" href="{{ route('mailboxes.domains') }}">Sending domains</a>
    </header>
    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if ($errors->any()) <div class="alert alert-danger"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif

    <div class="card mb-4"><div class="card-body">
        <h2 class="h4">Set up a mailbox</h2>
        <ol><li>Choose your provider.</li><li>Configure credentials in an existing workspace SMTP service, subject to the server allowlist.</li><li>Save this mailbox's address and conservative limits. Volume begins at 25% for seven days, 50% for the next seven, then reaches the saved limit.</li><li>Verify authentication, DNS, inbound replies and provider delivery outside this page before enabling external delivery.</li></ol>
        <form method="post" action="{{ route('mailboxes.store') }}">@csrf
            <div class="form-group"><label for="provider">Provider</label><select id="provider" name="provider" class="form-control" required>@foreach ($providers as $key => $name)<option value="{{ $key }}" @selected(old('provider') === $key)>{{ $name }}</option>@endforeach</select></div>
            <div class="form-group"><label for="email_service_id">Workspace SMTP service</label><select id="email_service_id" name="email_service_id" class="form-control" required><option value="">Select a configured service</option>@foreach ($services as $service)<option value="{{ $service->id }}" @selected(old('email_service_id') == $service->id)>{{ $service->name }}</option>@endforeach</select></div>
            <div class="form-group"><label for="address">Sender address</label><input id="address" name="address" type="email" class="form-control" value="{{ old('address') }}" required></div>
            <div class="form-group"><label for="label">Label</label><input id="label" name="label" class="form-control" value="{{ old('label') }}" required maxlength="120"></div>
            <div class="form-group"><label for="daily_limit">Daily limit</label><input id="daily_limit" name="daily_limit" type="number" min="1" max="100000" class="form-control" value="{{ old('daily_limit', 100) }}" required></div>
            <div class="form-group"><label for="minute_limit">Per minute limit</label><input id="minute_limit" name="minute_limit" type="number" min="1" max="1000" class="form-control" value="{{ old('minute_limit', 5) }}" required></div>
            <div class="form-group"><label for="credential_expires_at">Credential expiry (if known)</label><input id="credential_expires_at" name="credential_expires_at" type="datetime-local" class="form-control" value="{{ old('credential_expires_at') }}"></div>
            <div class="form-group"><label for="imap_host">IMAP host (optional, settings record only)</label><input id="imap_host" name="imap_host" class="form-control" value="{{ old('imap_host') }}"></div>
            <div class="form-group"><label for="imap_port">IMAP TLS port (optional)</label><input id="imap_port" name="imap_port" type="number" min="1" max="65535" class="form-control" value="{{ old('imap_port', 993) }}"></div>
            <div class="form-group"><label for="oauth_profile">Existing operator OAuth profile name (optional, no token)</label><input id="oauth_profile" name="oauth_profile" class="form-control" value="{{ old('oauth_profile') }}"></div>
            <button class="btn btn-primary" type="submit">Save mailbox settings</button>
        </form>
    </div></div>

    <h2 class="h4">Connections</h2>
    @forelse ($mailboxes as $mailbox)
        <div class="card mb-3"><div class="card-body">
            <h3 class="h5">{{ $mailbox->label }} <small>{{ $mailbox->address }}</small></h3>
            <p>{{ $providers[$mailbox->provider] ?? $mailbox->provider }} · SMTP service #{{ $mailbox->email_service_id }} · ceiling {{ $mailbox->daily_limit }}/day · {{ $mailbox->minute_limit }}/minute; gradual increase from {{ $mailbox->ramp_started_at }}</p>
            <p>Current limit: {{ $limits[$mailbox->id]['daily'] }} per day, {{ $limits[$mailbox->id]['minute'] }} per minute. Connection: unverified. Credential expiry: {{ $mailbox->credential_expires_at ?? 'not recorded' }}.</p>
            @if ($mailbox->pause_reason)
                <div class="alert alert-warning" role="alert">Delivery paused: {{ match($mailbox->pause_reason) { 'feedback_threshold' => 'frequent bounces or complaints; review provider feedback before resuming', 'credential_expired' => 'credential expired; update it before resuming', default => 'paused by an operator' } }}.</div>
            @else
                <p>Delivery remains subject to workspace and server controls.</p>
            @endif
            <p>Offline checks — SMTP: {{ $readiness[$mailbox->id]['smtp'] }}; IMAP: {{ $readiness[$mailbox->id]['imap'] }}; OAuth: {{ $readiness[$mailbox->id]['oauth'] }}; renewal health: {{ str_replace('_', ' ', $readiness[$mailbox->id]['renewal']) }}; recorded DNS: {{ $readiness[$mailbox->id]['dns'] }}; credential: {{ $readiness[$mailbox->id]['expiry'] }}. No connection or DNS lookup was performed.</p>
            <form method="post" action="{{ route($mailbox->pause_reason ? 'mailboxes.resume' : 'mailboxes.pause', $mailbox->id) }}">@csrf<button type="submit" class="btn btn-secondary">{{ $mailbox->pause_reason ? 'Clear pause' : 'Pause' }}</button></form>
        </div></div>
    @empty
        <p>No mailboxes saved yet.</p>
    @endforelse
</div>
@endsection
