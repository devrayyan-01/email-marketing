@extends('sendportal::layouts.app')
@section('title', 'Versions · '.$campaign->name)
@section('heading', $campaign->name)
@section('content')
<nav class="nav nav-pills mb-3"><a class="nav-link active" href="{{ route('sendportal.campaigns.tools.versions', $campaign->id) }}">Versions</a><a class="nav-link" href="{{ route('sendportal.campaigns.tools.notes', $campaign->id) }}">Notes</a><a class="nav-link" href="{{ route('sendportal.campaigns.tools.testing', $campaign->id) }}">Testing centre</a></nav>
@if($campaign->draft)<form method="post" action="{{ route('sendportal.campaigns.tools.snapshot', $campaign->id) }}" class="mb-3">@csrf<button class="btn btn-primary">Save current draft version</button></form>@endif
<div class="card"><div class="card-table table-responsive"><table class="table"><thead><tr><th>Version</th><th>Saved</th><th>Subject</th><th>Action</th></tr></thead><tbody>
@forelse($versions as $version)@php($saved = json_decode($version->payload, true))<tr><td>#{{ $version->id }}</td><td>{{ $version->created_at }}</td><td>{{ $saved['subject'] ?? '—' }}</td><td>@if($campaign->draft)<form method="post" action="{{ route('sendportal.campaigns.tools.restore', [$campaign->id, $version->id]) }}">@csrf<button class="btn btn-sm btn-light">Restore to draft</button></form>@else Sent and active campaigns cannot be restored. @endif</td></tr>
@empty<tr><td colspan="4">No saved versions.</td></tr>@endforelse</tbody></table></div></div>{{ $versions->links() }}
<h2 class="h5 mt-4">Editor designs</h2><div class="card"><div class="card-table table-responsive"><table class="table"><thead><tr><th>Version</th><th>Saved</th><th>Action</th></tr></thead><tbody>@forelse($designVersions as $design)<tr><td>#{{ $design->version }}</td><td>{{ $design->created_at }}</td><td>@if($campaign->draft)<form method="post" action="{{ route('sendportal.campaigns.tools.restore-design', [$campaign->id, $design->id]) }}">@csrf<button class="btn btn-sm btn-light">Restore design</button></form>@else Drafts only @endif</td></tr>@empty<tr><td colspan="3">No editor design versions.</td></tr>@endforelse</tbody></table></div></div>
@endsection
