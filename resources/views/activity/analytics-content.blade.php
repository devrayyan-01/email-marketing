@php
    $dailyRows = collect($daily ?? []);
    $formRows = collect($forms ?? []);
    $campaignRows = collect($campaigns ?? []);
    $kpi = $kpis ?? [];
    $conversion = $conversions ?? [];
    $series = ['sent' => 'Sent', 'delivered' => 'Delivered', 'opened' => 'Opened', 'clicked' => 'Clicked'];
    $dailyMax = max(0, ...$dailyRows->flatMap(fn ($row) => collect(array_keys($series))->map(fn ($key) => (int) ($row[$key] ?? 0)))->all());
    $axisTop = max(4, (int) ceil($dailyMax / 4) * 4);
    $pointCount = $dailyRows->count();
    $labelStep = max(1, (int) ceil(max(1, $pointCount - 1) / 6));
    $axisPoints = collect($series)->mapWithKeys(fn ($label, $key) => [$key => $dailyRows->map(fn ($row, $index) => round(48 + ($pointCount <= 1 ? 0 : $index * 712 / ($pointCount - 1)), 1).','.round(220 - ((int) ($row[$key] ?? 0) * 184 / $axisTop), 1))->implode(' ')]);
    $confirmationRate = $conversion['confirmation_rate'] ?? null;
    $campaignMax = max(1, (int) $campaignRows->max('sent'));
    $formDestination = auth()->user()->ownsCurrentWorkspace() ? route('audience.index') : route('sendportal.subscribers.index');
@endphp

