@extends('sendportal::layouts.app')
@section('title', $campaign->name)
@section('heading', $campaign->name)
@section('content')
@include('sendportal::campaigns.reports.partials.nav')
<div class="card"><div class="card-table table-responsive"><table class="table" aria-label="{{ ucfirst($page) }}"><thead><tr>
@if($page === 'activity')<th>Action</th><th>Team member</th><th>Time</th>
@elseif($page === 'timeline')<th>Recipient</th><th>Sent</th><th>Delivered</th><th>Opened</th><th>Clicked</th><th>Action</th>
@elseif($page === 'failed')<th>Recipient</th><th>Bounced</th><th>Complained</th><th>Failure</th><th>Action</th>
@else<th>Recipient</th><th>Event</th><th>Time</th><th>Action</th>@endif
</tr></thead><tbody>
@forelse($rows as $row)<tr>
@if($page === 'activity')<td>{{ str_replace(['sendportal.campaigns.tools.', '.', '_'], ['', ' ', ' '], $row->action) }}</td><td>{{ $row->user_id ?: 'System' }}</td><td>{{ $row->created_at }}</td>
@elseif($page === 'timeline')<td>{{ $row->recipient_email }}</td><td>{{ $row->sent_at }}</td><td>{{ $row->delivered_at ?: '—' }}</td><td>{{ $row->opened_at ?: '—' }}</td><td>{{ $row->clicked_at ?: '—' }}</td><td><a href="{{ route('sendportal.messages.show', $row->message_id) }}">View email</a></td>
@elseif($page === 'failed')<td>{{ $row->recipient_email }}</td><td>{{ $row->bounced_at ?: '—' }}</td><td>{{ $row->complained_at ?: '—' }}</td><td>{{ $row->reason ?: '—' }} @if($row->reason)({{ $row->retryable ? 'Retryable' : 'Final' }})@endif</td><td><a href="{{ route('sendportal.messages.show', $row->message_id) }}">View email</a></td>
@else<td>{{ $row->recipient_email }}</td><td>{{ ucfirst($row->event_type) }}</td><td>{{ $row->event_at }}</td><td><a href="{{ route('sendportal.messages.show', $row->message_id) }}">View email</a></td>@endif
</tr>@empty<tr><td colspan="6">No {{ $page }} recorded for this campaign.</td></tr>@endforelse</tbody></table></div></div>{{ $rows->links() }}
@endsection
