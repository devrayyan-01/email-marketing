@php
    $growthLabels = json_decode($subscriberGrowthChartLabels, true) ?: [];
    $growthValues = json_decode($subscriberGrowthChartData, true) ?: [];
    $latestSubscribers = (int) (end($growthValues) ?: 0);
    $startingSubscribers = (int) ($growthValues[0] ?? 0);
    $subscriberChange = $latestSubscribers - $startingSubscribers;
    $growthStartLabel = isset($growthLabels[0]) ? \Carbon\Carbon::createFromFormat('d-m-Y', $growthLabels[0])->format('M j') : 'period start';
    $hasGrowthData = collect($growthValues)->contains(fn ($count) => (int) $count > 0);
    $campaignCount = $completedCampaigns->count();
    $sentTotal = $completedCampaigns->sum(fn ($campaign) => $campaignStats[$campaign->id]['counts']['sent'] ?? 0);
    $openTotal = $completedCampaigns->sum(fn ($campaign) => $campaignStats[$campaign->id]['counts']['open'] ?? 0);
    $openRate = $sentTotal ? $openTotal / $sentTotal * 100 : 0;
    $chartCampaigns = $completedCampaigns->sortByDesc('created_at')->take(6)->reverse()->values();
    $comparisonLabels = $chartCampaigns->pluck('name')->all();
    $comparisonSent = $chartCampaigns->map(fn ($campaign) => (int) ($campaignStats[$campaign->id]['counts']['sent'] ?? 0))->all();
    $comparisonOpened = $chartCampaigns->map(fn ($campaign) => (int) ($campaignStats[$campaign->id]['counts']['open'] ?? 0))->all();
    $comparisonClicked = $chartCampaigns->map(fn ($campaign) => (int) ($campaignStats[$campaign->id]['counts']['click'] ?? 0))->all();
    $chartData = [
        'growthLabels' => $growthLabels,
        'growthValues' => $growthValues,
        'campaignLabels' => $comparisonLabels,
        'sent' => $comparisonSent,
        'opened' => $comparisonOpened,
        'clicked' => $comparisonClicked,
    ];
@endphp

<div class="workbench-overview" data-workspace="{{ auth()->user()->currentWorkspaceId() }}" @isset($revision) data-revision="{{ $revision }}" @endisset>
    <div class="overview-intro">
        <div class="overview-title-row">
            <h2>Campaign performance</h2>
            @unless(isset($revision))
                <span id="overview-live" data-workspace="{{ auth()->user()->currentWorkspaceId() }}"
                    data-channel="workspaces.{{ auth()->user()->currentWorkspaceId() }}.users.{{ auth()->id() }}"
                    data-key="{{ config('broadcasting.connections.reverb.key') }}" data-token="{{ csrf_token() }}"
                    data-snapshot="{{ route('activity.overview', auth()->user()->currentWorkspaceId()) }}">
                    <small id="overview-status" role="status">Connecting&hellip;</small>
                </span>
            @endunless
        </div>
        <a class="overview-primary-link" href="{{ route('sendportal.campaigns.create') }}">
            <i class="fas fa-plus" aria-hidden="true"></i> Create campaign
        </a>
    </div>

    <div class="overview-kpis" aria-label="Workspace key metrics">
        <div class="overview-kpi">
            <span class="overview-kpi-icon"><i class="fas fa-users" aria-hidden="true"></i></span>
            <strong>{{ number_format($latestSubscribers) }}</strong>
            <span>Subscribers</span>
            <small>{{ $subscriberChange >= 0 ? '+' : '' }}{{ number_format($subscriberChange) }} since {{ $growthStartLabel }}</small>
        </div>
        <div class="overview-kpi">
            <span class="overview-kpi-icon"><i class="fas fa-paper-plane" aria-hidden="true"></i></span>
            <strong>{{ number_format($campaignCount) }}</strong>
            <span>Completed campaigns</span>
            <small>Across this workspace</small>
        </div>
        <div class="overview-kpi">
            <span class="overview-kpi-icon"><i class="fas fa-envelope" aria-hidden="true"></i></span>
            <strong>{{ number_format($sentTotal) }}</strong>
            <span>Emails sent</span>
            <small>From completed campaigns</small>
        </div>
        <div class="overview-kpi">
            <span class="overview-kpi-icon"><i class="fas fa-chart-line" aria-hidden="true"></i></span>
            <strong>{{ number_format($openRate, 1) }}%</strong>
            <span>Open rate</span>
            <small>{{ number_format($openTotal) }} opens</small>
        </div>
    </div>

    <div class="overview-chart-grid">
        <section class="overview-panel overview-chart-panel" aria-labelledby="growth-title">
            <div class="overview-panel-heading">
                <div>
                    <h3 id="growth-title">Subscriber growth</h3>
                    <p>Active subscribers · last 30 days</p>
                </div>
                <span class="overview-panel-icon"><i class="fas fa-chart-area" aria-hidden="true"></i></span>
            </div>
            @if ($hasGrowthData)
                <div class="overview-chart-wrap">
                    <canvas id="growthChart" aria-describedby="growthChart-values" role="img" aria-label="Line chart showing active subscriber totals over the last 30 days"></canvas>
                </div>
                <ul id="growthChart-values" class="sr-only">@foreach($growthLabels as $index => $label)<li>{{ $label }}: Subscribers {{ number_format((int) ($growthValues[$index] ?? 0)) }}</li>@endforeach</ul>
            @else
                <div class="overview-empty-chart">
                    @include('workbench.empty', ['message' => 'No lead activity yet'])
                </div>
            @endif
        </section>
        <section class="overview-panel overview-chart-panel" aria-labelledby="comparison-title">
            <div class="overview-panel-heading">
                <div>
                    <h3 id="comparison-title">Campaign reach</h3>
                    <p>Last {{ $chartCampaigns->count() }} completed campaigns</p>
                </div>
                <span class="overview-panel-icon"><i class="fas fa-chart-bar" aria-hidden="true"></i></span>
            </div>
            @if ($chartCampaigns->count())
                <div class="overview-chart-wrap">
                    <canvas id="campaignComparisonChart" aria-describedby="campaignComparisonChart-values" role="img" aria-label="Bar chart comparing sent, opened and clicked counts across recent completed campaigns"></canvas>
                </div>
                <ul id="campaignComparisonChart-values" class="sr-only">@foreach($comparisonLabels as $index => $label)<li>{{ $label }}: Sent {{ number_format($comparisonSent[$index]) }}, opened {{ number_format($comparisonOpened[$index]) }}, clicked {{ number_format($comparisonClicked[$index]) }}</li>@endforeach</ul>
            @else
                <div class="overview-empty-chart">
                    @include('workbench.empty', ['message' => 'No completed campaigns yet'])
                </div>
            @endif
        </section>
    </div>

    <nav class="wb-inline-actions" aria-label="Dashboard lists">
        <a class="btn btn-light" href="{{ route('sendportal.campaigns.sent') }}">Completed campaigns</a>
        <a class="btn btn-light" href="{{ route('sendportal.subscribers.index') }}">All leads</a>
    </nav>
</div>

<script id="overview-chart-data" type="application/json">@json($chartData)</script>
