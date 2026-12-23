@extends('sendportal::layouts.app')
@php
    $title = ['calendar'=>'Campaign calendar','folders'=>'Campaign folders'][$page] ?? ucfirst($page).' campaigns';
@endphp
@section('title', $title)
@section('heading', $title)
@section('content')
@if($month)
    @include('workbench.campaign-calendar')
@endif
@if($page === 'folders')
<form method="post" action="{{ route('sendportal.campaigns.tools.folders.create') }}" class="form-inline mb-3">@csrf
<label class="mr-2" for="folder-name">New folder</label><input class="form-control mr-2" id="folder-name" name="name" maxlength="120" required><button class="btn btn-primary">Create</button></form>
<form method="get" class="form-inline mb-3"><label class="mr-2" for="folder-filter">Folder</label><select id="folder-filter" name="folder" class="form-control mr-2"><option value="">All</option>@foreach($folders as $folder)<option value="{{ $folder->id }}" @selected(request('folder') == $folder->id)>{{ $folder->name }}</option>@endforeach</select><button class="btn btn-light">Filter</button></form>
@endif
<div class="wb-records" tabindex="0"><table class="table" aria-label="{{ $title }}"><thead><tr><th>Campaign</th><th>Status</th><th>Scheduled (UTC)</th><th>Folder</th><th>Actions</th></tr></thead><tbody>
@forelse($campaigns as $campaign)
<tr><td><a href="{{ route('sendportal.campaigns.tools.versions', $campaign->id) }}">{{ $campaign->name }}</a><br><small>{{ $campaign->subject }}</small></td><td>{{ $campaign->status->name ?? $campaign->status_id }}</td><td>{{ $campaign->scheduled_at ?: '—' }}</td><td>
<form method="post" action="{{ route('sendportal.campaigns.tools.folders.assign', $campaign->id) }}">@csrf<select name="folder_id" class="form-control form-control-sm" aria-label="Folder for {{ $campaign->name }}"><option value="">None</option>@foreach($folders as $folder)<option value="{{ $folder->id }}" @selected($campaign->folder_id == $folder->id)>{{ $folder->name }}</option>@endforeach</select><button class="btn btn-sm btn-light mt-1">Save folder</button></form>
</td><td><a class="btn btn-sm btn-light" href="{{ route('sendportal.campaigns.tools.notes', $campaign->id) }}">Notes</a> <a class="btn btn-sm btn-light" href="{{ route('sendportal.campaigns.tools.testing', $campaign->id) }}">Test</a> <a class="btn btn-sm btn-light" href="{{ route('sendportal.campaigns.tools.export', $campaign->id) }}">CSV</a>
@unless(in_array((int)$campaign->status_id,[\Sendportal\Base\Models\CampaignStatus::STATUS_QUEUED,\Sendportal\Base\Models\CampaignStatus::STATUS_SENDING],true))
<form class="d-inline" method="post"  action="{{ route('sendportal.campaigns.tools.archive', $campaign->id) }}">@csrf<button class="btn btn-sm btn-light">{{ $campaign->archived_at ? 'Unarchive' : 'Archive' }}</button></form>
@endunless
</td></tr>
@empty<tr><td colspan="5">No campaigns here.</td></tr>@endforelse
</tbody></table></div>{{ $campaigns->links() }}
@endsection
