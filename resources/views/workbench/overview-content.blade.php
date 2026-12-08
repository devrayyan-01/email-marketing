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
                    <canvas id="growthChart" role="img" aria-label="Line chart showing active subscriber totals over the last 30 days"></canvas>
                </div>
                <div class="overview-chart-data">
                    <h4>Subscriber data</h4>
                    <div class="wb-records overview-data-scroll" tabindex="0" aria-label="Daily subscriber data, scroll for more rows">
                        <table class="overview-chart-table">
                            <caption>Daily active subscriber totals</caption>
                            <thead><tr><th scope="col">Date</th><th scope="col">Subscribers</th></tr></thead>
                            <tbody>
                                @foreach ($growthLabels as $index => $label)
                                    <tr>
                                        <td>{{ $label }}</td>
                                        <td>
                                            @if (isset($growthValues[$index]))
                                                {{ number_format($growthValues[$index]) }}
                                            @else
                                                @include('workbench.empty', ['message' => 'Subscriber count unavailable'])
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="overview-empty-chart">
                    @include('workbench.empty', ['message' => 'No subscriber activity yet'])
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
                    <canvas id="campaignComparisonChart" role="img" aria-label="Bar chart comparing sent, opened and clicked counts across recent completed campaigns"></canvas>
                </div>
                <div class="overview-chart-data">
                    <h4>Campaign data</h4>
                    <div class="wb-records overview-data-scroll" tabindex="0" aria-label="Campaign chart data, scroll for more rows">
                        <table class="overview-chart-table">
                            <caption>Sent, opened and clicked counts by campaign</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Campaign</th>
                                    <th scope="col">Sent</th>
                                    <th scope="col">Opened</th>
                                    <th scope="col">Clicked</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($chartCampaigns as $index => $campaign)
                                    <tr>
                                        <th scope="row">{{ $campaign->name }}</th>
                                        <td>{{ number_format($comparisonSent[$index]) }}</td>
                                        <td>{{ number_format($comparisonOpened[$index]) }}</td>
                                        <td>{{ number_format($comparisonClicked[$index]) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="overview-empty-chart">
                    @include('workbench.empty', ['message' => 'No completed campaigns yet'])
                </div>
            @endif
        </section>
    </div>

    <section class="overview-panel overview-table-panel" aria-labelledby="campaigns-title">
        <div class="overview-panel-heading">
            <div>
                <h3 id="campaigns-title">Completed campaigns</h3>
                <p>Delivery and engagement for completed sends · {{ number_format($campaignCount) }} records</p>
            </div>
            <a href="{{ route('sendportal.campaigns.index') }}">View all <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="wb-records overview-data-scroll" tabindex="0" aria-label="Completed campaigns, scroll for more rows">
            <table class="overview-table">
                <thead>
                    <tr>
                        <th scope="col">Campaign</th>
                        <th scope="col">Sent</th>
                        <th scope="col">Opened</th>
                        <th scope="col">Clicked</th>
                        <th scope="col">Created</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($completedCampaigns as $campaign)
                        <tr>
                            <td class="overview-table-name">
                                @if ($campaign->draft)
                                    <a href="{{ route('sendportal.campaigns.edit', $campaign->id) }}">{{ $campaign->name }}</a>
                                @elseif ($campaign->sent)
                                    <a href="{{ route('sendportal.campaigns.reports.index', $campaign->id) }}">{{ $campaign->name }}</a>
                                @else
                                    <a href="{{ route('sendportal.campaigns.status', $campaign->id) }}">{{ $campaign->name }}</a>
                                @endif
                            </td>
                            <td>@if (isset($campaignStats[$campaign->id]['counts']['sent'])){{ number_format($campaignStats[$campaign->id]['counts']['sent']) }}@else @include('workbench.empty', ['message' => 'Sent count unavailable']) @endif</td>
                            <td>@if (isset($campaignStats[$campaign->id]['ratios']['open'])){{ number_format($campaignStats[$campaign->id]['ratios']['open'] * 100, 1) }}%@else @include('workbench.empty', ['message' => 'Open rate unavailable']) @endif</td>
                            <td>@if (isset($campaignStats[$campaign->id]['ratios']['click'])){{ number_format($campaignStats[$campaign->id]['ratios']['click'] * 100, 1) }}%@else @include('workbench.empty', ['message' => 'Click rate unavailable']) @endif</td>
                            <td><span title="{{ $campaign->created_at }}">{{ $campaign->created_at->diffForHumans() }}</span></td>
                            <td>@include('sendportal::campaigns.partials.status')</td>
                            <td class="overview-row-actions">
                                @if ($campaign->draft)
                                    <a href="{{ route('sendportal.campaigns.edit', $campaign->id) }}" aria-label="Edit {{ $campaign->name }}">Edit</a>
                                @else
                                    <a href="{{ route('sendportal.campaigns.reports.index', $campaign->id) }}" aria-label="View report for {{ $campaign->name }}">Report</a>
                                @endif
                                <a href="{{ route('sendportal.campaigns.duplicate', $campaign->id) }}" aria-label="Duplicate {{ $campaign->name }}">Duplicate</a>
                                @if ($campaign->draft)
                                    <a href="{{ route('sendportal.campaigns.destroy.confirm', $campaign->id) }}" aria-label="Delete {{ $campaign->name }}">Delete</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="overview-empty-row">
                                @include('workbench.empty', ['message' => 'No completed campaigns'])
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="overview-panel overview-table-panel" aria-labelledby="subscribers-title">
        <div class="overview-panel-heading">
            <div>
                <h3 id="subscribers-title">Recent subscribers</h3>
                <p>Latest contacts in this workspace · {{ number_format($recentSubscribers->count()) }} contacts</p>
            </div>
            <a href="{{ route('sendportal.subscribers.index') }}">View all <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="wb-records overview-data-scroll" tabindex="0" aria-label="Recent subscribers, scroll for more rows">
            <table class="overview-table">
                <thead>
                    <tr>
                        <th scope="col">Email</th>
                        <th scope="col">Name</th>
                        <th scope="col">Created</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentSubscribers as $subscriber)
                        <tr>
                            <td class="overview-table-name">
                                <a href="{{ route('sendportal.subscribers.show', $subscriber->id) }}">{{ $subscriber->email }}</a>
                            </td>
                            <td>@if (filled($subscriber->full_name)){{ $subscriber->full_name }}@else @include('workbench.empty', ['message' => 'Subscriber name unavailable']) @endif</td>
                            <td><span title="{{ $subscriber->created_at }}">{{ $subscriber->created_at->diffForHumans() }}</span></td>
                            <td>
                                @if ($subscriber->unsubscribed_at)
                                    <span class="badge badge-danger">Unsubscribed</span>
                                @else
                                    <span class="badge badge-success">Subscribed</span>
                                @endif
                            </td>
                            <td>
                                <a class="btn btn-sm btn-light" href="{{ route('sendportal.subscribers.edit', $subscriber->id) }}">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="overview-empty-row">
                                @include('workbench.empty', ['message' => 'No recent subscribers'])
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<script id="overview-chart-data" type="application/json">@json($chartData)</script>
