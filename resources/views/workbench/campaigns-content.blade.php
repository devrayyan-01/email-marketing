@php
    $workspaceId = is_object($workspace ?? null) ? $workspace->id : auth()->user()->currentWorkspaceId();
    $mayAssignReviewers = auth()->user()->ownsCurrentWorkspace();
    $trend = collect($campaignWorkbench['daily'] ?? []);
    $trendKeys = ['sent' => 'Sent', 'opened' => 'Opened', 'clicked' => 'Clicked', 'created' => 'Created'];
    $trendMax = max(0, ...$trend->flatMap(fn ($row) => collect(array_keys($trendKeys))->map(fn ($key) => (int) ($row[$key] ?? 0)))->all());
    $axisTop = max(4, (int) ceil($trendMax / 4) * 4);
    $pointCount = $trend->count();
    $labelStep = max(1, (int) ceil(max(1, $pointCount - 1) / 6));
    $chartPaths = collect($trendKeys)->mapWithKeys(function ($label, $key) use ($trend, $pointCount, $axisTop) {
        $points = $trend->map(fn ($row, $index) => [48 + ($pointCount <= 1 ? 0 : $index * 712 / ($pointCount - 1)), 215 - ((int) ($row[$key] ?? 0) * 179 / $axisTop)])->all();
        if (!$points) return [$key => ''];
        $path = 'M '.round($points[0][0], 1).' '.round($points[0][1], 1);
        for ($i = 1; $i < count($points); $i++) {
            $middle = ($points[$i - 1][0] + $points[$i][0]) / 2;
            $path .= ' C '.round($middle, 1).' '.round($points[$i - 1][1], 1).', '.round($middle, 1).' '.round($points[$i][1], 1).', '.round($points[$i][0], 1).' '.round($points[$i][1], 1);
        }
        return [$key => $path];
    });
    $summary = $campaignWorkbench['summary'] ?? [];
    $engagement = $campaignWorkbench['engagement'] ?? [];
    $engagementTotal = max(1, array_sum($engagement));
    $engagementLabels = ['clicked' => 'Clicked', 'opened_only' => 'Opened only', 'delivered_only' => 'Delivered only', 'sent_only' => 'Sent only'];
@endphp

