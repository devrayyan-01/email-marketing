@extends('sendportal::layouts.app')
@section('title', 'Activity log')
@section('heading', 'Activity log')
@section('content')
<div class="wb-records" tabindex="0" aria-label="Activity log">
<table class="table">
<thead><tr><th>Time (UTC)</th><th>Teammate</th><th>Action</th><th>Campaign ID</th><th>Record</th></tr></thead>
<tbody>
@forelse($items as $row)
<tr>
    <td class="text-nowrap">{{ $row->created_at }}</td>
    <td>{{ $row->actor ?? 'Former teammate' }}</td>
    <td>
        @if(str_starts_with($row->action, 'generated::'))
            <span title="{{ $row->action }}">Workspace activity</span>
        @else
            {{ ucfirst(str_replace(['sendportal.','.', '-', '_'],['',' / ',' ',' '],$row->action)) }}
        @endif
    </td>
    <td>{{ $row->campaign_id ?? '—' }}</td>
    <td>{{ $row->record ?: '—' }}</td>
</tr>
@empty<tr><td colspan="5">No recorded changes yet.</td></tr>@endforelse
</tbody>
</table>
</div>
{{ $items->links() }}
@endsection
