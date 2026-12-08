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
@endphp

<div id="analytics-content" data-workspace="{{ $workspace->id }}" data-revision="{{ $revision ?? $counts['revision'] ?? 0 }}" data-days="{{ $days }}">
    <div class="analytics-summary-grid">
        <article class="analytics-summary-card analytics-delivery-card">
            <div class="analytics-card-icon"><i class="fas fa-paper-plane" aria-hidden="true"></i></div>
            <div><span class="analytics-card-label">Emails sent</span><strong>{{ number_format((int) ($kpi['sent'] ?? 0)) }}</strong><small>Within {{ $days }} days</small></div>
        </article>
        <article class="analytics-summary-card analytics-delivery-card">
            <div class="analytics-card-icon"><i class="fas fa-check" aria-hidden="true"></i></div>
            <div><span class="analytics-card-label">Delivery rate</span><strong>{{ isset($kpi['delivery_rate']) ? number_format($kpi['delivery_rate'], 1).'%' : '—' }}</strong><small>{{ number_format((int) ($kpi['delivered'] ?? 0)) }} reported delivered</small></div>
        </article>
        <article class="analytics-summary-card analytics-engagement-card">
            <div class="analytics-card-icon"><i class="fas fa-envelope-open" aria-hidden="true"></i></div>
            <div><span class="analytics-card-label">Open rate</span><strong>{{ isset($kpi['open_rate']) ? number_format($kpi['open_rate'], 1).'%' : '—' }}</strong><small>{{ number_format((int) ($kpi['opened'] ?? 0)) }} opened</small></div>
        </article>
        <article class="analytics-summary-card analytics-engagement-card">
            <div class="analytics-card-icon"><i class="fas fa-mouse-pointer" aria-hidden="true"></i></div>
            <div><span class="analytics-card-label">Click rate</span><strong>{{ isset($kpi['click_rate']) ? number_format($kpi['click_rate'], 1).'%' : '—' }}</strong><small>{{ number_format((int) ($kpi['clicked'] ?? 0)) }} clicked</small></div>
        </article>
    </div>

    <section class="analytics-panel analytics-trend-chart" aria-labelledby="analytics-trend-title">
        <div class="analytics-panel-heading"><div><span class="analytics-panel-kicker">Email activity</span><h3 id="analytics-trend-title">Delivery and engagement trend</h3><p>Daily event counts from {{ $dailyRows->first()['label'] ?? 'the period start' }} to {{ $dailyRows->last()['label'] ?? 'today' }}</p></div><span class="analytics-period-pill">Last {{ $days }} days</span></div>
        <div class="analytics-legend" aria-hidden="true">@foreach($series as $key => $label)<span class="analytics-legend-{{ $key }}">{{ $label }}</span>@endforeach</div>
        <div class="analytics-chart-scroll">
            <svg viewBox="0 0 800 270" role="img" aria-label="Daily sent, delivered, opened and clicked counts with date and count axes">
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
                @foreach($series as $key => $label)
                    <polyline class="analytics-series analytics-series-{{ $key }}" points="{{ $axisPoints[$key] }}" />
                @endforeach
            </svg>
        </div>
        <section aria-labelledby="analytics-daily-heading" id="analytics-chart-data" class="analytics-chart-data"><h4 id="analytics-daily-heading" class="analytics-data-title">Daily counts</h4><div class="analytics-table-scroll wb-records" tabindex="0" aria-label="Daily email activity counts, scroll for more rows"><table><thead><tr><th scope="col">Date</th>@foreach($series as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead><tbody>@foreach($dailyRows as $row)<tr><th scope="row">{{ $row['date'] }}</th>@foreach($series as $key => $label)<td>{{ number_format((int) ($row[$key] ?? 0)) }}</td>@endforeach</tr>@endforeach</tbody></table></div></section>
    </section>

    <div class="analytics-insight-grid">
        <section class="analytics-panel analytics-forms-card" aria-labelledby="analytics-forms-title">
            <div class="analytics-panel-heading"><div><span class="analytics-panel-kicker">Audience growth</span><h3 id="analytics-forms-title">Form results</h3><p>Submissions and confirmations</p></div><span class="analytics-panel-icon"><i class="fas fa-clipboard-check" aria-hidden="true"></i></span></div>
            <div class="analytics-conversion-summary"><div><span>Submissions</span><strong>{{ number_format((int) ($conversion['submitted'] ?? 0)) }}</strong></div><div><span>Confirmed</span><strong>{{ number_format((int) ($conversion['confirmed'] ?? 0)) }}</strong></div><div><span>Confirmation rate</span><strong>{{ $confirmationRate === null ? '—' : number_format($confirmationRate, 1).'%' }}</strong></div></div>
            <div class="analytics-conversion-track" role="img" aria-label="Confirmation conversion: {{ $confirmationRate === null ? 'unavailable' : number_format($confirmationRate, 1).' percent' }}"><span style="width:{{ max(0, min(100, (float) ($confirmationRate ?? 0))) }}%"></span></div>
            <p class="analytics-method-note">{{ number_format((int) ($conversion['cohort_confirmed'] ?? 0)) }} of the submissions requested in this period confirmed, including later confirmations.</p>
            <div class="analytics-breakdown"><h4>By form</h4>
                @forelse($formRows as $form)
                    <div class="analytics-breakdown-row"><span title="{{ $form['name'] }}">{{ $form['name'] }}</span><div><strong>{{ number_format((int) $form['submitted']) }}</strong><small>submitted</small></div><div><strong>{{ $form['confirmation_rate'] === null ? '—' : number_format($form['confirmation_rate'], 1).'%' }}</strong><small>confirmed</small></div></div>
                @empty
                    <p class="analytics-empty">No form submissions in this period.</p>
                @endforelse
            </div>
        </section>
        <section class="analytics-panel analytics-campaign-card" aria-labelledby="analytics-campaign-title">
            <div class="analytics-panel-heading"><div><span class="analytics-panel-kicker">Campaigns</span><h3 id="analytics-campaign-title">Performance breakdown</h3><p>Sending and engagement by campaign</p></div><span class="analytics-panel-icon"><i class="fas fa-chart-bar" aria-hidden="true"></i></span></div>
            <div class="analytics-campaign-table analytics-table-scroll wb-records" tabindex="0" aria-label="Campaign performance table, scroll for more rows"><table><thead><tr><th scope="col">Campaign</th><th scope="col">Sent</th><th scope="col">Delivery</th><th scope="col">Open</th><th scope="col">Click</th></tr></thead><tbody>
                @forelse($campaignRows as $campaign)
                    <tr><th scope="row" title="{{ $campaign['name'] }}">{{ $campaign['name'] }}</th><td>{{ number_format((int) $campaign['sent']) }}</td><td>{{ $campaign['delivery_rate'] === null ? '—' : number_format($campaign['delivery_rate'], 1).'%' }}</td><td>{{ $campaign['open_rate'] === null ? '—' : number_format($campaign['open_rate'], 1).'%' }}</td><td>{{ $campaign['click_rate'] === null ? '—' : number_format($campaign['click_rate'], 1).'%' }}</td></tr>
                @empty
                    <tr><td class="analytics-empty" colspan="5">No campaign sends in this period.</td></tr>
                @endforelse
            </tbody></table></div>
            <section aria-labelledby="analytics-issues-heading" id="analytics-campaign-detail" class="analytics-campaign-detail"><h4 id="analytics-issues-heading" class="analytics-data-title">Delivery and engagement counts</h4><div class="analytics-table-scroll wb-records" tabindex="0" aria-label="Campaign delivery issues and engagement counts, scroll for more rows"><table><thead><tr><th scope="col">Campaign</th><th scope="col">Delivered</th><th scope="col">Opened</th><th scope="col">Clicked</th><th scope="col">Bounced</th><th scope="col">Complained</th></tr></thead><tbody>@forelse($campaignRows as $campaign)<tr><th scope="row">{{ $campaign['name'] }}</th>@foreach(['delivered','opened','clicked','bounced','complained'] as $field)<td>{{ number_format((int) ($campaign[$field] ?? 0)) }}</td>@endforeach</tr>@empty<tr><td colspan="6">@include('workbench.empty', ['message' => 'No campaign sends in this period'])</td></tr>@endforelse</tbody></table></div></section>
        </section>
    </div>
</div>
