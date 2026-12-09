@php
    $dailyRows = collect($daily ?? []);
    $topCampaigns = collect($campaigns ?? [])->where('sent', '>', 0)->take(3);
    $kpi = $kpis ?? [];
    $conversion = $conversions ?? [];
    $series = ['sent' => 'Sent', 'delivered' => 'Delivered', 'opened' => 'Opened', 'clicked' => 'Clicked'];
    $dailyMax = max(0, ...$dailyRows->flatMap(fn ($row) => collect(array_keys($series))->map(fn ($key) => (int) ($row[$key] ?? 0)))->all());
    $axisTop = max(4, (int) ceil($dailyMax / 4) * 4);
    $pointCount = $dailyRows->count();
    $labelStep = max(1, (int) ceil(max(1, $pointCount - 1) / 6));
    $axisPoints = collect($series)->mapWithKeys(fn ($label, $key) => [$key => $dailyRows->map(fn ($row, $index) => round(48 + ($pointCount <= 1 ? 0 : $index * 712 / ($pointCount - 1)), 1).','.round(220 - ((int) ($row[$key] ?? 0) * 184 / $axisTop), 1))->implode(' ')]);
    $confirmationRate = $conversion['confirmation_rate'] ?? null;
    $campaignMax = max(1, (int) $topCampaigns->max('sent'));
    $formDestination = route('activity.forms', ['days' => $days]);
@endphp

