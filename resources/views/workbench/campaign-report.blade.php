@extends('sendportal::layouts.app')

@section('title', $campaign->name.' report')
@section('heading', 'Campaign report')

@section('record-actions')
        <div class="campaign-report-actions wb-action-group">
            <a class="btn btn-light" href="{{ route('sendportal.campaigns.reports.timeline', $campaign->id) }}">Delivery timeline</a>
            <a class="btn btn-light" href="{{ route('sendportal.campaigns.reports.activity', $campaign->id) }}">Activity history</a>
            <a class="btn btn-light" href="{{ route('sendportal.campaigns.tools.export', $campaign->id) }}">Export CSV</a>
        </div>
@endsection

@section('content')
@php
    $labels = ['all' => 'All recipients', 'sent' => 'Sent', 'delivered' => 'Delivered',
        'opened' => 'Opened', 'clicked' => 'Clicked', 'signedup' => 'Confirmed signups', 'bounced' => 'Bounced',
        'unsubscribed' => 'Unsubscribed', 'replied' => 'Replied', 'converted' => 'Converted',
        'complained' => 'Complaints', 'failed' => 'Failed'];
@endphp
<section class="campaign-report" aria-label="Campaign report">
    <div class="campaign-report-metrics" role="group" aria-label="Filter recipients by metric">
        @foreach($labels as $key => $label)
            <a href="{{ route('sendportal.campaigns.reports.index', ['id' => $campaign->id, 'metric' => $key] + request()->only('interval')) }}"
               class="campaign-report-metric {{ $metric === $key ? 'is-active' : '' }}"
               @if($metric === $key) aria-current="true" @endif>
                <span>{{ $label }}</span><strong>{{ number_format($counts[$key]) }}</strong>
            </a>
        @endforeach
    </div>
    <div class="campaign-report-list">
        <div class="campaign-report-list-heading"><div><h3>{{ $labels[$metric] }}</h3><p>{{ number_format($messages->total()) }} {{ $messages->total() === 1 ? 'recipient' : 'recipients' }}</p></div></div>
        <div class="table-responsive"><table class="table" aria-label="Campaign recipients"><thead><tr>
            <th scope="col">Recipient</th><th scope="col">Subject</th><th scope="col">Sent</th><th scope="col">Delivery</th><th scope="col">Engagement</th>
        </tr></thead><tbody>
        @forelse($messages as $message)
            @php
                $status = $message->complained_at ? 'Complained' : ($message->bounced_at ? 'Bounced' : ($message->incident_id ? ($message->retryable ? 'Delayed' : 'Failed') : ($message->delivered_at ? 'Delivered' : ($message->sent_at ? 'Sent' : 'Pending'))));
                $engagement = array_keys(array_filter([
                    'Opened' => $message->opened_at, 'Clicked' => $message->clicked_at,
                    'Confirmed signup' => $message->signup_at, 'Replied' => $message->replied_at,
                    'Converted' => $message->converted_at, 'Unsubscribed' => $message->unsubscribed_at,
                ]));
            @endphp
            <tr data-report-message="{{ $message->id }}">
                <td><button type="button" class="campaign-report-open" data-report-open
                    data-detail="{{ route('sendportal.campaigns.reports.message', [$campaign->id, $message->id]) }}"
                    data-full="{{ route('sendportal.messages.show', $message->id) }}">{{ $message->recipient_email }}</button></td>
                <td class="campaign-report-subject">{{ $message->subject }}</td>
                <td>{{ $message->sent_at ? \Illuminate\Support\Carbon::parse($message->sent_at)->format('d M Y, H:i') : '—' }}</td>
                <td><span class="badge {{ match($status) {
                    'Delivered', 'Sent' => 'badge-success',
                    'Bounced', 'Failed', 'Complained' => 'badge-danger',
                    default => 'badge-warning',
                } }}">{{ $status }}</span> @if($message->failure_reason)<small>{{ $message->failure_reason }}</small>@endif</td>
                <td>{{ $engagement ? implode(', ', $engagement) : '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="campaign-report-empty">No recipients match this metric.</td></tr>
        @endforelse
        </tbody></table></div>
        <div class="campaign-report-pagination">{{ $messages->links() }}</div>
    </div>
    <details class="campaign-report-insights wb-disclosure" @if(request()->has("interval")) open @endif><summary>Open activity and top links</summary>
        <div class="campaign-report-insights-body">
            <form method="get" action="{{ route('sendportal.campaigns.reports.index', $campaign->id) }}">
                <input type="hidden" name="metric" value="{{ $metric }}">
                @if($messages->currentPage() > 1)<input type="hidden" name="page" value="{{ $messages->currentPage() }}">@endif
                <label for="campaign-report-interval">Open activity</label>
                <select class="form-control" id="campaign-report-interval" name="interval" data-auto-status>
                    @foreach([12,24,48] as $hours)<option value="{{ $hours }}" {{ $interval === $hours ? 'selected' : '' }}>{{ $hours }} hours</option>@endforeach
                </select>
            </form>
            <div class="campaign-report-open-bars" role="img" aria-label="Unique opens by hour">
                @foreach($openHours as $hour)
                    <div title="{{ $hour['label'] }}: {{ $hour['count'] }} opens"><span style="height:{{ $hour['height'] }}%"></span></div>
                @endforeach
            </div>
            <h3>Top clicked links</h3>
            <ul>
                @forelse($topLinks as $link)
                    <li><span>{{ $link->url }}</span><strong class="wb-tag">{{ number_format($link->click_count) }}</strong></li>
                @empty
                    <li>No links have been clicked.</li>
                @endforelse
            </ul>
        </div>
    </details>
</section>
<div class="campaign-report-overlay" data-report-overlay data-live-editor hidden></div>
<aside class="campaign-report-panel" data-report-panel data-live-editor role="dialog" aria-modal="true" aria-label="Recipient details" aria-hidden="true" hidden>
    <div class="campaign-report-panel-head"><div><p>Recipient details</p><h2 data-report-email></h2></div><button type="button" data-report-close aria-label="Close recipient details">&times;</button></div>
    <div class="campaign-report-panel-body">
        <h3 data-report-subject></h3><p data-report-from></p>
        <h4>Delivery history</h4><dl data-report-history></dl>
        <h4>Email copy</h4><p data-report-copy-note></p>
        <iframe data-report-preview title="Email copy" sandbox=""></iframe>
        <a data-report-full href="#">Open full email details</a>
    </div>
</aside>
@endsection

@push('css')
<link rel="stylesheet" href="{{ asset('workbench/campaign-report.css').'?v='.filemtime(public_path('workbench/campaign-report.css')) }}">
@endpush
@push('js')
<script defer src="{{ asset('workbench/campaign-report.js').'?v='.filemtime(public_path('workbench/campaign-report.js')) }}"></script>
@endpush
