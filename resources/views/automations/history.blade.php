@extends('sendportal::layouts.app')
@section('title', 'Journey history')
@section('heading', 'Journey history')
@section('content')
<div class="wb-list-page"><section class="wb-list-section"><header class="wb-section-heading"><div><h2>{{ $leadRun->email }}</h2><p>{{ $flow->name }} · {{ ucfirst($leadRun->status) }}</p></div><a class="btn btn-light" href="{{ route('automations.runs',$flow->id) }}">Back to runs</a></header><div class="wb-records" tabindex="0" aria-label="Journey execution history"><table class="table"><thead><tr><th>Time</th><th>Step</th><th>Outcome</th><th>Detail</th></tr></thead><tbody>@forelse($events as $event)<tr><td>{{ $event->created_at }} UTC</td><th scope="row">{{ ucwords(str_replace('_',' ',$event->step_type)) }}</th><td>{{ ucfirst($event->outcome) }}</td><td>{{ $event->detail ?: '—' }}</td></tr>@empty<tr><td colspan="4">No steps have executed yet.</td></tr>@endforelse</tbody></table></div>{{ $events->links() }}</section></div>
@endsection
