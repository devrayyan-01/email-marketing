@extends('sendportal::layouts.app')
@section('title', 'Outreach')
@section('heading', 'Outreach')
@section('content')
    @php
        $status = request()->query('status');
        $status = in_array($status, ['active', 'paused'], true) ? $status : 'all';
        $visibleSequences = $status === 'all' ? $sequences : $sequences->where('active', $status === 'active');
    @endphp
<div class="wb-list-page">
    <section class="wb-list-section" id="outreach-senders">
        <header class="wb-section-heading"><h2>Sender profiles</h2><div class="wb-action-group">
            @if($senders->isNotEmpty() && $campaigns->isNotEmpty())<a class="btn btn-light wb-form-launch" href="#outreach-campaign-senders" data-form-title="Assign a campaign sender" aria-haspopup="dialog">Assign campaign sender</a>@endif
            <a class="btn btn-primary wb-form-launch" href="#sender-create" data-form-title="Add sender profile" aria-haspopup="dialog">Add sender profile</a>
        </div></header>
        <div class="wb-records" tabindex="0" aria-label="Sender profiles">
            <table class="table" @if($senders->isEmpty()) data-detail-summary @endif>
                <thead><tr><th>Sender</th><th>From email</th><th>Reply to</th><th>Domain</th><th>DNS verification</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($senders as $sender)
                    <tr><th scope="row">{{ $sender->name }}</th><td>{{ $sender->email }}</td><td>{{ $sender->reply_to }}</td><td>{{ $sender->domain }}</td>
                        <td>SPF {{ $sender->spf_status }} &middot; DKIM {{ $sender->dkim_status }} &middot; DMARC {{ $sender->dmarc_status }}
                            @if($sender->dns_checked_at)<small class="d-block">Checked {{ $sender->dns_checked_at }} UTC</small>@endif
                            @if($sender->dns_error)<small class="d-block text-danger">{{ $sender->dns_error }}</small>@endif</td>
                        <td><form method="post" action="{{ route('outreach.senders.check-dns', $sender->id) }}">@csrf<button class="btn btn-sm btn-light">Check DNS</button></form></td></tr>
                @empty
                    <tr><th scope="row">Alex Morgan <small class="wb-demo-label">Demo</small></th><td>alex@example.test</td><td>hello@example.test</td><td>example.test</td><td>Unchecked</td><td><a class="btn btn-sm btn-light wb-form-launch" aria-haspopup="dialog" href="#sender-example" data-form-title="Example sender">View sender</a></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <section class="wb-list-section" id="outreach-sequences">
        <header class="wb-section-heading"><h2>Follow-up sequences</h2>
            <div class="wb-action-group">
                @if($sequences->isNotEmpty())
                    <details class="wb-filter-menu wb-menu"><summary><i class="fas fa-filter" aria-hidden="true"></i> Filters</summary><nav aria-label="Filter follow-up sequences" class="wb-filter-body">
                        @foreach(['all'=>'All', 'active'=>'Active', 'paused'=>'Paused'] as $value=>$label)
                            <a class="btn btn-sm btn-light" href="{{ route('outreach.index', $value === 'all' ? [] : ['status'=>$value]) }}#outreach-sequences" @if($value === $status) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    </nav></details>
                @endif
                <a class="btn btn-primary wb-form-launch" href="#sequence-create" data-form-title="Create sequence" aria-haspopup="dialog">Create sequence</a>
            </div>
        </header>
        <div class="wb-records" tabindex="0" aria-label="Follow-up sequences"><table class="table" data-detail-summary>
            <thead><tr><th>Sequence</th><th>Status</th><th>Steps</th><th>Enrollments</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($visibleSequences as $sequence)
                <tr><th scope="row">{{ $sequence->name }}</th><td>@include('outreach.status',['hasSteps'=>$steps->get($sequence->id,collect())->isNotEmpty()])</td>
                    <td>@forelse($steps->get($sequence->id, collect()) as $step)<span class="d-block">{{ $loop->iteration }}. {{ $step->campaign_name }} &middot; {{ $step->delay_hours }} h</span>@empty 0 @endforelse</td>
                    <td>{{ number_format($enrollments->get($sequence->id, collect())->sum('total')) }}</td>
                    <td><div class="wb-inline-actions"><a class="btn btn-sm btn-light" href="{{ route('outreach.sequences.show', $sequence->id) }}">Open sequence</a>
