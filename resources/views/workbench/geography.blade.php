@php
    $places = collect($geography['countries']);
    $countries = collect(\App\Services\LeadGeography::countries())->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);
    $unknown = $geography['unknown'];
    $allLeads = $places->sum('leads') + $unknown;
    $audienceShare = $allLeads ? round($places->sum('leads') * 100 / $allLeads) : null;
    $deliveryRate = $places->sum('sent') ? round($places->sum('delivered') * 100 / $places->sum('sent')) : null;
@endphp
<section class="dashboard-panel dashboard-geography" data-dashboard-region="geography" data-all-leads="{{ $allLeads }}" aria-labelledby="dashboard-geography-title">
    <div class="dashboard-panel-header">
        <h3 id="dashboard-geography-title">Geography</h3>
        <select class="form-control" data-geo-country aria-label="Map country">
            <option value="" data-x="180" data-y="90" data-span="360" data-leads="{{ $places->sum('leads') }}" data-sent="{{ $places->sum('sent') }}" data-delivered="{{ $places->sum('delivered') }}">All countries</option>
            @foreach($countries as $code => $country)
                <option value="{{ $code }}" data-x="{{ $country['x'] }}" data-y="{{ $country['y'] }}" data-span="{{ $country['span'] }}" data-leads="{{ $places[$code]['leads'] ?? 0 }}" data-sent="{{ $places[$code]['sent'] ?? 0 }}" data-delivered="{{ $places[$code]['delivered'] ?? 0 }}">{{ $country['name'] }}</option>
            @endforeach
        </select>
    </div>
    <p class="geo-caption">Audience by country &middot; All time</p>
    <div class="dashboard-map" data-leads-url="{{ route('dashboard.country-leads', [$workspaceId, 'ZZ']) }}" data-outlines="{{ asset('workbench/country-outlines.json') }}">
        <svg data-geo-map viewBox="0 0 360 180" tabindex="0" role="img" aria-label="World map of lead locations" aria-describedby="geo-help">
            <defs>
                <pattern id="geo-dots" width="2.35" height="2.35" patternUnits="userSpaceOnUse"><circle cx="1" cy="1" r=".78" /></pattern>
                <mask id="geo-land" maskUnits="userSpaceOnUse" x="0" y="0" width="360" height="180" style="mask-type:alpha">
                    <image href="{{ asset('workbench/world-land.svg') }}" width="360" height="180" />
                </mask>
            </defs>
            <g id="geo-ground">
                <rect width="360" height="180" fill="url(#geo-dots)" mask="url(#geo-land)"/>
                <g data-geo-outlines></g>
            </g>
            <use href="#geo-ground" x="-360"/><use href="#geo-ground" x="360"/>
        </svg>
        <span class="sr-only" id="geo-help">Drag or use arrow keys to pan. Select a country or zoom in to explore leads.</span>
        <div class="geo-markers" aria-label="Lead locations"></div>
        <div class="geo-individuals" aria-live="polite" hidden></div>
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
