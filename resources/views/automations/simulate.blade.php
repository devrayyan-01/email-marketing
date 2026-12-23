@extends('sendportal::layouts.app')
@section('title', 'Simulate journey')
@section('heading', 'Simulate journey')
@section('content')
<div class="wb-list-page"><section class="wb-list-section"><header class="wb-section-heading"><div><h2>{{ $flow->name }}</h2><p>Read-only preview. No emails, tags, assignments or runs are changed.</p></div><a class="btn btn-light" href="{{ route('automations.runs',$flow->id) }}">Back to runs</a></header><form method="get" action="{{ route('automations.simulate',$flow->id) }}" class="wb-action-group"><label>Lead ID <input type="number" min="1" required name="subscriber_id" value="{{ request('subscriber_id') }}"></label><button class="btn btn-primary">Simulate</button></form>@if($lead)<h3>{{ $lead->email }}</h3><div class="wb-records" tabindex="0" aria-label="Simulated journey"><table class="table"><thead><tr><th>Step</th><th>Predicted result</th></tr></thead><tbody>@forelse($preview as $step)<tr><th scope="row">{{ $step['type'] }}</th><td>{{ $step['detail'] }}</td></tr>@empty<tr><td colspan="2">No steps in this journey.</td></tr>@endforelse</tbody></table></div>@endif</section></div>
@endsection
