@extends('sendportal::layouts.app')

@section('heading', 'Outreach')
@section('content')
<div class="wb-outreach">
    <header class="wb-section-heading">
        <h2>Outreach overview</h2>
        <span class="wb-usage">Sent today <strong>{{ number_format($dailySent) }} / {{ number_format($dailyLimit) }}</strong></span>
    </header>

    @php
        $status = request()->query('status');
        $status = in_array($status, ['active', 'paused'], true) ? $status : 'all';
        $visibleSequences = $status === 'all' ? $sequences : $sequences->where('active', $status === 'active');
    @endphp

    <div class="wb-outreach-grid">
        <div>
            <div class="card mb-4" id="outreach-senders">
                <div class="card-header">Sender profiles</div>
                <div class="card-body">
                    <a class="btn btn-primary wb-form-launch" href="#sender-create" data-form-title="Add sender profile" aria-haspopup="dialog">Add sender profile</a>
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
                </div>
                <ul class="list-group list-group-flush wb-records" tabindex="0" aria-label="Sender profiles">@forelse ($senders as $sender)
                    <li class="list-group-item"><strong>{{ $sender->name }}</strong> &lt;{{ $sender->email }}&gt;<br>
                        <small>Reply-To: {{ $sender->reply_to }} · Domain: {{ $sender->domain }}</small><br>
                        <small>SPF TXT: {{ $sender->spf_status }} · DKIM TXT: {{ $sender->dkim_status }} · DMARC policy: {{ $sender->dmarc_status }}
                            @if ($sender->dns_checked_at) · Checked {{ $sender->dns_checked_at }} UTC @endif</small>
                        @if ($sender->dns_error)<br><small class="text-danger">{{ $sender->dns_error }}</small>@endif
                        <form class="mt-2" method="post" action="{{ route('outreach.senders.check-dns', $sender->id) }}">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">Check DNS records</button></form>
                    </li>
                @empty
                    <li class="list-group-item"><small class="wb-demo-label">Example sender &middot; Demo</small><strong class="d-block">Alex Morgan</strong><span>alex@example.test</span><small class="d-block">Reply to hello@example.test</small></li>
                @endforelse</ul>
            </div>
        </div>
        <div>
            <div class="card mb-4" id="outreach-sequences">
                <div class="card-header">Follow-up sequences</div>
                <div class="card-body">
                    <a class="btn btn-primary wb-form-launch" href="#outreach-campaign-senders" data-form-title="Assign a campaign sender" aria-haspopup="dialog">Assign a campaign sender</a>
                    <details data-form-section class="wb-disclosure" id="outreach-campaign-senders" @if($errors->has('sender_id')) open @endif>
                    <summary>Assign a campaign sender</summary>
                    <form class="form-inline mb-3" method="post" action="{{ route('outreach.campaign-senders.store') }}">@csrf
                        <label for="bind-campaign" class="mr-2">Campaign</label><select id="bind-campaign" class="form-control mr-2" name="campaign_id" required><option value="">Campaign</option>@foreach ($campaigns as $campaign)<option value="{{ $campaign->id }}">{{ $campaign->name }}@if ($campaignSenders->has($campaign->id)) · bound @endif</option>@endforeach</select>
                        <label for="bind-sender" class="mr-2">Sender profile</label><select id="bind-sender" class="form-control mr-2" name="sender_id" required><option value="">Sender profile</option>@foreach ($senders as $sender)<option value="{{ $sender->id }}">{{ $sender->email }}</option>@endforeach</select>
                        <button class="btn btn-outline-primary" type="submit">Assign sender</button>
                    </form>
                    </details>
                    <a class="btn btn-primary wb-form-launch" href="#sequence-create" data-form-title="Create sequence" aria-haspopup="dialog">Create sequence</a>
                    <details id="sequence-create" data-form-section class="wb-disclosure" @if($sequences->isEmpty() || $errors->has('name')) open @endif>
                    <summary>Create sequence</summary>
                    <form class="form-inline mb-3" method="post" action="{{ route('outreach.sequences.store') }}">@csrf
                        <label class="mr-2" for="sequence-name">Sequence name</label><input id="sequence-name" name="name" class="form-control mr-2" placeholder="Agency introduction" required maxlength="120">
                        <button class="btn btn-primary" type="submit">Create sequence</button>
                    </form>
                    </details>
                    @if($sequences->isNotEmpty())
                        <nav class="wb-filters" aria-label="Filter follow-up sequences">
                            @foreach(['all' => 'All', 'active' => 'Active', 'paused' => 'Paused'] as $value => $label)
                                <a href="{{ route('outreach.index', $value === 'all' ? [] : ['status' => $value]) }}" @if($value === $status) aria-current="page" @endif>{{ $label }}</a>
                            @endforeach
                        </nav>
                    @endif
                    @if($status !== 'all')
                        <a class="btn btn-light btn-sm mb-2" href="{{ route('outreach.index') }}">Show all sequences</a>
                    @endif
                    <div class="wb-records" tabindex="0" aria-label="Follow-up sequences">
                    @forelse ($visibleSequences as $sequence)
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2"><strong>{{ $sequence->name }}</strong>
                            <form method="post" action="{{ route($sequence->active ? 'outreach.sequences.pause' : 'outreach.sequences.activate', $sequence->id) }}">@csrf<button class="btn btn-sm {{ $sequence->active ? 'btn-outline-secondary' : 'btn-outline-primary' }}" type="submit">{{ $sequence->active ? 'Pause' : 'Activate' }}</button></form>
                        </div>
                        <strong class="d-block mb-2">Steps</strong>
                        <ol class="pl-3 mb-2">@forelse ($steps->get($sequence->id, collect()) as $step)<li>{{ $step->campaign_name }} <small class="text-muted">({{ $step->delay_hours }} hours after previous send)</small></li>@empty<li>@include('workbench.empty', ['message' => 'No steps yet.'])</li>@endforelse</ol>
                        <a class="btn btn-primary wb-form-launch" href="#sequence-steps-{{ $sequence->id }}" data-form-title="Add steps and enroll contacts" aria-haspopup="dialog">Add steps and enroll contacts</a>
                        <details id="sequence-steps-{{ $sequence->id }}" data-form-section class="wb-disclosure" @if($errors->any()) open @endif>
                        <summary>Add steps and enroll contacts</summary>
                        <form class="form-inline mb-2" method="post" action="{{ route('outreach.steps.store', $sequence->id) }}">@csrf
                            <label class="mr-2" for="step-campaign-{{ $sequence->id }}">Campaign</label><select id="step-campaign-{{ $sequence->id }}" class="form-control form-control-sm mr-2" name="campaign_id" required><option value="">Campaign</option>@foreach ($campaigns as $campaign)<option value="{{ $campaign->id }}">{{ $campaign->name }}</option>@endforeach</select>
                            <label class="mr-2" for="step-delay-{{ $sequence->id }}">Delay (hours)</label><input id="step-delay-{{ $sequence->id }}" class="form-control form-control-sm mr-2" type="number" name="delay_hours" min="0" max="2160" value="24" aria-label="Delay hours" style="width: 7rem">
                            <button class="btn btn-sm btn-outline-primary" type="submit">Add step</button>
                        </form>
                        <form method="post" action="{{ route('outreach.enrollments.store', $sequence->id) }}" class="border-top pt-3 mt-3">@csrf
                            <strong class="d-block mb-2">Enroll contacts</strong>
                            <div class="form-row align-items-end">
                                <div class="form-group col-lg-4"><label for="enroll-email-{{ $sequence->id }}">Exact email</label><input id="enroll-email-{{ $sequence->id }}" type="email" class="form-control form-control-sm" name="email" placeholder="person@example.com" maxlength="254"></div>
                                <div class="form-group col-lg-3"><label for="enroll-tag-{{ $sequence->id }}">Tag</label><select id="enroll-tag-{{ $sequence->id }}" class="form-control form-control-sm" name="tag_id"><option value="">Choose tag</option>@foreach ($tags as $tag)<option value="{{ $tag->id }}">{{ $tag->name }}</option>@endforeach</select></div>
                                <div class="form-group col-lg-3"><label for="enroll-segment-{{ $sequence->id }}">Saved segment</label><select id="enroll-segment-{{ $sequence->id }}" class="form-control form-control-sm" name="segment_id"><option value="">Choose segment</option>@foreach ($segments as $segment)<option value="{{ $segment->id }}">{{ $segment->name }}</option>@endforeach</select></div>
                                <div class="form-group col-lg-2"><button class="btn btn-sm btn-outline-primary" type="submit">Enroll eligible</button></div>
                            </div>
                        </form>
                        <small class="text-muted">@foreach ($enrollments->get($sequence->id, collect()) as $state){{ $state->status }}: {{ $state->total }} · @endforeach</small>
                        </details>
                    </div>
                    @empty @if($sequences->isEmpty())<div class="wb-demo-row"><small class="wb-demo-label">Example sequence &middot; Demo</small><strong>Product introduction</strong><span>Introduction &rarr; Follow-up after 3 days</span></div>@else<p>No {{ $status }} sequences.</p>@endif @endforelse
                    </div>
                </div>
            </div>
            <div class="card mb-4" id="outreach-feedback"><div class="card-header">Delivery and reply activity</div><div class="card-body">
                <div class="wb-records" tabindex="0" aria-label="Recent delivery feedback">
                <table class="table" @if($recentEvents->isEmpty()) data-detail-summary @endif>
                    <thead><tr><th>Event</th><th>Recipient</th><th>Received (UTC)</th></tr></thead>
                    <tbody>@forelse ($recentEvents as $event)
                        <tr><th scope="row">{{ ucfirst($event->event_type) }}</th><td>{{ $event->recipient_email }}</td><td>{{ $event->occurred_at }}</td></tr>
                    @empty
                        <tr><th scope="row">Reply <small class="wb-demo-label">Demo</small></th><td>alex@example.test</td><td>10 Jun 2026, 14:30</td></tr>
                    @endforelse</tbody>
                </table>
                </div>
            </div></div>
        </div>
    </div>
</div>
@endsection
