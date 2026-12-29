@extends('sendportal::layouts.app')
@section('title', 'Add mailbox')
@section('heading', 'Add mailbox')
@section('content')
<div class="wb-list-page">
    <section class="wb-list-section">
        <header class="wb-section-heading"><h2>Provider settings</h2></header>
        @if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
        @if($services->isEmpty())
            <p class="alert alert-warning">Create an SMTP service under All services before saving a mailbox.</p>
        @endif
        <p class="text-muted">Saving doesn't enable delivery. Warm-up starts at 25%, reaches 50% after 7 active sending days and 100% after 14.</p>
        <form class="wb-page-fields" method="post" action="{{ route('mailboxes.store') }}">@csrf
            <div class="form-group">
                <label for="provider">Provider</label>
                <select id="provider" name="provider" class="form-control" required aria-describedby="provider-settings">
                    @foreach ($providers as $key => $name)
                        <option value="{{ $key }}" @selected(old('provider', 'custom') === $key)>{{ $name }}</option>
                    @endforeach
                </select>
                <small class="form-text text-muted" id="provider-settings" aria-live="polite" hidden></small>
            </div>
            <div class="form-group"><label for="email_service_id">Workspace SMTP service</label><select id="email_service_id" name="email_service_id" class="form-control" required><option value="">Select a configured service</option>@foreach ($services as $service)<option value="{{ $service->id }}" @selected(old('email_service_id') == $service->id)>{{ $service->name }}</option>@endforeach</select></div>
            <div class="form-group"><label for="address">Sender address</label><input id="address" name="address" type="email" class="form-control" value="{{ old('address') }}" required></div>
            <div class="form-group"><label for="label">Label</label><input id="label" name="label" class="form-control" value="{{ old('label') }}" required maxlength="120"></div>
            <div class="form-group"><label for="daily_limit">Daily limit</label><input id="daily_limit" name="daily_limit" type="number" min="1" max="100000" class="form-control" value="{{ old('daily_limit', 100) }}" required></div>
            <div class="form-group"><label for="minute_limit">Per minute limit</label><input id="minute_limit" name="minute_limit" type="number" min="1" max="1000" class="form-control" value="{{ old('minute_limit', 5) }}" required></div>
            <div class="form-group"><label for="credential_expires_at">Credential expiry (if known)</label><input id="credential_expires_at" name="credential_expires_at" type="datetime-local" class="form-control" value="{{ old('credential_expires_at') }}"></div>
            <div class="form-group"><label for="imap_host">IMAP host (optional, settings record only)</label><input id="imap_host" name="imap_host" class="form-control" value="{{ old('imap_host') }}"></div>
            <div class="form-group"><label for="imap_port">IMAP TLS port (optional)</label><input id="imap_port" name="imap_port" type="number" min="1" max="65535" class="form-control" value="{{ old('imap_port', 993) }}"></div>
            <div class="form-group"><label for="oauth_profile">Existing operator OAuth profile name (optional, no token)</label><input id="oauth_profile" name="oauth_profile" class="form-control" value="{{ old('oauth_profile') }}"></div>
            <div class="wb-field-wide wb-inline-actions">
                <a class="btn btn-light" href="{{ route('mailboxes.index') }}">Back to mailboxes</a>
                <button class="btn btn-primary" type="submit">Save mailbox settings</button>
            </div>
        </form>
    </section>
</div>
@endsection
@push('js')
<script>
(() => {
    const provider = document.querySelector('#provider');
    const host = document.querySelector('#imap_host');
    const hint = document.querySelector('#provider-settings');
    // Suggestions only. The selected SMTP service is configured separately.
    const presets = {
        gmail: ['imap.gmail.com', 'smtp.gmail.com:587 with STARTTLS. Use an authorized OAuth profile or an allowed app password.'],
        microsoft: ['outlook.office365.com', 'smtp.office365.com:587 with STARTTLS. Check SMTP AUTH and delegated OAuth access.'],
        hostinger: ['imap.hostinger.com', 'smtp.hostinger.com:465 with SMTPS. Use your full mailbox address.'],
        titan: ['imap.titan.email', 'smtp.titan.email:465 with SMTPS. Enable third-party app access.'],
        ses: ['', 'Use the regional Amazon SES SMTP endpoint on port 587 with STARTTLS and regional SMTP credentials.'],
        sendgrid: ['', 'smtp.sendgrid.net:587 with STARTTLS. Use the username apikey and a mail sending key.'],
        mailgun: ['', 'Use the SMTP host for your Mailgun region, such as smtp.mailgun.org or smtp.eu.mailgun.org, on port 587 with STARTTLS.'],
        brevo: ['', 'smtp-relay.brevo.com:587 with STARTTLS. Use the SMTP login and SMTP key.'],
        postmark: ['', 'smtp-broadcasts.postmarkapp.com:587 with STARTTLS for broadcasts. Use a separate transactional service for account mail.'],
    };
    let suggested = '';
    function update() {
        const [next, instructions] = presets[provider.value] || ['', ''];
        if (!host.value || host.value === suggested) host.value = next;
        suggested = next;
        hint.hidden = !instructions;
        hint.textContent = instructions;
    }
    provider.addEventListener('change', update);
    update();
})();
</script>
@endpush
