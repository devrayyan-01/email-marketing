@extends('sendportal::layouts.app')
@section('title', $label)
@section('heading', $label)
@section('content')
    @if($noun === 'reply')
        @include('replies.detail-table')
    @elseif($noun === 'sequence' && auth()->user()->ownsCurrentWorkspace())
        <section class="wb-list-section">
            <header class="wb-section-heading">
                <h2>Follow-up sequences</h2>
                <a class="btn btn-primary wb-form-launch" href="#sequence-create" data-form-title="Create sequence" aria-haspopup="dialog">Create sequence</a>
            </header>
            <p class="text-muted">{{ request()->filled('q') ? 'No matching sequences.' : 'No follow-up sequences yet.' }}</p>
            @include('outreach.create-sequence')
        </section>
    @else
        @php
            [$name, $route] = match ($noun) {
                'flow' => ['Automations', 'automations.index'],
                'campaign' => ['Campaigns', 'sendportal.campaigns.index'],
                'subscriber' => ['Leads', 'sendportal.subscribers.index'],
                'template' => ['Templates', 'sendportal.templates.index'],
                'message' => ['Messages', 'sendportal.messages.index'],
                default => ['Dashboard', 'sendportal.dashboard'],
            };
        @endphp
        <div class="wb-section-heading">
            <p class="text-muted">{{ __('No matching :records.', ['records' => $noun === 'subscriber' ? 'leads' : Str::plural($noun)]) }}</p>
            <a class="btn btn-light" href="{{ route($route) }}">{{ $name }}</a>
        </div>
    @endif
@endsection