</div></td></tr>
            @empty
                @if($sequences->isEmpty())
                    <tr><th scope="row">Product introduction <small class="wb-demo-label">Demo</small></th><td>Paused</td><td>Introduction &rarr; Follow-up after 3 days</td><td>0</td><td><a class="btn btn-sm btn-light wb-form-launch" aria-haspopup="dialog" href="#sequence-example" data-form-title="Example sequence">View sequence</a></td></tr>
                @else
                    <tr><td colspan="5">No {{ $status }} sequences. <a class="btn btn-sm btn-light" href="{{ route('outreach.index') }}#outreach-sequences">Show all sequences</a></td></tr>
                @endif
            @endforelse
            </tbody></table>
        </div>
    </section>
    <section class="wb-list-section" id="outreach-feedback"><header class="wb-section-heading"><h2>Delivery and reply activity</h2>
        <span class="wb-usage">Shared sends today <strong>{{ number_format($dailySent) }} / {{ number_format($dailyLimit) }}</strong></span></header>
        <div class="wb-records" tabindex="0" aria-label="Recent delivery feedback">
            <table class="table" @if($recentEvents->isEmpty()) data-detail-summary @endif>
                                <thead><tr><th>Event</th><th>Recipient</th><th>Received (UTC)</th><th>Actions</th></tr></thead>
                                <tbody>@forelse ($recentEvents as $event)
                                    <tr><th scope="row">{{ ucfirst($event->event_type) }}</th><td>{{ $event->recipient_email }}</td><td>{{ $event->occurred_at }}</td><td><a class="btn btn-sm btn-light" href="{{ $event->event_type === 'reply' ? route('replies.show', $event->id) : route('sendportal.messages.show', $event->message_id) }}">{{ $event->event_type === 'reply' ? 'View reply' : 'View message' }}</a></td></tr>
                                @empty
                                    <tr><th scope="row">Reply <small class="wb-demo-label">Demo</small></th><td>alex@example.test</td><td>10 Jun 2026, 14:30</td><td><a class="btn btn-sm btn-light" href="{{ route('replies.example') }}">View reply</a></td></tr>
                                @endforelse</tbody>
                            </table>
        </div>
    </section>
</div>
<details id="sender-create" data-form-section class="wb-disclosure" @if($senders->isEmpty() || $errors->hasAny(['reply_to', 'dkim_selector', 'email'])) open @endif>
<summary>Add sender profile</summary>
<form method="post" action="{{ route('outreach.senders.store') }}">@csrf
    <div class="form-group"><label for="sender-name">From name</label><input id="sender-name" class="form-control" name="name" required maxlength="120" value="{{ old('name') }}"></div>
    <div class="form-group"><label for="sender-email">From email</label><input id="sender-email" type="email" class="form-control" name="email" required value="{{ old('email') }}"></div>
    <div class="form-group"><label for="sender-reply">Reply-to mailbox</label><input id="sender-reply" type="email" class="form-control" name="reply_to" required value="{{ old('reply_to') }}"></div>
    <div class="form-group"><label for="dkim-selector">DKIM selector</label><input id="dkim-selector" class="form-control" name="dkim_selector" value="{{ old('dkim_selector') }}" placeholder="selector1"><small class="form-text text-muted">Your provider's selector, before ._domainkey.</small></div>
    <button class="btn btn-primary" type="submit">Save sender profile</button>
</form>
</details>

<details data-form-section class="wb-disclosure" id="outreach-campaign-senders" @if($errors->has('sender_id')) open @endif>
<summary>Assign a campaign sender</summary>
<form class="form-inline mb-3" method="post" action="{{ route('outreach.campaign-senders.store') }}">@csrf
    <label for="bind-campaign" class="mr-2">Campaign</label><select id="bind-campaign" class="form-control mr-2" name="campaign_id" required><option value="">Campaign</option>@foreach ($campaigns as $campaign)<option value="{{ $campaign->id }}">{{ $campaign->name }}@if ($campaignSenders->has($campaign->id)) · bound @endif</option>@endforeach</select>
    <label for="bind-sender" class="mr-2">Sender profile</label><select id="bind-sender" class="form-control mr-2" name="sender_id" required><option value="">Sender profile</option>@foreach ($senders as $sender)<option value="{{ $sender->id }}">{{ $sender->email }}</option>@endforeach</select>
    <button class="btn btn-outline-primary" type="submit">Assign sender</button>
</form>
</details>

<details id="sequence-create" data-form-section class="wb-disclosure" @if($sequences->isEmpty() || $errors->has('name')) open @endif>
<summary>Create sequence</summary>
<form class="form-inline mb-3" method="post" action="{{ route('outreach.sequences.store') }}">@csrf
    <label class="mr-2" for="sequence-name">Sequence name</label><input id="sequence-name" name="name" class="form-control mr-2" placeholder="Agency introduction" required maxlength="120">
    <button class="btn btn-primary" type="submit">Create sequence</button>
</form>
</details>

@if($senders->isEmpty())
<details id="sender-example" data-form-section><summary>Example sender</summary>
    <dl><dt>From</dt><dd>Alex Morgan &lt;alex@example.test&gt;</dd><dt>Reply to</dt><dd>hello@example.test</dd><dt>Domain</dt><dd>example.test</dd></dl>
</details>
@endif
@if($sequences->isEmpty())
<details id="sequence-example" data-form-section><summary>Example sequence</summary>
    <ol><li>Product introduction &middot; On enrollment</li><li>Product follow-up &middot; 3 days later</li></ol>
</details>
@endif
@endsection
