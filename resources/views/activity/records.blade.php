@extends('sendportal::layouts.app')
@section('title', $title)
@section('heading', $title)
@section('content')
    <section class="card"><div class="card-body">
        <h2>{{ number_format($records->total()) }} {{ $messages ? Str::plural('message', $records->total()) : Str::plural('contact', $records->total()) }}</h2>
        <p>{{ $start ? ($dateField === 'sent_at' ? 'Sent ' : '').$start->format('j M Y').(isset($filters['day']) ? '' : ' – '.$end->format('j M Y')) : 'All time' }}@if(isset($filters['recipient'])) · {{ $filters['recipient'] }}@elseif(isset($filters['q']) && $filters['q'] !== '') · Search: {{ $filters['q'] }}@endif</p>
        <div class="wb-records" tabindex="0" aria-label="{{ $title }}">
            <table class="table mb-0"><thead><tr><th>Recipient</th>@if($messages)<th>Subject</th>@endif<th>{{ $showPerformance ? 'Sent' : 'Event time' }}</th>
                @if($showPerformance) @foreach(['Delivered','Opened','Clicked','Unsubscribed','Complained'] as $label)<th>{{ $label }}</th>@endforeach @endif
            </tr></thead>
                <tbody>@forelse($records as $record)
                    <tr><th scope="row"><a href="{{ route($messages ? 'sendportal.messages.show' : 'sendportal.subscribers.show', $record->id) }}">{{ $record->email }}</a></th>
                        @if($messages)<td>{{ $record->subject ?: '—' }}</td>@endif<td>{{ $record->occurred_at }}</td>
                        @if($showPerformance) @foreach(['delivered_at','opened_at','clicked_at','unsubscribed_at','complained_at'] as $field)<td>{{ $record->{$field} ?? '—' }}</td>@endforeach @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $showPerformance ? 8 : ($messages ? 3 : 2) }}">No matching records.</td></tr>
                @endforelse</tbody>
            </table>
        </div>
        {{ $records->links() }}
    </div></section>
@endsection
