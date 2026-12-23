<style>
.campaign-month{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:.3rem;margin:1rem 0 1.5rem}
.campaign-month>*{text-align:center;font-size:.875rem;padding:.45rem .1rem}
.campaign-month a{background:var(--ui-raised);color:inherit;border-radius:.5rem;display:flex;align-items:center;justify-content:center;gap:.4rem;flex-wrap:wrap}
.campaign-month a:is(:hover,:focus-visible,[aria-current]){outline:1px solid var(--ui-accent)}
.campaign-month strong{color:var(--ui-accent);font-variant-numeric:tabular-nums}
</style>
<header class="wb-section-heading">
    <h2>{{ $month->format('F Y') }} <small>UTC</small></h2>
    <div class="wb-action-group">
        <a class="btn btn-light" href="?month={{ $month->subMonth()->format('Y-m') }}">Previous month</a>
        <a class="btn btn-light" href="?month={{ now('UTC')->format('Y-m') }}">This month</a>
        <a class="btn btn-light" href="?month={{ $month->addMonth()->format('Y-m') }}">Next month</a>
    </div>
</header>
<nav class="campaign-month" aria-label="Campaign dates">
    @foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $label)
        <span>{{ $label }}</span>
    @endforeach
    @for($i=0; $i<$month->daysInMonth; $i++)
        @php
            $date = $month->addDays($i);
            $key = $date->toDateString();
            $total = $days[$key] ?? 0;
        @endphp
        <a href="?month={{ $month->format('Y-m') }}&amp;day={{ $key }}"
           @if(!$i) style="grid-column:{{ $month->isoWeekday() }}" @endif
           @if($day === $key) aria-current="date" @endif
           aria-label="{{ $date->format('M j') }}, {{ $total }} campaigns">
            {{ $date->day }} @if($total)<strong>{{ number_format($total) }}</strong>@endif
        </a>
    @endfor
</nav>
@if($day)
    <a class="btn btn-light mb-3" href="?month={{ $month->format('Y-m') }}">Show full month</a>
@endif
