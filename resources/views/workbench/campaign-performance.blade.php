@extends('sendportal::layouts.app')
@section('title', 'Campaign performance')
@section('heading', 'Campaign performance')
@push('css')
<link rel="stylesheet" href="{{ asset('workbench/campaigns.css').'?v='.filemtime(public_path('workbench/campaigns.css')) }}">
@endpush
@section('content')
@php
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
<div class="campaign-workbench">
    <form class="wb-performance-filters" action="{{ route('reports.performance') }}" method="get" data-standalone-search>
        <label>Campaign<input class="form-control" name="q" value="{{ $search }}" placeholder="Name or subject"></label>
        <label>Stage<select class="form-control" name="tab">
            @foreach(\App\Services\CampaignWorkbench::VIEWS as $key => $label)
                <option value="{{ $key }}" @selected($tab === $key)>{{ $label }}</option>
            @endforeach
        </select></label>
        <label>Folder<select class="form-control" name="folder">
            <option value="">All folders</option>
            @foreach($folders as $key => $label)
                <option value="{{ $key }}" @selected($folder === (int) $key)>{{ $label }}</option>
            @endforeach
        </select></label>
        <label>Period<select class="form-control" name="days">
            @foreach([7,30,90] as $choice)
                <option value="{{ $choice }}" @selected($days === $choice)>Last {{ $choice }} days</option>
            @endforeach
            <option value="all" @selected($days === 'all')>All dates</option>
        </select></label>
        <button class="btn btn-primary" type="submit">Apply</button>
    </form>
    <div class="campaign-health-grid">
        <article class="campaign-health-card"><span><i class="fas fa-layer-group" aria-hidden="true"></i> Campaigns</span><strong>{{ number_format((int) ($summary['campaigns'] ?? 0)) }}</strong><small>{{ $days === 'all' ? 'All campaigns' : 'In the selected period' }}</small></article>
        <article class="campaign-health-card"><span><i class="fas fa-paper-plane" aria-hidden="true"></i> Emails sent</span><strong>{{ number_format((int) ($summary['sent'] ?? 0)) }}</strong><small>Last {{ $campaignWorkbench['chartDays'] }} days</small></article>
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

</div>
@endsection
