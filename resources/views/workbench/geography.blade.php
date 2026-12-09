@php
    $places = collect($geography['countries']);
    $unknown = $geography['unknown'];
    $allLeads = $places->sum('leads') + $unknown;
    $audienceShare = $allLeads ? round($places->sum('leads') * 100 / $allLeads) : null;
    $deliveryRate = $places->sum('sent') ? round($places->sum('delivered') * 100 / $places->sum('sent')) : null;
@endphp
<section class="dashboard-panel dashboard-geography" data-dashboard-region="geography" data-all-leads="{{ $allLeads }}" aria-labelledby="dashboard-geography-title">
    <div class="dashboard-panel-header">
        <div><h3 id="dashboard-geography-title">Geography</h3><p>Audience by country &middot; All time</p></div>
        <select class="form-control" data-geo-country aria-label="Map country" @disabled($places->isEmpty())>
            <option value="" data-x="180" data-y="90" data-span="360" data-leads="{{ $places->sum('leads') }}" data-sent="{{ $places->sum('sent') }}" data-delivered="{{ $places->sum('delivered') }}">All countries</option>
            @foreach($places as $place)
                <option value="{{ $place['code'] }}" data-x="{{ $place['x'] }}" data-y="{{ $place['y'] }}" data-span="{{ $place['span'] }}" data-leads="{{ $place['leads'] }}" data-sent="{{ $place['sent'] }}" data-delivered="{{ $place['delivered'] }}">{{ $place['name'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="dashboard-map">
        <svg data-geo-map viewBox="0 0 360 180" role="img" aria-label="World map of leads with a recorded country">
            <defs>
                <pattern id="geo-dots" width="2.35" height="2.35" patternUnits="userSpaceOnUse"><circle cx="1" cy="1" r=".78" /></pattern>
                <mask id="geo-land" maskUnits="userSpaceOnUse" x="0" y="0" width="360" height="180" style="mask-type:alpha">
                    <image href="{{ asset('workbench/world-land.svg') }}" width="360" height="180" />
                </mask>
            </defs>
            <rect width="360" height="180" fill="url(#geo-dots)" mask="url(#geo-land)"/>
            @foreach($places as $place)
                <circle class="geo-pin" data-country-pin="{{ $place['code'] }}" cx="{{ $place['x'] }}" cy="{{ $place['y'] }}" r="2.5"><title>{{ $place['name'] }} &middot; {{ number_format($place['leads']) }} leads</title></circle>
            @endforeach
        </svg>
        <div class="geo-zoom" aria-label="Map zoom"><button type="button" aria-label="Zoom in" data-zoom="2">+</button><button type="button" aria-label="Zoom out" data-zoom=".5" disabled>&minus;</button></div>
    </div>
    <div class="geo-counts" aria-live="polite">
        @foreach ([['share', 'Audience share', $audienceShare, 'leads', $places->sum('leads'), 'leads'], ['delivery', 'Delivery rate', $deliveryRate, 'sent', $places->sum('sent'), 'emails sent']] as [$metric, $label, $rate, $key, $count, $unit])
            <div class="geo-stat" data-geo-stat="{{ $metric }}">
                <svg viewBox="0 0 84 47" aria-hidden="true">
                    <path class="geo-gauge-track" d="M5 42a37 37 0 0 1 74 0"/>
                    <path class="geo-gauge-fill" d="M5 42a37 37 0 0 1 74 0" pathLength="100" stroke-dasharray="{{ $rate ?? 0 }} 100" opacity="{{ $rate ? 1 : 0 }}"/>
                </svg>
                <strong data-geo-value>{{ $rate === null ? '—' : $rate.'%' }}</strong>
                <span>{{ $label }}</span><small><b data-geo-{{ $key }}>{{ number_format($count) }}</b> {{ $unit }}</small>
            </div>
        @endforeach
    </div>
    @if($unknown)<p class="dashboard-geography-empty">{{ number_format($unknown) }} {{ $unknown === 1 ? 'lead has' : 'leads have' }} no recorded country.</p>
    @elseif($places->isEmpty())<p class="dashboard-geography-empty">No leads in this workspace.</p>@endif
</section>
