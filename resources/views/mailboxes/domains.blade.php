@extends('sendportal::layouts.app')
@section('title', 'Sending domains')
@section('heading', 'Sending domains')
@section('content')
<div class="wb-list-page">
    <section class="wb-list-section">
        <header class="wb-section-heading">
            <h2>Delivery feedback</h2>
            <a class="btn btn-light" href="{{ route('mailboxes.index') }}">Mailboxes</a>
        </header>
        <div class="wb-records" tabindex="0" aria-label="Sending domains">
            <table class="table">
                <thead><tr><th>Domain</th><th>Period</th><th>Sent</th><th>Temporary bounces</th><th>Other bounces</th><th>Complaints</th></tr></thead>
                <tbody>
                @forelse($domainTrends as $domain => $periods)
                    @foreach(['current'=>'Last 7 days','previous'=>'Previous 7 days'] as $key=>$label)
                        @php
                            $metrics = $periods[$key] ?? [];
                        @endphp
                        <tr><th scope="row">{{ $domain }}</th><td>{{ $label }}</td><td>{{ number_format($metrics['sent'] ?? 0) }}</td>
                        @foreach(['temporary','bounces','complaints'] as $metric)
                            <td>{{ number_format($metrics[$metric] ?? 0) }}
                                @if(!empty($metrics['sent']))<small class="text-muted">({{ number_format(100 * $metrics[$metric] / $metrics['sent'], 2) }}%)</small>@endif
                            </td>
                        @endforeach
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="6">No messages sent in the last 14 days.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-muted">Counts use send dates and recorded feedback. Other bounces include permanent and unclassified failures.</p>
    </section>
</div>
@endsection
