@extends('sendportal::layouts.app')
@section('title', 'Lead management')
@section('heading', 'Lead management')
@section('record-actions')
<a class="btn btn-light" href="{{ route('sendportal.subscribers.index') }}">All leads</a>
<a class="btn btn-light" href="{{ route('sendportal.subscribers.crm.pipeline') }}">Pipeline</a>
@endsection
@section('content')
<section class="wb-table-section">
    <form method="get" action="{{ route('sendportal.subscribers.crm.index') }}" class="form-inline mb-3">
        <input class="form-control mr-2 mb-2" name="search" placeholder="Search email or company" value="{{ $criteria['search'] ?? '' }}" aria-label="Search leads">
        <select class="form-control mr-2 mb-2" name="stage" aria-label="Pipeline stage"><option value="">All stages</option>@foreach($stages as $stage)<option value="{{ $stage }}" @selected(($criteria['stage'] ?? '') === $stage)>{{ ucfirst($stage) }}</option>@endforeach</select>
        <select class="form-control mr-2 mb-2" name="owner" aria-label="Owner"><option value="">All owners</option>@foreach($members as $member)<option value="{{ $member->id }}" @selected(($criteria['owner'] ?? '') == $member->id)>{{ $member->name }}</option>@endforeach</select>
        <input class="form-control mr-2 mb-2" name="industry" placeholder="Industry" value="{{ $criteria['industry'] ?? '' }}" aria-label="Industry">
        <select class="form-control mr-2 mb-2" name="status" aria-label="Subscription status"><option value="">All statuses</option>@foreach(['prospect','subscribed','unsubscribed'] as $status)<option value="{{ $status }}" @selected(($criteria['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
        <button class="btn btn-primary mb-2">Filter</button>
    </form>
    <div class="wb-inline-actions mb-3"><form method="post" action="{{ route('sendportal.subscribers.crm.filters.store') }}" class="form-inline">@csrf<input class="form-control mr-2 mb-2" name="name" required maxlength="80" placeholder="Name this filter"><input type="hidden" name="search" value="{{ $criteria['search'] ?? '' }}"><input type="hidden" name="stage" value="{{ $criteria['stage'] ?? '' }}"><input type="hidden" name="owner" value="{{ $criteria['owner'] ?? '' }}"><input type="hidden" name="industry" value="{{ $criteria['industry'] ?? '' }}"><input type="hidden" name="status" value="{{ $criteria['status'] ?? '' }}"><button class="btn btn-light mb-2">Save filter</button></form>
    @foreach($saved as $filter)<a class="btn btn-light mb-2" href="{{ route('sendportal.subscribers.crm.index',['filter'=>$filter->id]) }}">{{ $filter->name }}</a>@endforeach</div>
    <h2 class="wb-detail-title">{{ number_format($leads->total()) }} leads</h2>
    @if($isOwner)<form id="lead-bulk" method="post" action="{{ route('sendportal.subscribers.crm.bulk') }}">@csrf
        <div class="form-inline mb-3"><select class="form-control mr-2 mb-2" name="stage"><option value="">Stage unchanged</option>@foreach($stages as $stage)<option value="{{ $stage }}">{{ ucfirst($stage) }}</option>@endforeach</select><select class="form-control mr-2 mb-2" name="assignee_id"><option value="">Owner unchanged</option>@foreach($members as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select><input class="form-control mr-2 mb-2" name="industry" placeholder="Set industry"><button class="btn btn-light mb-2">Update selected</button></div>
    </form>@endif
    <div class="wb-records" tabindex="0"><table class="table"><thead><tr><th>@if($isOwner)<input type="checkbox" aria-label="Select all visible" onclick="document.querySelectorAll('[data-lead-select]').forEach(x=>x.checked=this.checked)">@endif</th><th>Lead</th><th>Company</th><th>Industry</th><th>Location</th><th>Stage</th><th>Reminder</th><th>Status</th></tr></thead><tbody>
    @forelse($leads as $lead)<tr><td>@if($isOwner)<input type="checkbox" name="ids[]" value="{{ $lead->id }}" form="lead-bulk" data-lead-select aria-label="Select {{ $lead->email }}">@endif</td><td><a href="{{ route('sendportal.subscribers.crm.show',$lead->id) }}">{{ $lead->email }}</a></td><td>{{ $lead->company ?: '—' }}</td><td>{{ $lead->industry ?: '—' }}</td><td>{{ $lead->location ?: '—' }}</td><td>{{ ucfirst($lead->stage ?: 'new') }}</td><td>{{ $lead->remind_at ?: '—' }}</td><td>{{ $lead->unsubscribed_at ? 'Unsubscribed' : ($lead->outreach_only ? 'Prospect' : 'Subscribed') }}</td></tr>
    @empty<tr><td colspan="8">No leads match these filters.</td></tr>@endforelse
    </tbody></table></div>{{ $leads->links() }}
</section>
@endsection
