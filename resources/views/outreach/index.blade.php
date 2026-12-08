@extends('sendportal::layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h1 class="h3 mb-1">Outreach</h1><p class="text-muted mb-0">Sender profiles, follow-ups, and delivery feedback for this workspace.</p></div>
        <span class="badge badge-light">Shared sends today: {{ $dailySent }} / {{ $dailyLimit }}</span>
    </div>

    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if ($errors->any()) <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif

    <div class="row">
        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header">Sender identity</div>
                <div class="card-body">
                    <p class="text-muted">Record the name, address, and monitored reply mailbox you intend to use. Enter the DKIM selector shown by your mailbox provider. DNS checks show whether matching TXT records are visible; they cannot prove correct alignment, mailbox ownership, or inbox placement.</p>
                    <form method="post" action="{{ route('outreach.senders.store') }}">@csrf
                        <div class="form-group"><label for="sender-name">From name</label><input id="sender-name" class="form-control" name="name" required maxlength="120" value="{{ old('name') }}"></div>
                        <div class="form-group"><label for="sender-email">From email</label><input id="sender-email" type="email" class="form-control" name="email" required value="{{ old('email') }}"></div>
                        <div class="form-group"><label for="sender-reply">Monitored reply mailbox</label><input id="sender-reply" type="email" class="form-control" name="reply_to" required value="{{ old('reply_to') }}"></div>
                        <div class="form-group"><label for="dkim-selector">DKIM selector</label><input id="dkim-selector" class="form-control" name="dkim_selector" value="{{ old('dkim_selector') }}" placeholder="selector1"><small class="form-text text-muted">Your provider's selector, before ._domainkey.</small></div>
                        <button class="btn btn-primary" type="submit">Save sender profile</button>
                    </form>
                </div>
                @if ($senders->isNotEmpty())
                <ul class="list-group list-group-flush">@foreach ($senders as $sender)
                    <li class="list-group-item"><strong>{{ $sender->name }}</strong> &lt;{{ $sender->email }}&gt;<br>
                        <small>Reply-To: {{ $sender->reply_to }} · Domain: {{ $sender->domain }}</small><br>
                        <small>SPF TXT: {{ $sender->spf_status }} · DKIM TXT: {{ $sender->dkim_status }} · DMARC policy: {{ $sender->dmarc_status }}
                            @if ($sender->dns_checked_at) · Checked {{ $sender->dns_checked_at }} UTC @endif</small>
                        @if ($sender->dns_error)<br><small class="text-danger">{{ $sender->dns_error }}</small>@endif
                        <form class="mt-2" method="post" action="{{ route('outreach.senders.check-dns', $sender->id) }}">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">Check DNS records</button></form>
                    </li>
                @endforeach</ul>
                @endif
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header">Follow-up sequences</div>
                <div class="card-body">
                    <p class="text-muted">For SMTP campaigns, bind a saved sender profile. The campaign From name and address are applied at dispatch, and its monitored mailbox is set as Reply-To. Campaigns without a binding use their native From address as the reply destination.</p>
                    <form class="form-inline mb-3" method="post" action="{{ route('outreach.campaign-senders.store') }}">@csrf
                        <select class="form-control mr-2" name="campaign_id" required><option value="">Campaign</option>@foreach ($campaigns as $campaign)<option value="{{ $campaign->id }}">{{ $campaign->name }}@if ($campaignSenders->has($campaign->id)) · bound @endif</option>@endforeach</select>
                        <select class="form-control mr-2" name="sender_id" required><option value="">Sender profile</option>@foreach ($senders as $sender)<option value="{{ $sender->id }}">{{ $sender->email }}</option>@endforeach</select>
                        <button class="btn btn-outline-primary" type="submit">Bind sender</button>
                    </form>
                    <p class="text-muted">Create normal campaigns with an email service first. Each step uses its campaign's subject, content, and sender. The next step waits until the previous message is sent. Replies and mailbox failures stop the sequence.</p>
                    <form class="form-inline mb-3" method="post" action="{{ route('outreach.sequences.store') }}">@csrf
                        <label class="sr-only" for="sequence-name">Sequence name</label><input id="sequence-name" name="name" class="form-control mr-2" placeholder="Sequence name" required maxlength="120">
                        <button class="btn btn-primary" type="submit">Create sequence</button>
                    </form>
                    @forelse ($sequences as $sequence)
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2"><strong>{{ $sequence->name }}</strong>
                            <form method="post" action="{{ route($sequence->active ? 'outreach.sequences.pause' : 'outreach.sequences.activate', $sequence->id) }}">@csrf<button class="btn btn-sm {{ $sequence->active ? 'btn-outline-secondary' : 'btn-outline-primary' }}" type="submit">{{ $sequence->active ? 'Pause' : 'Activate' }}</button></form>
                        </div>
                        <ol class="pl-3 mb-2">@forelse ($steps->get($sequence->id, collect()) as $step)<li>{{ $step->campaign_name }} <small class="text-muted">({{ $step->delay_hours }} hours after previous send)</small></li>@empty<li>No steps yet</li>@endforelse</ol>
                        <form class="form-inline mb-2" method="post" action="{{ route('outreach.steps.store', $sequence->id) }}">@csrf
                            <select class="form-control form-control-sm mr-2" name="campaign_id" required><option value="">Campaign</option>@foreach ($campaigns as $campaign)<option value="{{ $campaign->id }}">{{ $campaign->name }}</option>@endforeach</select>
                            <input class="form-control form-control-sm mr-2" type="number" name="delay_hours" min="0" max="2160" value="24" aria-label="Delay hours" style="width: 7rem">
                            <button class="btn btn-sm btn-outline-primary" type="submit">Add step</button>
                        </form>
                        <form method="post" action="{{ route('outreach.enrollments.store', $sequence->id) }}" class="border-top pt-3 mt-3">@csrf
                            <strong class="d-block mb-2">Enroll contacts</strong>
                            <p class="small text-muted mb-2">Use one option. Existing opt-outs, replies, suppressed addresses, and people already in this sequence are skipped. No email is sent from this form.</p>
                            <div class="form-row align-items-end">
                                <div class="form-group col-lg-4"><label for="enroll-email-{{ $sequence->id }}">Exact email</label><input id="enroll-email-{{ $sequence->id }}" type="email" class="form-control form-control-sm" name="email" placeholder="person@example.com" maxlength="254"></div>
                                <div class="form-group col-lg-3"><label for="enroll-tag-{{ $sequence->id }}">Tag</label><select id="enroll-tag-{{ $sequence->id }}" class="form-control form-control-sm" name="tag_id"><option value="">Choose tag</option>@foreach ($tags as $tag)<option value="{{ $tag->id }}">{{ $tag->name }}</option>@endforeach</select></div>
                                <div class="form-group col-lg-3"><label for="enroll-segment-{{ $sequence->id }}">Saved segment</label><select id="enroll-segment-{{ $sequence->id }}" class="form-control form-control-sm" name="segment_id"><option value="">Choose segment</option>@foreach ($segments as $segment)<option value="{{ $segment->id }}">{{ $segment->name }}</option>@endforeach</select></div>
                                <div class="form-group col-lg-2"><button class="btn btn-sm btn-outline-primary" type="submit">Enroll eligible</button></div>
                            </div>
                        </form>
                        <small class="text-muted">@foreach ($enrollments->get($sequence->id, collect()) as $state){{ $state->status }}: {{ $state->total }} · @endforeach</small>
                    </div>
                    @empty <p class="text-muted mb-0">No sequences yet.</p> @endforelse
                </div>
            </div>
            <div class="card mb-4"><div class="card-header">Recent delivery feedback</div><div class="card-body">
                @forelse ($recentEvents as $event)<div class="py-1 border-bottom"><strong>{{ ucfirst($event->event_type) }}</strong> · {{ $event->recipient_email }} <small class="text-muted">{{ $event->occurred_at }}</small></div>
                @empty <p class="text-muted mb-0">No signed delivery or reply events have been received.</p> @endforelse
            </div></div>
        </div>
    </div>
</div>
@endsection
