@extends('sendportal::layouts.app')
@section('title', 'Simulate journey')
@section('heading', 'Simulate journey')
@section('content')
<div class="wb-list-page">
    <section class="wb-list-section">
        <header class="wb-section-heading">
            <div>
                <h2>{{ $flow->name }}</h2>
                <p class="text-muted mt-2 mb-0">Read-only preview. No emails are sent or lead records changed.</p>
            </div>
            <div class="wb-action-group">
                <a class="btn btn-light" href="{{ route('automations.runs', $flow->id) }}">Back to runs</a>
            </div>
        </header>
        <form method="get" action="{{ route('automations.simulate', $flow->id) }}" class="wb-simulation-picker">
            @include('workbench.people-picker', ['kind'=>'single', 'selectLeadId'=>true])
            <button class="btn btn-primary" type="submit">Simulate</button>
        </form>
        @if($lead)
            <div class="wb-section-heading"><h3>{{ $lead->email }}</h3></div>
            <div class="wb-records" tabindex="0" aria-label="Simulated journey">
                <table class="table">
                    <thead><tr><th>Step</th><th>Predicted result</th></tr></thead>
                    <tbody>
                        @forelse($preview as $step)
                            <tr><th scope="row">{{ $step['type'] }}</th><td>{{ $step['detail'] }}</td></tr>
                        @empty
                            <tr><td colspan="2">No steps in this journey.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
