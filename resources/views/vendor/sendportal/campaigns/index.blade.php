@extends('sendportal::layouts.app')
@section('title', __('Campaigns'))
@section('heading', __('Campaigns'))

@section('content')
@php
    $workspaceId = auth()->user()->currentWorkspaceId();
    $tab = request()->routeIs('sendportal.campaigns.sent') ? 'sent' : 'draft';
    $search = (string) ($search ?? request('q', ''));
    $statusFilter = (string) ($statusFilter ?? request('status', 'all'));
    $days = $days ?? request('days', 30);
    $days = $days === 'all' ? 'all' : (in_array((int) $days, [7, 30, 90], true) ? (int) $days : 30);
@endphp
<div class="campaign-workbench" data-campaigns data-tab="{{ $tab }}">
    <div class="campaign-page-top">
        <div><span class="campaign-eyebrow">Campaign management</span><h2>Campaign performance</h2><p>Track delivery, engagement, and every campaign in your workspace.</p></div>
        <div class="campaign-page-actions">
            <a class="campaign-editor-link" href="{{ route('editor.index') }}"><i class="fas fa-pen-nib" aria-hidden="true"></i> Campaign editor</a>
            <a class="campaign-new-link" href="{{ route('sendportal.campaigns.create') }}"><i class="fas fa-plus" aria-hidden="true"></i> New campaign</a>
        </div>
    </div>
    <div class="campaign-toolbar">
        <nav class="nav nav-pills" aria-label="Campaign status">
            @foreach (['draft' => ['Draft', 'sendportal.campaigns.index'], 'sent' => ['Sent', 'sendportal.campaigns.sent']] as $group => [$label, $route])
                <a class="nav-link{{ $tab === $group ? ' active' : '' }}" href="{{ route($route, array_filter(['q' => $search, 'days' => $days], static fn ($value) => $value !== '')) }}" @if($tab === $group) aria-current="page" @endif>{{ __($label) }}</a>
            @endforeach
        </nav>
        <span id="campaigns-live" data-workspace="{{ $workspaceId }}" data-revision="{{ $revision ?? 0 }}"
            data-channel="workspaces.{{ $workspaceId }}.users.{{ auth()->id() }}"
            data-snapshot="{{ route('campaigns.live', ['workspace' => $workspaceId, 'tab' => $tab, 'q' => $search, 'status' => $statusFilter, 'days' => $days, 'page' => $campaigns->currentPage()]) }}"
            data-key="{{ config('broadcasting.connections.reverb.key') }}" data-token="{{ csrf_token() }}">
            <small id="campaigns-status" role="status">Connecting&hellip;</small>
        </span>
    </div>
    <form class="campaign-filters" action="{{ $tab === 'sent' ? route('sendportal.campaigns.sent') : route('sendportal.campaigns.index') }}" method="get" role="search">
        <div class="campaign-search-control"><label class="sr-only" for="campaign-search">Search campaigns by name or subject</label><i class="fas fa-search" aria-hidden="true"></i><input id="campaign-search" type="search" name="q" value="{{ $search }}" placeholder="Search name or subject"></div>
        <div><label for="campaign-status-filter">Status</label><select id="campaign-status-filter" name="status"><option value="all" @selected($statusFilter === 'all')>All statuses</option>@foreach(($statusOptions ?? []) as $id => $label)<option value="{{ $id }}" @selected($statusFilter === (string) $id)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="campaign-days-filter">Period</label><select id="campaign-days-filter" name="days">@foreach([7,30,90] as $choice)<option value="{{ $choice }}" @selected($days === $choice)>Last {{ $choice }} days</option>@endforeach<option value="all" @selected($days === 'all')>All dates</option></select></div>
        <button type="submit">Apply filters</button>
    </form>
    @include('workbench.campaigns-content')
</div>
@endsection
@push('css')<link rel="stylesheet" href="{{ asset('workbench/campaigns.css') }}">@endpush
@push('js')<script defer src="{{ asset('js/workspace-activity.js') }}"></script>@endpush
