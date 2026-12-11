@extends('sendportal::layouts.app')
@section('title', 'Daily email activity')
@section('heading', 'Daily email activity')
@section('content')
    <section class="wb-table-section">
        <header class="wb-table-heading">
            <h2>Last {{ $days }} days</h2>
        </header>
        <div class="wb-records" tabindex="0" aria-label="Daily email activity"><table class="table mb-0">
            <thead><tr><th>Date</th>@foreach(['Sent','Delivered','Opened','Clicked'] as $label)<th class="text-right">{{ $label }}</th>@endforeach</tr></thead>
            <tbody>@foreach($pages as $row)
                <tr>
                    <th scope="row">{{ $row['date'] }}</th>
                    @foreach(['sent', 'delivered', 'opened', 'clicked'] as $key)
                        <td class="text-right"><a data-chart-destination href="{{ route('dashboard.records', ['metric' => $key, 'day' => $row['date'], 'days' => $days]) }}" aria-label="{{ number_format($row[$key]) }} {{ $key }} on {{ $row['date'] }}">{{ number_format($row[$key]) }}</a></td>
                    @endforeach
                </tr>
            @endforeach</tbody>
        </table></div>
        @include('workbench.record-pages')
    </section>
@endsection
