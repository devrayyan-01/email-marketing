@extends('sendportal::layouts.app')
@section('title', 'Activity log')
@section('heading', 'Activity log')
@section('content')
<div class="table-responsive">
<table class="table">
<thead><tr><th>Time (UTC)</th><th>Teammate</th><th>Action</th><th>Campaign ID</th><th>Record</th></tr></thead>
<tbody>
@forelse($items as $row)
<tr><td>{{ $row->created_at }}</td><td>{{ $row->actor ?? 'Former teammate' }}</td><td>{{ ucfirst(str_replace(['sendportal.','.', '-', '_'],['',' / ',' ',' '],$row->action)) }}</td><td>{{ $row->campaign_id }}</td><td>{{ $row->record }}</td></tr>
@empty<tr><td colspan="5">No recorded changes yet.</td></tr>@endforelse
</tbody>
</table>
</div>
{{ $items->links() }}
@endsection
