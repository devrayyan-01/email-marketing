@extends('sendportal::layouts.app')
@section('title', $isForms ? 'Form conversion' : 'Campaign comparison')
@section('heading', $isForms ? 'Form conversion' : 'Campaign comparison')

@section('content')
    <section class="card" aria-labelledby="breakdown-title">
        <div class="card-body">
            <h2 id="breakdown-title">{{ $isForms ? 'Signup forms' : 'Campaign results' }} &middot; Last {{ $days }} days</h2>
            @if($isForms)
                <p>{{ number_format($conversions['cohort_confirmed']) }} of {{ number_format($conversions['submitted']) }} submissions from this period have confirmed. {{ number_format($conversions['confirmed']) }} confirmations occurred during the period.</p>
            @else
                <p>Results for emails sent during this period, ordered by sends.</p>
            @endif
            <div class="wb-records" tabindex="0" aria-label="Detailed results">
                <table class="table mb-0">
                    <thead><tr>
                        <th scope="col">{{ $isForms ? 'Form' : 'Campaign' }}</th>
                        @foreach($isForms ? ['Submissions', 'Confirmed', 'Confirmation rate'] : ['Sent', 'Delivered', 'Delivery rate', 'Opened', 'Open rate', 'Clicked', 'Click rate', 'Bounced', 'Complaints'] as $label)
                            <th scope="col" class="text-right">{{ $label }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        @forelse(($isForms ? $forms : $campaigns) as $row)
                            <tr>
                                <th scope="row">
                                    @if($isForms && auth()->user()->ownsCurrentWorkspace())
                                        <a data-chart-destination href="{{ route('audience.index') }}#audience-form-{{ $row['id'] }}">{{ $row['name'] }}</a>
                                    @elseif(!$isForms)
                                        <a data-chart-destination href="{{ route('sendportal.campaigns.status', $row['id']) }}">{{ $row['name'] }}</a>
                                    @else
                                        {{ $row['name'] }}
                                    @endif
                                </th>
                                @foreach($isForms ? ['submitted', 'confirmed', 'confirmation_rate'] : ['sent', 'delivered', 'delivery_rate', 'opened', 'open_rate', 'clicked', 'click_rate', 'bounced', 'complained'] as $key)
                                    <td class="text-right">{{ $row[$key] === null ? '—' : (str_ends_with($key, '_rate') ? number_format($row[$key], 1).'%' : number_format($row[$key])) }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ $isForms ? 4 : 10 }}" class="wb-empty-record">{{ $isForms ? 'No signup forms in this workspace.' : 'No campaigns in this workspace.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
