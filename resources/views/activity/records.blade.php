@extends('sendportal::layouts.app')
@section('title', 'Records')
@section('heading'){{ $combined ? 'Records' : $title }} <small class="wb-heading-count" aria-label="{{ $records->total() }} matching records">{{ number_format($records->total()) }}</small>@endsection
@section('content')
    @php $recordsUrl = route('dashboard.records'); @endphp
    <form action="{{ $recordsUrl }}" method="get" class="d-flex flex-wrap align-items-end mb-3">
        @foreach(Arr::except($filters, ['performance', 'q']) as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
        <div class="mr-3 mb-2">
            <label for="records-type">Record type</label>
            <select class="form-control" id="records-type" name="type">
                @foreach($types as $key => $label)<option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        @unless(isset($filters['recipient']))
            <div class="mr-3 mb-2">
                <label for="records-search">Email address</label>
                <input class="form-control" type="search" id="records-search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="255">
            </div>
        @endunless
        <button type="submit" class="btn btn-primary mr-2 mb-2">Apply filters</button>
        @if($type !== 'all' || $filters)<a class="btn btn-light mb-2" href="{{ $recordsUrl }}">Clear filters</a>@endif
    </form>
    <section class="wb-table-section">
        @if($start || isset($filters['recipient']))
            <header class="wb-table-heading">
                <p>
                    @if($start){{ $dateField === 'sent_at' ? 'Sent ' : '' }}{{ $start->format('j M Y') }}@unless(isset($filters['day'])) &ndash; {{ $end->format('j M Y') }}@endunless @endif
                    @if(isset($filters['recipient'])){{ $filters['recipient'] }}@endif
                </p>
            </header>
        @endif
        <div class="wb-records" tabindex="0" aria-label="{{ $title }}">
            <table class="table mb-0"><thead><tr><th>Email address</th>@if($combined)<th>Type</th>@endif @if($messages || $combined)<th>Subject</th>@endif<th>{{ $combined ? 'Created' : ($showPerformance ? 'Sent' : 'Event time') }}</th>
                @if($showPerformance) @foreach(['Delivered','Opened','Clicked','Unsubscribed','Complained'] as $label)<th>{{ $label }}</th>@endforeach @endif
            </tr></thead>
                <tbody>@forelse($records as $record)
                    <tr><th scope="row"><a class="wb-row-identity" href="{{ route($messages || ($record->kind ?? '') === 'message' ? 'sendportal.messages.show' : 'sendportal.subscribers.show', $record->id) }}"><span class="wb-row-avatar" aria-hidden="true">{{ Str::upper(Str::substr($record->email, 0, 1)) }}</span><span>{{ $record->email }}</span></a></th>
                        @if($combined)<td><span class="wb-kind" data-kind="{{ $record->kind }}">{{ ucfirst($record->kind) }}</span></td>@endif
                        @if($messages || $combined)<td>{{ $record->subject ?: '—' }}</td>@endif<td>{{ $record->occurred_at }}</td>
                        @if($showPerformance) @foreach(['delivered_at','opened_at','clicked_at','unsubscribed_at','complained_at'] as $field)<td>{{ $record->{$field} ?? '—' }}</td>@endforeach @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $combined ? 4 : ($showPerformance ? 8 : ($messages ? 3 : 2)) }}">No matching records.</td></tr>
                @endforelse</tbody>
            </table>
        </div>
        @include('workbench.record-pages', ['pages' => $records])
    </section>
@endsection