<div id="campaign-list-content" data-workspace="{{ $workspaceId }}" data-revision="{{ $revision ?? 0 }}" data-tab="{{ $tab ?? (request()->routeIs('sendportal.campaigns.sent') ? 'sent' : 'draft') }}" data-search="{{ $search ?? '' }}" data-status="{{ $statusFilter ?? 'all' }}" data-days="{{ $days }}" data-page="{{ $campaigns->currentPage() }}" data-status-options='@json($statusOptions ?? [])' data-snapshot-url="{{ route('campaigns.live', ['workspace' => $workspaceId, 'tab' => $tab ?? 'draft', 'q' => $search ?? '', 'status' => $statusFilter ?? 'all', 'days' => $days, 'page' => $campaigns->currentPage(), 'per_page' => $campaigns->perPage()]) }}">
    <div class="campaign-health-grid">
        <article class="campaign-health-card"><span><i class="fas fa-layer-group" aria-hidden="true"></i> Campaigns</span><strong>{{ number_format((int) ($summary['campaigns'] ?? 0)) }}</strong><small>{{ $days === 'all' ? 'Across all dates' : 'In the selected period' }}</small></article>
        <article class="campaign-health-card"><span><i class="fas fa-paper-plane" aria-hidden="true"></i> Emails sent</span><strong>{{ number_format((int) ($summary['sent'] ?? 0)) }}</strong><small>Across matching campaigns</small></article>
        <article class="campaign-health-card"><span><i class="fas fa-check-circle" aria-hidden="true"></i> Delivery rate</span><strong>{{ isset($summary['delivery_rate']) ? number_format($summary['delivery_rate'], 1).'%' : '—' }}</strong><small>{{ number_format((int) ($summary['delivered'] ?? 0)) }} reported delivered</small></article>
        <article class="campaign-health-card"><span><i class="fas fa-mouse-pointer" aria-hidden="true"></i> Click rate</span><strong>{{ isset($summary['click_rate']) ? number_format($summary['click_rate'], 1).'%' : '—' }}</strong><small>{{ number_format((int) ($summary['clicked'] ?? 0)) }} clicked</small></article>
    </div>

    <div class="campaign-chart-grid">
        <section class="campaign-panel campaign-trend-chart" aria-labelledby="campaign-trend-title">
            <div class="campaign-panel-heading"><div><h3 id="campaign-trend-title">Campaign activity trend</h3></div><span class="campaign-date-pill">{{ $campaignWorkbench['chartDays'] }} days</span></div>
            <div class="campaign-chart-scroll"><svg viewBox="0 0 800 260" role="img" aria-label="Daily sent, opened, clicked and created campaign activity with date and count axes" aria-describedby="campaign-chart-values">
                <defs><linearGradient id="campaign-area-gradient" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="currentColor" stop-opacity=".2"/><stop offset="100%" stop-color="currentColor" stop-opacity="0"/></linearGradient></defs>
                @for($tick=0;$tick<=4;$tick++)@php $y=215-$tick*44.75; @endphp<line class="campaign-axis-grid" x1="48" y1="{{ $y }}" x2="760" y2="{{ $y }}"/><text class="campaign-axis-label" x="37" y="{{ $y+4 }}" text-anchor="end">{{ number_format($axisTop*$tick/4) }}</text>@endfor
                @foreach($trend as $index => $row)@if($index % $labelStep === 0 || $index === $pointCount - 1)@php $x=48+($pointCount<=1?0:$index*712/($pointCount-1)); @endphp<text class="campaign-axis-label" x="{{ $x }}" y="242" text-anchor="{{ $index === 0 ? 'start' : ($index === $pointCount - 1 ? 'end' : 'middle') }}">{{ $row['label'] }}</text>@endif @endforeach
                @if($chartPaths['sent'])<path class="campaign-area" d="{{ $chartPaths['sent'] }} L 760 215 L 48 215 Z"/>@endif
                @foreach($trendKeys as $key => $label)<path class="campaign-trend-line is-{{ $key }}" d="{{ $chartPaths[$key] }}"/>@endforeach
            </svg></div>
            <div class="campaign-chart-legend">@foreach($trendKeys as $key => $label)<span class="is-{{ $key }}">{{ $label }}</span>@endforeach</div>
            <p id="campaign-chart-values" class="campaign-chart-values">@foreach($trend as $row){{ $row['date'] }}: @foreach($trendKeys as $key => $label){{ $label }} {{ number_format((int) ($row[$key] ?? 0)) }}{{ $loop->last ? '.' : ',' }} @endforeach @endforeach</p>
        </section>
        <section class="campaign-panel campaign-engagement-chart" aria-labelledby="campaign-engagement-title">
            <div class="campaign-panel-heading"><div><h3 id="campaign-engagement-title">Engagement distribution</h3></div></div>
            <div class="campaign-bubbles" role="img" aria-label="{{ collect($engagementLabels)->map(fn ($label, $key) => $label.': '.number_format((int) ($engagement[$key] ?? 0)))->implode(', ') }}">
                @foreach($engagementLabels as $key => $label)
                    @php $size = 2.4 + sqrt(max(0, (int) ($engagement[$key] ?? 0)) / $engagementTotal) * 5.2; @endphp
                    <span class="campaign-bubble is-{{ $key }}" style="--bubble-size:{{ round($size, 2) }}rem"><strong>{{ number_format((int) ($engagement[$key] ?? 0)) }}</strong></span>
                @endforeach
            </div>
            <div class="campaign-bubble-legend">@foreach($engagementLabels as $key => $label)<div><span class="is-{{ $key }}">{{ $label }}</span><strong>{{ number_format((int) ($engagement[$key] ?? 0)) }}</strong></div>@endforeach</div>
        </section>
    </div>

    <section class="campaign-panel campaign-list-panel wb-table-section" aria-labelledby="campaign-list-title">
        <div class="campaign-panel-heading"><div><h3 id="campaign-list-title">{{ ($tab ?? 'draft') === 'sent' ? 'Sent campaigns' : 'Draft campaigns' }}</h3><p>{{ number_format($campaigns->total()) }} matching campaigns</p></div>@include('workbench.status-create', ['scope' => 'campaign'])</div>
        <div class="campaign-list-scroll wb-records" tabindex="0" aria-label="Campaign list, scroll for more rows"><table class="campaign-table"><thead><tr><th scope="col">Campaign</th><th scope="col">Type</th><th scope="col">Delivery status</th><th scope="col">Planning status</th><th scope="col">Sent</th><th scope="col">Delivery</th><th scope="col">Open rate</th><th scope="col">Click rate</th><th scope="col">Created</th><th scope="col">Actions</th></tr></thead><tbody>
            @forelse($campaigns as $campaign)
                @php
                    $row = $campaignRows[$campaign->id] ?? [];
                    $detailUrl = $campaign->draft ? route('sendportal.campaigns.edit', $campaign->id) : ($campaign->sent ? route('sendportal.campaigns.reports.sent', $campaign->id) : route('sendportal.campaigns.status', $campaign->id));
                    $hasPreview = filled($campaign->content) || $campaign->template_id;
                    $openRate = $row['open_rate'] ?? null;
                    $clickRate = $row['click_rate'] ?? null;
                @endphp
                <tr data-campaign-id="{{ $campaign->id }}"><td><div class="campaign-name-cell"><a class="campaign-thumbnail" href="{{ $detailUrl }}" aria-label="Open {{ $campaign->name }}">@if($hasPreview)<img decoding="async" fetchpriority="low" data-preview-src="{{ route('campaigns.thumbnail', $campaign->id) }}" alt="Preview of {{ $campaign->name }}">@else<span aria-hidden="true"><i class="fas fa-envelope"></i></span>@endif</a><div><a class="campaign-name-link" href="{{ $detailUrl }}">{{ $campaign->name }}</a><small>{{ $campaign->subject ?: 'No subject yet' }}</small></div></div></td><td><span class="campaign-type">{{ $row['type'] ?? 'Email' }}</span></td><td>@include('sendportal::campaigns.partials.status')</td><td>@include('workbench.status-select', ['scope' => 'campaign', 'record' => $campaign])</td><td>{{ number_format((int) ($row['sent'] ?? 0)) }}</td><td>{{ ($row['delivery_rate'] ?? null) === null ? '—' : number_format($row['delivery_rate'], 1).'%' }}</td><td><div class="campaign-rate-bars" aria-label="Open rate {{ $openRate === null ? 'unavailable' : number_format($openRate, 1).' percent' }}"><span class="campaign-rate-track"><span style="width:{{ max(0,min(100,(float) ($openRate ?? 0))) }}%"></span></span><strong>{{ $openRate === null ? '—' : number_format($openRate, 1).'%' }}</strong></div></td><td><div class="campaign-rate-bars is-click" aria-label="Click rate {{ $clickRate === null ? 'unavailable' : number_format($clickRate, 1).' percent' }}"><span class="campaign-rate-track"><span style="width:{{ max(0,min(100,(float) ($clickRate ?? 0))) }}%"></span></span><strong>{{ $clickRate === null ? '—' : number_format($clickRate, 1).'%' }}</strong></div></td><td><time datetime="{{ $campaign->created_at->toDateString() }}" title="{{ $campaign->created_at }}">{{ $campaign->created_at->format('M j, Y') }}</time></td><td><div class="wb-inline-actions">
                    @if($campaign->draft && $mayAssignReviewers)
                        @include('workbench.reviewer-button')
                    @endif
                    <div class="dropdown"><button class="campaign-row-menu btn btn-light btn-sm" type="button" id="campaign-actions-{{ $campaign->id }}" data-toggle="dropdown" data-boundary="viewport" aria-haspopup="true" aria-expanded="false" aria-label="Actions for {{ $campaign->name }}"><i class="fas fa-ellipsis-h" aria-hidden="true"></i></button><div class="dropdown-menu" aria-labelledby="campaign-actions-{{ $campaign->id }}">@if($campaign->draft)<a href="{{ route('sendportal.campaigns.edit', $campaign->id) }}" class="dropdown-item">Edit</a>@else<a href="{{ route('sendportal.campaigns.reports.index', $campaign->id) }}" class="dropdown-item">View report</a><a href="{{ route('sendportal.campaigns.reports.sent', $campaign->id) }}" class="dropdown-item">Sent emails</a>@endif<a href="{{ route('sendportal.campaigns.duplicate', $campaign->id) }}" class="dropdown-item">Duplicate</a><div class="dropdown-divider"></div><a href="{{ route('sendportal.campaigns.tools.versions', $campaign->id) }}" class="dropdown-item">Version history</a><a href="{{ route('sendportal.campaigns.tools.notes', $campaign->id) }}" class="dropdown-item">Team notes</a><a href="{{ route('sendportal.campaigns.tools.testing', $campaign->id) }}" class="dropdown-item">Testing centre</a><a href="{{ route('sendportal.campaigns.tools.export', $campaign->id) }}" class="dropdown-item">Export CSV</a>@if(!$campaign->draft)<a href="{{ route('sendportal.campaigns.tools.resend', $campaign->id) }}" class="dropdown-item">Targeted resend draft</a>@endif@if($campaign->canBeCancelled())<div class="dropdown-divider"></div><a href="{{ route('sendportal.campaigns.confirm-cancel', $campaign->id) }}" class="dropdown-item">Cancel</a>@endif @if($campaign->draft)<div class="dropdown-divider"></div><a href="{{ route('sendportal.campaigns.destroy.confirm', $campaign->id) }}" class="dropdown-item">Delete</a>@endif</div></div></div></td></tr>
            @empty
                <tr><td class="campaign-empty" colspan="10">No {{ ($tab ?? 'draft') === 'sent' ? 'sent' : 'draft' }} campaigns match these filters.</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="campaign-pagination"><div>{{ $campaigns->withPath(($tab ?? 'draft') === 'sent' ? route('sendportal.campaigns.sent') : route('sendportal.campaigns.index'))->appends(['q' => $search ?? '', 'status' => $statusFilter ?? 'all', 'days' => $days])->links() }}</div></div>
    </section>
</div>