<div id="analytics-content" data-workspace="{{ $workspace->id }}" data-revision="{{ $revision ?? $counts['revision'] ?? 0 }}" data-days="{{ $days }}">
    <div class="analytics-summary-grid">
        <a class="analytics-summary-card analytics-delivery-card" href="{{ route('sendportal.messages.index') }}"><div class="analytics-card-icon"><i class="fas fa-paper-plane" aria-hidden="true"></i></div><div><span class="analytics-card-label">Emails sent</span><strong>{{ number_format((int) ($kpi['sent'] ?? 0)) }}</strong><small>Within {{ $days }} days</small></div></a>
        <a class="analytics-summary-card analytics-delivery-card" href="{{ route('sendportal.messages.index') }}"><div class="analytics-card-icon"><i class="fas fa-check" aria-hidden="true"></i></div><div><span class="analytics-card-label">Delivery rate</span><strong>{{ isset($kpi['delivery_rate']) ? number_format($kpi['delivery_rate'], 1).'%' : 'Unavailable' }}</strong><small>{{ number_format((int) ($kpi['delivered'] ?? 0)) }} reported delivered</small></div></a>
        <a class="analytics-summary-card analytics-engagement-card" href="{{ route('sendportal.messages.index') }}"><div class="analytics-card-icon"><i class="fas fa-envelope-open" aria-hidden="true"></i></div><div><span class="analytics-card-label">Open rate</span><strong>{{ isset($kpi['open_rate']) ? number_format($kpi['open_rate'], 1).'%' : 'Unavailable' }}</strong><small>{{ number_format((int) ($kpi['opened'] ?? 0)) }} opened</small></div></a>
        <a class="analytics-summary-card analytics-engagement-card" href="{{ route('sendportal.messages.index') }}"><div class="analytics-card-icon"><i class="fas fa-mouse-pointer" aria-hidden="true"></i></div><div><span class="analytics-card-label">Click rate</span><strong>{{ isset($kpi['click_rate']) ? number_format($kpi['click_rate'], 1).'%' : 'Unavailable' }}</strong><small>{{ number_format((int) ($kpi['clicked'] ?? 0)) }} clicked</small></div></a>
    </div>

    <section class="analytics-panel analytics-trend-chart" aria-labelledby="analytics-trend-title">
        <div class="analytics-panel-heading"><div><span class="analytics-panel-kicker">Email activity</span><h3 id="analytics-trend-title">Delivery and engagement trend</h3><p>Daily event counts from {{ $dailyRows->first()['label'] ?? 'the period start' }} to {{ $dailyRows->last()['label'] ?? 'today' }}</p></div><span class="analytics-period-pill">Last {{ $days }} days</span></div>
        <div class="analytics-chart-scroll"><svg viewBox="0 0 800 270" role="img" aria-label="Daily sent, delivered, opened and clicked counts with date and count axes">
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
        </svg></div>
        <div class="analytics-legend" aria-label="Chart legend">@foreach($series as $key => $label)<span class="analytics-legend-{{ $key }}">{{ $label }}</span>@endforeach</div>
    </section>

    <div class="analytics-insight-grid">
        <section class="analytics-panel analytics-forms-card" aria-labelledby="analytics-forms-title">
            <div class="analytics-panel-heading"><div><span class="analytics-panel-kicker">Audience growth</span><h3 id="analytics-forms-title">Form conversion</h3><p>Confirmations from submissions requested in this period</p></div>@if(auth()->user()->ownsCurrentWorkspace())<a class="analytics-source-link" href="{{ route('audience.index') }}">Manage forms <i class="fas fa-arrow-right" aria-hidden="true"></i></a>@else<a class="analytics-source-link" href="{{ route('sendportal.subscribers.index') }}">View subscribers <i class="fas fa-arrow-right" aria-hidden="true"></i></a>@endif</div>
            <div class="analytics-conversion-visual">
                <a class="analytics-funnel" href="{{ $formDestination }}" aria-label="Open {{ auth()->user()->ownsCurrentWorkspace() ? 'form management' : 'subscribers' }}. {{ number_format((int) ($conversion['submitted'] ?? 0)) }} submissions requested; {{ number_format((int) ($conversion['cohort_confirmed'] ?? 0)) }} of those confirmed; confirmation rate {{ $confirmationRate === null ? 'unavailable' : number_format($confirmationRate, 1).' percent' }}.">
                    <span class="analytics-funnel-stage"><span><span>Submitted</span><strong>{{ number_format((int) ($conversion['submitted'] ?? 0)) }}</strong></span><span class="analytics-funnel-track"><span style="width:{{ (int) ($conversion['submitted'] ?? 0) > 0 ? 100 : 0 }}%"></span></span></span>
                    <span class="analytics-funnel-stage is-confirmed"><span><span>Confirmed from these submissions</span><strong>{{ number_format((int) ($conversion['cohort_confirmed'] ?? 0)) }}</strong></span><span class="analytics-funnel-track"><span style="width:{{ max(0,min(100,(float) ($confirmationRate ?? 0))) }}%"></span></span></span>
                </a>
                <a class="analytics-confirmation-ring{{ $confirmationRate === null ? ' is-unavailable' : '' }}" href="{{ $formDestination }}" aria-label="Confirmation rate {{ $confirmationRate === null ? 'unavailable' : number_format($confirmationRate, 1).' percent' }}. Open {{ auth()->user()->ownsCurrentWorkspace() ? 'form management' : 'subscribers' }}."><span class="analytics-ring-mark" style="--ring-rate:{{ max(0,min(100,(float) ($confirmationRate ?? 0))) }}%"><span><strong>{{ $confirmationRate === null ? 'Unavailable' : number_format($confirmationRate, 1).'%' }}</strong><small>confirmed</small></span></span></a>
            </div>
            <p class="analytics-method-note">{{ $confirmationRate === null ? 'Confirmation rate unavailable without submissions.' : number_format($confirmationRate, 1).'% confirmed, including confirmations after the selected period.' }} {{ number_format((int) ($conversion['confirmed'] ?? 0)) }} confirmations occurred during these {{ $days }} days.</p>
            <div class="analytics-form-bars" aria-label="Confirmation rate by form"><h4>By form</h4>
                <div class="analytics-form-bar-list wb-records" tabindex="0" aria-label="Form conversion chart, scroll for more forms">
                    @forelse($formRows as $form)
                        <a class="analytics-form-bar-row" href="{{ auth()->user()->ownsCurrentWorkspace() ? route('audience.index').'#audience-form-'.$form['id'] : route('sendportal.subscribers.index') }}" aria-label="{{ $form['name'] }}: {{ number_format((int) $form['submitted']) }} submitted, {{ number_format((int) $form['confirmed']) }} confirmed, rate {{ $form['confirmation_rate'] === null ? 'unavailable' : number_format($form['confirmation_rate'], 1).' percent' }}. Open {{ auth()->user()->ownsCurrentWorkspace() ? 'this form in management' : 'subscribers' }}."><span class="analytics-form-bar-heading"><span>{{ $form['name'] }}</span><strong>{{ $form['confirmation_rate'] === null ? 'Unavailable' : number_format($form['confirmation_rate'], 1).'%' }}</strong></span><span class="analytics-form-bar-track" aria-hidden="true"><span style="width:{{ max(0,min(100,(float) ($form['confirmation_rate'] ?? 0))) }}%"></span></span><small>{{ number_format((int) $form['submitted']) }} submitted · {{ number_format((int) $form['confirmed']) }} confirmed</small></a>
                    @empty
                        <p class="analytics-empty">No signup forms in this workspace.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="analytics-panel analytics-campaign-card" aria-labelledby="analytics-campaign-title">
            <div class="analytics-panel-heading"><div><span class="analytics-panel-kicker">Campaigns</span><h3 id="analytics-campaign-title">Campaign comparison</h3><p>Sent-message cohorts in the selected period</p></div><a class="analytics-source-link" href="{{ route('sendportal.campaigns.index') }}">All campaigns <i class="fas fa-arrow-right" aria-hidden="true"></i></a></div>
            <div class="analytics-campaign-legend" aria-hidden="true"><span class="is-sent">Sent</span><span class="is-opened">Opened</span><span class="is-clicked">Clicked</span></div>
            <div class="analytics-campaign-bars wb-records" tabindex="0" aria-label="Campaign comparison chart, scroll for more campaigns">
                @forelse($campaignRows as $campaign)
                    <a class="analytics-campaign-bar-row" href="{{ route('sendportal.campaigns.status', $campaign['id']) }}" aria-label="Open {{ $campaign['name'] }}: {{ number_format((int) $campaign['sent']) }} sent, {{ number_format((int) $campaign['opened']) }} opened, {{ number_format((int) $campaign['clicked']) }} clicked; open rate {{ $campaign['open_rate'] === null ? 'unavailable' : number_format($campaign['open_rate'], 1).' percent' }}, click rate {{ $campaign['click_rate'] === null ? 'unavailable' : number_format($campaign['click_rate'], 1).' percent' }}, {{ number_format((int) $campaign['bounced']) }} bounced, {{ number_format((int) $campaign['complained']) }} complained"><span class="analytics-campaign-bar-heading"><span>{{ $campaign['name'] }}</span><strong>{{ number_format((int) $campaign['sent']) }} sent</strong></span><span class="analytics-campaign-bar-series" aria-hidden="true"><span class="is-sent" style="width:{{ (int) $campaign['sent'] / $campaignMax * 100 }}%"></span><span class="is-opened" style="width:{{ (int) $campaign['opened'] / $campaignMax * 100 }}%"></span><span class="is-clicked" style="width:{{ (int) $campaign['clicked'] / $campaignMax * 100 }}%"></span></span><span class="analytics-campaign-bar-caption"><span>Open {{ $campaign['open_rate'] === null ? 'unavailable' : number_format($campaign['open_rate'], 1).'%' }}</span><span>Click {{ $campaign['click_rate'] === null ? 'unavailable' : number_format($campaign['click_rate'], 1).'%' }}</span><span>{{ number_format((int) $campaign['bounced']) }} bounced · {{ number_format((int) $campaign['complained']) }} complained</span></span></a>
                @empty
                    <p class="analytics-empty">No campaigns in this workspace.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
