@extends('sendportal::layouts.app')
@section('title', 'Mailboxes')
@section('heading', 'Mailboxes')
@section('content')
<div class="wb-list-page">
    <section class="wb-list-section">
        <header class="wb-section-heading"><h2>Mailbox connections</h2></header>
        @if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
        <div class="wb-records" tabindex="0" aria-label="Mailbox connections">
            <table class="table">
                <thead><tr><th>Mailbox</th><th>Provider</th><th>Sending limits</th><th>Status</th><th>Offline checks</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse ($mailboxes as $mailbox)
                    <tr>
                        <th scope="row">{{ $mailbox->label }}<small class="d-block text-muted">{{ $mailbox->address }}</small></th>
                        <td>{{ $providers[$mailbox->provider] ?? $mailbox->provider }}<small class="d-block text-muted">SMTP #{{ $mailbox->email_service_id }}</small></td>
                        <td>{{ $limits[$mailbox->id]['daily'] }}/day &middot; {{ $limits[$mailbox->id]['minute'] }}/min
                            <details><summary>Limits</summary>Maximum {{ $mailbox->daily_limit }}/day and {{ $mailbox->minute_limit }}/min. Ramp started {{ $mailbox->ramp_started_at }}.</details>
                        </td>
                        <td>
                            <span class="badge {{ $mailbox->pause_reason ? 'badge-warning' : '' }}">{{ $mailbox->pause_reason ? 'Paused' : 'Unverified' }}</span>
                            @if($mailbox->pause_reason)
                                <small class="d-block">{{ match($mailbox->pause_reason) {
                                    'feedback_threshold'=>'Review bounces and complaints before resuming',
                                    'credential_expired'=>'Update the expired credential before resuming',
                                    default=>'Paused by an operator'
                                } }}</small>
                            @endif
                        </td>
                        <td><details>
                            <summary>View checks</summary>
                            @foreach(['smtp'=>'SMTP','imap'=>'IMAP','oauth'=>'OAuth','renewal'=>'Renewal','dns'=>'Recorded DNS','expiry'=>'Credential'] as $key=>$name)
                                <div>{{ $name }} &middot; {{ str_replace('_',' ',$readiness[$mailbox->id][$key]) }}</div>
                            @endforeach
                            <div>Expires &middot; {{ $mailbox->credential_expires_at ?? 'Not recorded' }}</div>
                            <small>Connection and DNS unverified.</small>
                        </details></td>
                        <td><form method="post" action="{{ route($mailbox->pause_reason ? 'mailboxes.resume' : 'mailboxes.pause', $mailbox->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-light">{{ $mailbox->pause_reason ? 'Clear pause' : 'Pause' }}</button>
                        </form></td>
                    </tr>
                @empty
                    <tr><td colspan="6">No mailboxes saved yet. Choose Add mailbox in the sidebar.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $mailboxes->links() }}
    </section>
</div>
@endsection
