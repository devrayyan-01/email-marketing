@php $calendarUrl = static fn ($date) => route('sendportal.campaigns.index', ['view'=>'calendar','tab'=>request('tab','all'),'month'=>$date->format('Y-m'),'folder'=>$folder ?: null,'q'=>$search ?: null]); @endphp
<style>
.campaign-month{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:.3rem;margin:1rem 0 1.5rem}
.campaign-month>*{text-align:center;font-size:.875rem;padding:.45rem .1rem}
.campaign-month a{background:var(--ui-raised);color:inherit;border-radius:.5rem;display:flex;align-items:center;justify-content:center;gap:.4rem;flex-wrap:wrap}
.campaign-month a:is(:hover,:focus-visible,[aria-current]){outline:1px solid var(--ui-accent)}
.campaign-month strong{color:var(--ui-accent);font-variant-numeric:tabular-nums}
@media(max-width:32rem){
    .campaign-month a{flex-direction:column;gap:.1rem;min-height:2.75rem}
    .campaign-month strong{font-size:.7rem}
    .campaign-month-header .wb-action-group{display:grid;width:100%;grid-template-columns:repeat(3,1fr);gap:.4rem}
    .campaign-month-header .btn{height:100%;white-space:normal}
    .campaign-month-header .month-unit{display:none}
}
</style>
<header class="wb-section-heading campaign-month-header">
    <h2>{{ $month->format('F Y') }} <small>UTC</small></h2>
    <div class="wb-action-group">
        <a class="btn btn-light" href="{{ $calendarUrl($month->subMonth()) }}" aria-label="Previous month">Previous<span class="month-unit"> month</span></a>
        <a class="btn btn-light" href="{{ $calendarUrl(now('UTC')) }}" aria-label="This month">This month</a>
        <a class="btn btn-light" href="{{ $calendarUrl($month->addMonth()) }}" aria-label="Next month">Next<span class="month-unit"> month</span></a>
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
        <a href="{{ $calendarUrl($month) }}&amp;day={{ $key }}"
           @if(!$i) style="grid-column:{{ $month->isoWeekday() }}" @endif
           @if($day === $key) aria-current="date" @endif
           aria-label="{{ $date->format('M j') }}, {{ $total }} campaigns">
            {{ $date->day }} @if($total)<strong>{{ number_format($total) }}</strong>@endif
        </a>
    @endfor
</nav>
@if($day)
    <a class="btn btn-light mb-3" href="{{ $calendarUrl($month) }}">Show full month</a>
@endif
