@php
    $workspaceId = (int) $workspace;
    $period = in_array((int) $period, [3, 6, 12], true) ? (int) $period : 6;
    $search = (string) ($search ?? '');
    $monthItems = collect($months ?? []);
    $deliveryRate = isset($delivery_rate) ? max(0, min(100, (float) $delivery_rate)) : null;
    $openRate = isset($open_rate) ? max(0, min(100, (float) $open_rate)) : null;
    $metricLabels = ['sent' => 'Sent', 'delivered' => 'Delivered', 'subscribed' => 'Subscribed', 'unsubscribed' => 'Unsubscribed'];
    $metricIcons = ['sent' => 'fa-paper-plane', 'delivered' => 'fa-check-circle', 'subscribed' => 'fa-user-plus', 'unsubscribed' => 'fa-user-minus'];
    $metricItems = $metrics ?? [];
    $geographyItems = collect($geography ?? []);
    $performanceItems = $performance ?? collect();
    $performanceCount = method_exists($performanceItems, 'total') ? $performanceItems->total() : $performanceItems->count();
    $currentPage = method_exists($performanceItems, 'currentPage') ? $performanceItems->currentPage() : 1;
@endphp

<div class="workbench-overview dashboard-overview" data-dashboard data-workspace="{{ $workspaceId }}" @isset($revision) data-revision="{{ $revision }}" @endisset>
    <section class="dashboard-welcome" aria-label="Welcome">
        <div class="dashboard-welcome-copy">
            <div class="dashboard-welcome-live">
                @unless(isset($revision))
                    <span id="overview-live" data-workspace="{{ $workspaceId }}"
                        data-channel="workspaces.{{ $workspaceId }}.users.{{ auth()->id() }}"
                        data-key="{{ config('broadcasting.connections.reverb.key') }}"
                        data-token="{{ csrf_token() }}"
                        data-snapshot="{{ route('activity.overview', ['workspace' => $workspaceId, 'dashboard' => 1, 'q' => $search, 'period' => $period, 'page' => $currentPage]) }}">
                        <small id="overview-status" role="status">Connecting&hellip;</small>
                    </span>
                @endunless
            </div>
            <h2>Hi, {{ auth()->user()->name }} <span aria-hidden="true">👋</span></h2>
            <p>Track campaign delivery and see how your audience responds.</p>
            <a class="overview-primary-link" href="{{ route('sendportal.campaigns.create') }}">Create new campaign <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="dashboard-welcome-art" aria-hidden="true">
            @for ($row = 0; $row < 5; $row++)
                @for ($col = 0; $col < 11; $col++)
                    <span style="--art-row:{{ $row }};--art-col:{{ $col }}"></span>
                @endfor
            @endfor
        </div>
    </section>

    <div class="dashboard-main-grid">
        <section class="dashboard-metrics" data-dashboard-region="metrics" aria-label="Email metrics">
            @foreach ($metricLabels as $key => $label)
                @php
                    $metric = $metricItems[$key] ?? [];
                    $trend = array_values($metric['trend'] ?? []);
                    $trendMax = count($trend) ? max($trend) : 0;
                    $change = $metric['change'] ?? null;
                @endphp
                <a class="dashboard-metric" data-metric="{{ $key }}" data-chart-destination href="{{ route('dashboard.records', ['metric' => $key, 'month' => $current_month]) }}">
                    <div class="dashboard-metric-top"><span class="dashboard-metric-icon"><i class="fas {{ $metricIcons[$key] }}" aria-hidden="true"></i></span><span class="dashboard-metric-label">{{ $label }}</span></div>
                    <div class="dashboard-metric-bottom">
                        <div><strong>{{ number_format((int) ($metric['value'] ?? 0)) }}</strong>
                            <span class="dashboard-metric-period">This month</span>
                            @if ($change !== null)
                                <span class="dashboard-metric-change {{ $change < 0 ? 'is-negative' : 'is-positive' }}">{{ $change > 0 ? '+' : '' }}{{ number_format((float) $change, 1) }}%</span>
                            @else
                                <span class="dashboard-metric-change is-neutral">No prior period</span>
                            @endif
                        </div>
                        @if (count($trend) > 1)
                            <span class="dashboard-sparkline" role="img" aria-label="{{ $label }} trend over {{ count($trend) }} months">@foreach($trend as $value)<span style="height:{{ 2 + (int) $value / max(1, $trendMax) * 98 }}%"></span>@endforeach</span>
                        @else
                            <span class="dashboard-sparkline-empty" aria-hidden="true"></span>
                        @endif
                    </div>
                </a>
            @endforeach
        </section>

        <section class="dashboard-panel dashboard-chart" data-dashboard-region="chart" aria-labelledby="dashboard-chart-title">
            <div class="dashboard-panel-header dashboard-chart-header">
                <div><h3 id="dashboard-chart-title">Monthly performance</h3><p>Share of monthly events</p></div>
                <form class="dashboard-period-form" action="{{ route('sendportal.dashboard') }}" method="get">
                    @if ($search !== '')<input type="hidden" name="q" value="{{ $search }}">@endif
                    <label class="sr-only" for="dashboard-period">Time period</label>
                    <select id="dashboard-period" name="period" aria-label="Time period">
                        @foreach ([3, 6, 12] as $choice)<option value="{{ $choice }}" @selected($period === $choice)>Last {{ $choice }} months</option>@endforeach
                    </select>
                    <noscript><button type="submit">Apply</button></noscript>
                </form>
            </div>
            <div class="dashboard-chart-area" role="group" aria-label="Share of monthly events by sent, delivered and opened type">
                <div class="dashboard-chart-gridlines" aria-hidden="true">@foreach([100, 75, 50, 25, 0] as $tick)<span><small>{{ $tick }}%</small></span>@endforeach</div>
                @forelse ($monthItems as $month)
                    @php
                        $monthTotal = (int) ($month['sent'] ?? 0) + (int) ($month['delivered'] ?? 0) + (int) ($month['opened'] ?? 0);
                    @endphp
                    <div class="dashboard-chart-month">
                        <div class="dashboard-chart-stack">
                            @foreach(['sent', 'delivered', 'opened'] as $event)
                                @if($month[$event] > 0)
                                    <a class="is-{{ $event }}" data-chart-destination href="{{ route('dashboard.records', ['metric' => $event, 'month' => $month['month']]) }}" style="height:{{ $month[$event] / $monthTotal * 100 }}%" aria-label="{{ $month['month'] }}: {{ $month[$event] }} {{ $event }}"></a>
                                @endif
                            @endforeach
                        </div>
                        <a class="dashboard-chart-month-label" data-chart-destination href="{{ route('dashboard.records', ['metric' => 'sent', 'month' => $month['month']]) }}" aria-label="Emails sent in {{ $month['month'] }}">{{ $month['label'] }}</a>
                    </div>
                @empty
                    <p class="dashboard-chart-empty">No email activity for this period.</p>
                @endforelse
            </div>
            <div class="dashboard-chart-legend" aria-label="Chart legend">@foreach(['sent','delivered','opened'] as $event)<a data-chart-destination href="{{ route('dashboard.records', ['metric' => $event, 'months' => $period]) }}"><span class="is-{{ $event }}">{{ ucfirst($event) }}</span></a>@endforeach</div>
        </section>
    </div>

    <div class="dashboard-detail-grid">
        <section id="dashboard-performance" class="dashboard-panel dashboard-performance" data-dashboard-region="performance" aria-labelledby="dashboard-performance-title">
            <div class="dashboard-panel-header dashboard-performance-header">
                <div><h3 id="dashboard-performance-title"><a data-chart-destination href="{{ route('dashboard.records', ['metric' => 'sent', 'months' => $period, 'q' => $search, 'performance' => 1]) }}">Email performance</a></h3><p>{{ number_format($performanceCount) }} records</p></div>
            <form class="dashboard-search-form" method="get" action="{{ route('sendportal.dashboard') }}" role="search">
                <input type="hidden" name="period" value="{{ $period }}">
                <label class="sr-only" for="dashboard-search">Search recipient email</label>
                <i class="fas fa-search" aria-hidden="true"></i><input id="dashboard-search" type="search" name="q" value="{{ $search }}" placeholder="Search email address" autocomplete="off">
                <button type="submit" aria-label="Search recipients"><i class="fas fa-arrow-right" aria-hidden="true"></i></button>
            </form>
                <a title="Export underlying message counts as CSV" class="dashboard-export-link" href="{{ route('dashboard.export', ['q' => $search, 'period' => $period]) }}"><i class="fas fa-download" aria-hidden="true"></i> Export</a>
            </div>
            <div class="dashboard-table-scroll wb-records" tabindex="0" aria-label="Email performance records, scroll for more rows">
                <table class="dashboard-performance-table">
                    <thead><tr><th scope="col">Date</th><th scope="col">Email</th><th scope="col">Sent</th><th scope="col">Click rate</th><th scope="col">Delivery rate</th><th scope="col">Opt-out rate</th><th scope="col">Complaint rate</th></tr></thead>
                    <tbody>
                        @forelse ($performanceItems as $item)
                            <tr>
                                <td><time datetime="{{ $item->date }}">{{ substr($item->date, 0, 10) }}</time></td>
                                <th scope="row" title="{{ $item->email }}"><a class="dashboard-recipient-link" data-chart-destination href="{{ route('dashboard.records', ['metric' => 'sent', 'months' => $period, 'recipient' => $item->email]) }}"><span class="dashboard-contact-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($item->email, 0, 1)) }}</span>{{ $item->email }}</a></th>
                                <td>{{ number_format($item->sent) }}</td>
                                @foreach (['clicked', 'delivered', 'unsubscribed', 'complained'] as $field)
                                    <td title="{{ number_format($item->{$field}) }} of {{ number_format($item->sent) }} sent">{{ number_format(100 * $item->{$field} / $item->sent, 1) }}%</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td class="dashboard-table-empty" colspan="7">{{ $search !== '' ? 'No email records match your search.' : 'No email performance yet.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if (method_exists($performanceItems, 'links'))<div class="dashboard-pagination">{{ $performanceItems->appends(['q' => $search, 'period' => $period])->links() }}</div>@endif
        </section>

        <section class="dashboard-panel dashboard-geography" data-dashboard-region="geography" aria-labelledby="dashboard-geography-title">
            <div class="dashboard-panel-header"><div><h3 id="dashboard-geography-title">Geography</h3><p>Audience by country</p></div></div>
            <div class="dashboard-map" role="img" aria-label="Stylized world map; {{ $geographyItems->isEmpty() ? 'country locations unavailable' : 'country counts listed below' }}">
                <span class="dashboard-coastlines" aria-hidden="true"></span>
            </div>
            @if ($geographyItems->isNotEmpty())
                <div class="dashboard-country-list">
                    @foreach ($geographyItems->take(4) as $place)
                        <div><span>{{ $place['country'] ?? $place['name'] ?? 'Unknown' }}</span><strong>{{ number_format((int) ($place['count'] ?? 0)) }}</strong></div>
                    @endforeach
                </div>
            @else
                <p class="dashboard-geography-empty">Location data will appear when available.</p>
            @endif
            <div class="dashboard-gauges">
                @foreach ([['delivered', 'Delivery rate', $deliveryRate], ['opened', 'Open rate', $openRate]] as [$event, $label, $rate])
                    <a class="dashboard-gauge" data-chart-destination href="{{ route('dashboard.records', ['metric' => $event, 'month' => $current_month, 'basis' => 'sent']) }}"><svg viewBox="0 0 120 68" role="img" aria-label="{{ $label }}: {{ $rate === null ? 'unavailable' : number_format($rate, 1).' percent' }}"><path class="dashboard-gauge-track" d="M 12 59 A 48 48 0 0 1 108 59" pathLength="100"/><path class="dashboard-gauge-fill" d="M 12 59 A 48 48 0 0 1 108 59" pathLength="100" style="stroke-dasharray:{{ $rate ?? 0 }} 100"/></svg><strong>{{ $rate === null ? '—' : number_format($rate, 0).'%' }}</strong><span>{{ $label }}</span></a>
                @endforeach
            </div>
        </section>
    </div>
</div>
