@php
    $axes = ['delivered' => 'Delivery rate', 'opened' => 'Open rate', 'clicked' => 'Click rate',
        'optouts' => 'Unsubscribe rate', 'complained' => 'Complaint rate', 'bounced' => 'Bounce rate'];
    $point = static function (float $axis, float $percent): string {
        $angle = deg2rad($axis * 60 - 90);
        $radius = 78 * $percent / 100;
        return round(180 + cos($angle) * $radius, 2).','.round(116 + sin($angle) * $radius, 2);
    };
    $outline = static function (array $rates) use ($point): string {
        $points = [];
        foreach (array_values($rates) as $index => $rate) $points[] = $point($index, (float) $rate);
        return implode(' ', $points);
    };
    $destinations = [];
    foreach ($axes as $metric => $label) $destinations[$metric] = route($reportRoute, ['metric' => $metric, 'basis' => 'sent'] + $periodFilter);
@endphp
<section class="{{ $panelClass }} rate-radar" data-dashboard-region="rates" aria-labelledby="rate-radar-title">
    <header><h3 id="rate-radar-title">Performance overview</h3><p>Share of emails sent · 0–100%</p></header>
    <div class="rate-plot">
        <svg viewBox="0 0 360 232" aria-hidden="true" focusable="false">
            @foreach([25, 50, 75, 100] as $level)
                <polygon class="rate-grid" points="{{ $outline(array_fill(0, 6, $level)) }}"/>
            @endforeach
            @foreach(array_keys($axes) as $i => $metric)
                <line class="rate-spoke" x1="180" y1="116" x2="{{ explode(',', $point($i, 100))[0] }}" y2="{{ explode(',', $point($i, 100))[1] }}"/>
            @endforeach
            @foreach(['previous', 'current'] as $periodKey)
                @if($rate_comparison[$periodKey]['sent'])
                    <polygon class="rate-shape is-{{ $periodKey }}" points="{{ $outline($rate_comparison[$periodKey]['rates']) }}"/>
                    @if(max($rate_comparison[$periodKey]['rates']) == 0)
                        <circle class="rate-origin is-{{ $periodKey }}" cx="180" cy="116" r="{{ $periodKey === 'current' ? 3 : 5 }}"/>
                    @endif
                @endif
            @endforeach
            @foreach(array_keys($axes) as $i => $metric)
                <a href="{{ $destinations[$metric] }}" tabindex="-1" data-chart-destination><polygon fill="transparent" points="180,116 {{ $point($i - .5, 100) }} {{ $point($i, 100) }} {{ $point($i + .5, 100) }}"/></a>
            @endforeach
        </svg>
        @foreach($axes as $metric => $label)
            @php
                $value = $rate_comparison['current']['rates'][$metric];
                $previous = $rate_comparison['previous']['rates'][$metric];
            @endphp
            <a class="rate-axis axis-{{ $loop->index }}" data-chart-destination data-rate="{{ $metric }}" href="{{ $destinations[$metric] }}">
                <span>{{ $label }}</span><strong>{{ $value === null ? '—' : number_format($value, 1).'%' }}</strong>
                <span class="sr-only">{{ $currentLabel }}. {{ $previousLabel }}: {{ $previous === null ? 'unavailable' : number_format($previous, 1).'%' }}. View {{ $label }} records for {{ strtolower($currentLabel) }}.</span>
            </a>
        @endforeach
    </div>
    <div class="rate-legend" aria-label="Compared periods">
        @foreach(['current' => $currentLabel, 'previous' => $previousLabel] as $key => $periodLabel)
            <span class="is-{{ $key }}"><i aria-hidden="true"></i>{{ $periodLabel }} · {{ number_format($rate_comparison[$key]['sent']) }} sent</span>
        @endforeach
    </div>
</section>
