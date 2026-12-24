@extends('sendportal::layouts.app')
@section('title', 'Manage leads')
@section('heading', 'Manage leads')
@section('content')
<header class="wb-section-heading">
    <h2>{{ number_format($leads->total()) }} {{ $leads->total() === 1 ? 'lead' : 'leads' }}</h2>
    <div class="wb-action-group wb-saved-filter-actions">
        <details class="wb-filter-menu wb-menu">
            <summary><i class="fas fa-bookmark" aria-hidden="true"></i> Saved filters</summary>
            <div class="wb-filter-body">
                @foreach($saved as $filter)
                    <a class="btn btn-light" href="{{ route('sendportal.subscribers.crm.index',['filter'=>$filter->id]) }}">{{ $filter->name }}</a>
                @endforeach
                <form method="post" action="{{ route('sendportal.subscribers.crm.filters.store') }}" class="wb-inline-actions">
                    @csrf
                    <input class="form-control" name="name" required maxlength="80" aria-label="Filter name" placeholder="Name this filter">
                    @foreach(['search','stage','owner','industry','status'] as $field)
                        <input type="hidden" name="{{ $field }}" value="{{ $criteria[$field] ?? '' }}">
                    @endforeach
                    <button class="btn btn-primary">Save current filter</button>
                </form>
            </div>
        </details>
        @include('lead-crm.view-switch')
    </div>
</header>
<section class="wb-table-section">
    <form method="get" action="{{ route('sendportal.subscribers.crm.index') }}" class="form-inline mb-3">
        <input class="form-control mr-2 mb-2" name="search" placeholder="Search email or company" value="{{ $criteria['search'] ?? '' }}" aria-label="Search leads">
        <select class="form-control mr-2 mb-2" name="stage" aria-label="Pipeline stage"><option value="">All stages</option>@foreach($stages as $stage)<option value="{{ $stage }}" @selected(($criteria['stage'] ?? '') === $stage)>{{ ucfirst($stage) }}</option>@endforeach</select>
        <select class="form-control mr-2 mb-2" name="owner" aria-label="Owner"><option value="">All owners</option>@foreach($members as $member)<option value="{{ $member->id }}" @selected(($criteria['owner'] ?? '') == $member->id)>{{ $member->name }}</option>@endforeach</select>
        <input class="form-control mr-2 mb-2" name="industry" placeholder="Industry" value="{{ $criteria['industry'] ?? '' }}" aria-label="Industry">
        <select class="form-control mr-2 mb-2" name="status" aria-label="Subscription status"><option value="">All statuses</option>@foreach(['prospect','subscribed','unsubscribed'] as $status)<option value="{{ $status }}" @selected(($criteria['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
        <noscript><button class="btn btn-light" type="submit">Apply filters</button></noscript>
        <a class="btn btn-light" href="{{ route('sendportal.subscribers.crm.index') }}">Clear filters</a>
    </form>
    @if($isOwner)<form id="lead-bulk" hidden method="post" action="{{ route('sendportal.subscribers.crm.bulk') }}">@csrf
        <div class="form-inline mb-3"><select class="form-control mr-2 mb-2" aria-label="Set stage" name="stage"><option value="">Stage unchanged</option>@foreach($stages as $stage)<option value="{{ $stage }}">{{ ucfirst($stage) }}</option>@endforeach</select><select class="form-control mr-2 mb-2" name="assignee_id" aria-label="Assign owner"><option value="">Owner unchanged</option>@foreach($members as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select><input class="form-control mr-2 mb-2" name="industry" placeholder="Set industry"><button class="btn btn-light mb-2">Update selected</button></div>
    </form>@endif
    <div class="wb-records" tabindex="0"><table class="table"><thead><tr><th>@if($isOwner)<input type="checkbox" aria-label="Select all visible" data-lead-all>@endif</th><th>Lead</th><th>Company</th><th>Industry</th><th>Location</th><th>Stage</th><th>Reminder</th><th>Status</th></tr></thead><tbody>
    @forelse($leads as $lead)<tr><td>@if($isOwner)<input type="checkbox" name="ids[]" value="{{ $lead->id }}" form="lead-bulk" data-lead-select aria-label="Select {{ $lead->email }}">@endif</td><td><a href="{{ route('sendportal.subscribers.crm.show',$lead->id) }}">{{ $lead->email }}</a></td><td>{{ $lead->company ?: '—' }}</td><td>{{ $lead->industry ?: '—' }}</td><td>{{ $lead->location ?: '—' }}</td><td><form method="post" action="{{ route('sendportal.subscribers.crm.stage',$lead->id) }}" class="wb-inline-actions">@csrf @method('PUT')<select class="form-control form-control-sm" name="stage" data-auto-status aria-label="Stage for {{ $lead->email }}">@foreach($stages as $stage)<option value="{{ $stage }}" @selected(($lead->stage ?: 'new') === $stage)>{{ ucfirst($stage) }}</option>@endforeach</select><noscript><button class="btn btn-light btn-sm" type="submit">Save</button></noscript></form></td><td>{{ $lead->remind_at ?: '—' }}</td><td>{{ $lead->unsubscribed_at ? 'Unsubscribed' : ($lead->outreach_only ? 'Prospect' : 'Subscribed') }}</td></tr>
    @empty<tr><td colspan="8">No leads match these filters.</td></tr>@endforelse
    </tbody></table></div>{{ $leads->links() }}
</section>
@if($isOwner)
<script>
(() => {
    let selected = new Set();
    function update(event) {
        const all = document.querySelector('[data-lead-all]');
        if (!all) return;
        const boxes = [...document.querySelectorAll('[data-lead-select]')];
        for (const box of boxes) {
            if (!event) box.checked = selected.has(box.value);
            else if (event.target === all) box.checked = all.checked && !!box.getClientRects().length;
        }
        selected = new Set(boxes.filter(box => box.checked).map(box => box.value));
        all.checked = selected.size > 0 && selected.size === boxes.length;
        all.indeterminate = selected.size > 0 && !all.checked;
        document.getElementById('lead-bulk').hidden = !selected.size;
    }
    document.addEventListener('change', event => {
        if (event.target.matches('[data-lead-select],[data-lead-all]')) update(event);
    });
    document.addEventListener('workspace:page-updated', () => update());
})();
</script>
@endif
@endsection
