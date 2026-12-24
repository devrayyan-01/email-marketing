@extends('sendportal::layouts.app')
@section('title', __('Campaigns'))
@section('heading', __('Campaigns'))

@section('content')
@php
    $workspaceId = auth()->user()->currentWorkspaceId();
    $search = (string) ($search ?? request('q', ''));
    $statusFilter = (string) ($statusFilter ?? request('status', 'all'));
    $days = $days ?? request('days', 30);
    $days = $days === 'all' ? 'all' : (in_array((int) $days, [7, 30, 90], true) ? (int) $days : 30);
@endphp
<div class="campaign-workbench" data-campaigns data-tab="{{ $tab }}">
    <div class="campaign-page-top">
        <div class="sr-only">
            <span id="campaigns-live" data-initial-user="{{ auth()->id() }}" data-workspace="{{ $workspaceId }}" data-revision="{{ $revision ?? 0 }}"
                data-channel="workspaces.{{ $workspaceId }}.users.{{ auth()->id() }}"
                data-snapshot="{{ route('campaigns.live', ['workspace' => $workspaceId, 'tab' => $tab, 'folder' => $folder, 'q' => $search, 'status' => $statusFilter, 'days' => $days, 'page' => $campaigns->currentPage(), 'per_page' => $campaigns->perPage()]) }}"
                data-key="{{ config('broadcasting.connections.reverb.key') }}" data-token="{{ csrf_token() }}">
                <small class="sr-only" id="campaigns-status" role="status">Connecting&hellip;</small>
            </span>
        </div>
        <div class="campaign-page-actions">
            <a class="campaign-editor-link" href="{{ route('editor.index') }}"><i class="fas fa-pen-nib" aria-hidden="true"></i> Campaign editor</a>
            <a class="campaign-new-link" href="{{ route('sendportal.campaigns.create') }}"><i class="fas fa-plus" aria-hidden="true"></i> New campaign</a>
        </div>
    </div>
    @include('workbench.campaign-switch')
    <form class="campaign-filters" id="campaign-filters" action="{{ route('sendportal.campaigns.index') }}" method="get" role="search">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="hidden" name="folder" value="{{ $folder }}">
        <div class="campaign-search-control"><label for="campaign-search">Search campaigns</label><i class="fas fa-search" aria-hidden="true"></i><input id="campaign-search" type="search" name="q" value="{{ $search }}" placeholder="Search name or subject"></div>
        <div><label for="campaign-status-filter">Status</label><select id="campaign-status-filter" name="status"><option value="all" @selected($statusFilter === 'all')>All statuses</option>@foreach(($statusOptions ?? []) as $id => $label)<option value="{{ $id }}" @selected($statusFilter === (string) $id)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="campaign-days-filter">Period</label><select id="campaign-days-filter" name="days">@foreach([7,30,90] as $choice)<option value="{{ $choice }}" @selected($days === $choice)>Last {{ $choice }} days</option>@endforeach<option value="all" @selected($days === 'all')>All dates</option></select></div>
        <button type="submit">Apply filters</button>
    </form>
    @include('workbench.campaigns-content')
</div>
@endsection
@push('css')<link rel="stylesheet" href="{{ asset('workbench/campaigns.css').'?v='.filemtime(public_path('workbench/campaigns.css')) }}">@endpush