<div id="analytics-content" data-workspace="{{ $workspace->id }}" data-revision="{{ $revision ?? $counts['revision'] ?? 0 }}" data-days="{{ $days }}">
    <div class="analytics-summary-grid">
        <a class="analytics-summary-card analytics-delivery-card" href="{{ route('activity.records', ['metric' => 'sent', 'days' => $days, 'basis' => 'sent']) }}"><div class="analytics-card-icon"><i class="fas fa-paper-plane" aria-hidden="true"></i></div><div><span class="analytics-card-label">Emails sent</span><strong>{{ number_format((int) ($kpi['sent'] ?? 0)) }}</strong><small>Within {{ $days }} days</small></div></a>
        <a class="analytics-summary-card analytics-delivery-card" href="{{ route('activity.records', ['metric' => 'delivered', 'days' => $days, 'basis' => 'sent']) }}"><div class="analytics-card-icon"><i class="fas fa-check" aria-hidden="true"></i></div><div><span class="analytics-card-label">Delivery rate</span><strong>{{ isset($kpi['delivery_rate']) ? number_format($kpi['delivery_rate'], 1).'%' : 'Unavailable' }}</strong><small>{{ number_format((int) ($kpi['delivered_in_cohort'] ?? 0)) }} reported delivered</small></div></a>
        <a class="analytics-summary-card analytics-engagement-card" href="{{ route('activity.records', ['metric' => 'opened', 'days' => $days, 'basis' => 'sent']) }}"><div class="analytics-card-icon"><i class="fas fa-envelope-open" aria-hidden="true"></i></div><div><span class="analytics-card-label">Open rate</span><strong>{{ isset($kpi['open_rate']) ? number_format($kpi['open_rate'], 1).'%' : 'Unavailable' }}</strong><small>{{ number_format((int) ($kpi['opened_in_cohort'] ?? 0)) }} opened</small></div></a>
        <a class="analytics-summary-card analytics-engagement-card" href="{{ route('activity.records', ['metric' => 'clicked', 'days' => $days, 'basis' => 'sent']) }}"><div class="analytics-card-icon"><i class="fas fa-mouse-pointer" aria-hidden="true"></i></div><div><span class="analytics-card-label">Click rate</span><strong>{{ isset($kpi['click_rate']) ? number_format($kpi['click_rate'], 1).'%' : 'Unavailable' }}</strong><small>{{ number_format((int) ($kpi['clicked_in_cohort'] ?? 0)) }} clicked</small></div></a>
    </div>

    <div class="analytics-chart-pair">
        <section class="analytics-panel analytics-trend-chart" aria-labelledby="analytics-trend-title">
            <div class="analytics-panel-heading"><div><h3 id="analytics-trend-title">Delivery and engagement trend</h3><p>Daily event counts from {{ $dailyRows->first()['label'] ?? 'the period start' }} to {{ $dailyRows->last()['label'] ?? 'today' }}</p></div><details class="analytics-range wb-menu">
                    <summary id="analytics-filter" class="btn btn-primary" aria-label="Filter date range, last {{ $days }} days"><i class="fas fa-filter" aria-hidden="true"></i> Filter &middot; {{ $days }} days</summary>
                    <form class="wb-popover" action="{{ route('activity.show') }}" method="get" aria-label="Date range">
                        @if ($recipient !== '')<input type="hidden" name="recipient" value="{{ $recipient }}">@endif
                        @foreach ([7, 30, 90] as $choice)
                            <button id="analytics-filter-{{ $choice }}" type="submit" name="days" value="{{ $choice }}" @if($days === $choice) aria-current="true" @endif>Last {{ $choice }} days @if($days === $choice)<i class="fas fa-check" aria-hidden="true"></i>@endif</button>
                        @endforeach
                    </form>
                </details></div>
            <a class="analytics-chart-scroll" href="{{ route('activity.trend', ['days' => $days]) }}" aria-label="Open daily delivery and engagement report"><svg viewBox="0 0 800 270" role="img" aria-label="Daily sent, delivered, opened and clicked counts with date and count axes">
                @for($tick = 0; $tick <= 4; $tick++)
                    @php $y = 220 - $tick * 46; @endphp
                    <line class="analytics-axis-grid" x1="48" y1="{{ $y }}" x2="760" y2="{{ $y }}" />
                    <text class="analytics-axis-label" x="37" y="{{ $y + 3 }}" text-anchor="end">{{ number_format($axisTop * $tick / 4) }}</text>
                @endfor
                @foreach($dailyRows as $index => $row)
                    @if($index % $labelStep === 0 || $index === $pointCount - 1)
                        @php $x = 48 + ($pointCount <= 1 ? 0 : $index * 712 / ($pointCount - 1)); @endphp
                        <text class="analytics-axis-label" x="{{ $x }}" y="244" text-anchor="{{ $index === 0 ? 'start' : ($index === $pointCount - 1 ? 'end' : 'middle') }}">{{ $row['label'] }}</text>
                    @endif
                @endforeach
                @foreach($series as $key => $label)<polyline class="analytics-series analytics-series-{{ $key }}" points="{{ $axisPoints[$key] }}" />@endforeach
                @foreach($dailyRows as $row)<g data-analytics-day="{{ $row['date'] }}"><desc>{{ $row['date'] }}@foreach($series as $key => $label), {{ $label }} {{ number_format((int) $row[$key]) }}@endforeach</desc></g>@endforeach
            </svg></a>
            <div class="analytics-legend" aria-label="Chart legend">@foreach($series as $key => $label)<a href="{{ route('activity.records', ['metric' => $key, 'days' => $days]) }}"><span class="analytics-legend-{{ $key }}">{{ $label }}</span></a>@endforeach</div>
        </section>

        @include('workbench.rate-radar', ['panelClass' => 'analytics-panel', 'currentLabel' => "Last $days days",
            'previousLabel' => "Previous $days days", 'reportRoute' => 'activity.records', 'periodFilter' => ['days' => $days]])
    </div>

    <div class="analytics-insight-grid">
        <section class="analytics-panel analytics-forms-card" aria-labelledby="analytics-forms-title">
            <div class="analytics-panel-heading">
                <h3 id="analytics-forms-title">Form conversion</h3>
            </div>
            <a class="analytics-conversion-summary" href="{{ $formDestination }}">
                <span class="analytics-conversion-gauge">
                    <svg viewBox="0 0 160 94" aria-hidden="true">
                        <path class="analytics-dial-track" d="M12 80a68 68 0 0 1 136 0"/>
                        @if ($confirmationRate > 0)
                            <path class="analytics-dial-fill" d="M12 80a68 68 0 0 1 136 0" pathLength="100" stroke-dasharray="{{ min(100, $confirmationRate) }} 100"/>
                        @endif
                    </svg>
                    <span class="analytics-dial-label"><strong>{{ $confirmationRate === null ? '—' : number_format($confirmationRate, 1).'%' }}</strong><small>confirmed</small></span>
                </span>
                <span class="analytics-conversion-counts">
                    <span>Submissions <strong>{{ number_format($conversion['submitted']) }}</strong><i aria-hidden="true" style="--length:{{ $conversion['submitted'] ? 100 : 0 }}%"></i></span>
                    <span>Confirmations <strong>{{ number_format($conversion['cohort_confirmed']) }}</strong><i aria-hidden="true" style="--length:{{ $confirmationRate ?? 0 }}%"></i></span>
                </span>
            </a>
        </section>

        <section class="analytics-panel analytics-campaign-card" aria-labelledby="analytics-campaign-title">
            <div class="analytics-panel-heading">
                <div><h3 id="analytics-campaign-title"><a class="analytics-comparison-target" href="{{ route('activity.campaigns', ['days' => $days]) }}">Campaign comparison</a></h3><p>Top campaigns by emails sent</p></div>
            </div>
            <div class="analytics-campaign-bars">
                @forelse($topCampaigns as $campaign)
                    <a class="analytics-campaign-bar-row" href="{{ route('sendportal.campaigns.reports.index', $campaign['id']) }}">
                        <span class="analytics-campaign-bar-heading"><span>{{ $campaign['name'] }}</span><strong>{{ number_format($campaign['sent']) }} sent</strong></span>
                        <span class="analytics-signal-track" aria-hidden="true"><span style="width:{{ $campaign['sent'] / $campaignMax * 100 }}%"></span></span>
                    </a>
                @empty
                    <p class="analytics-empty">No campaign emails sent in this period.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
