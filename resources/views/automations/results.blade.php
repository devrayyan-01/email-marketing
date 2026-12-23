@extends('sendportal::layouts.app')
@section('title', 'Step results')
@section('heading', 'Step results')
@section('content')
<div class="wb-list-page">
<section class="wb-list-section">
    <header class="wb-section-heading">
        <div><h2>{{ $flow->name }}</h2><p>Progression shows the share of leads who reached another step after this one.</p></div>
        <a class="btn btn-light" href="{{ route('automations.runs',$flow->id) }}">Back to runs</a>
    </header>
    <div class="wb-records" tabindex="0" aria-label="Step results">
        <table class="table">
            <thead><tr><th>Step</th><th>Leads reached</th><th>Completed</th><th>Reached next step</th><th>Progression</th></tr></thead>
            <tbody>
            @forelse($steps as $step)
                <tr>
                    <th scope="row">{{ ucwords(str_replace('_',' ',$step->step_type)) }} #{{ $loop->iteration }}</th>
                    <td>{{ number_format($step->reached) }}</td>
                    <td>{{ number_format($step->completed) }}</td>
                    <td>{{ number_format($step->progressed) }}</td>
                    <td>{{ $step->step_type === 'stop' ? 'End' : number_format($step->progressed/$step->reached*100,1).'%' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No steps executed yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
</div>
@endsection
