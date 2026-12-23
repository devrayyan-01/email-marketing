@extends('sendportal::layouts.app')
@section('title',$title)
@section('heading',$title)
@section('content')
<style>
.insight-tools,.insight-amount {display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}
.insight-tools {margin-bottom:1.4rem}
.insight-tools label {margin:0}
.insight-tools .form-control {width:auto;max-width:100%}
.insight-amount input {width:8rem}
.insight-flow {display:grid;gap:1rem;max-width:72rem}
.insight-flow>div {display:grid;grid-template-columns:minmax(7rem,18%) 1fr auto;align-items:center;gap:1rem}
.insight-bar {background:var(--ui-raised);height:1.25rem;border-radius:.35rem;overflow:hidden}
.insight-bar span {display:block;height:100%;background:var(--ui-accent)}
.insight-grid td {text-align:center;min-width:3.5rem;font-variant-numeric:tabular-nums}
</style>
@php
    $range=['from'=>$from->toDateString(),'to'=>$until->subDay()->toDateString()];
    $days=['','Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
    $rate=fn($a,$b)=>$b ? round($a*100/$b,1).'%' : '—';
@endphp
@if($section!=='saved')
<form method="get" class="insight-tools">
    <label for="from">From</label><input class="form-control" id="from" type="date" name="from" value="{{ $range['from'] }}" required>
    <label for="to">To</label><input class="form-control" id="to" type="date" name="to" value="{{ $range['to'] }}" required>
    @if($section==='mailboxes')
    <select class="form-control" name="group" aria-label="Group by"><option value="mailbox">Mailbox</option><option value="domain" @selected(request('group')==='domain')>Domain</option></select>
    @endif
    <button class="btn btn-primary">Apply dates</button>
</form>
@endif
@if($summary)
<p>Emails sent in the selected UTC dates and their recorded outcomes. Signups and purchases are counted independently.</p>
<div class="insight-flow mb-4">
@foreach(['sent'=>'Sent','delivered'=>'Delivered','opened'=>'Opened','clicked'=>'Clicked','replies'=>'Replies','signups'=>'Confirmed signups','purchases'=>'Purchases'] as $key=>$label)
    <div><span>{{ $label }}</span><div class="insight-bar"><span style="width:{{ min(100,100*$summary[$key]/max(1,$summary['sent'])) }}%"></span></div><strong>{{ number_format($summary[$key]) }}</strong></div>
@endforeach
</div>
@if($owner)
<p>Recorded revenue <strong>{{ number_format($summary['revenue'],2) }}</strong> · {{ $summary['valued'] }} of {{ $summary['purchases'] }} purchases valued</p>
<form class="insight-tools" method="post" action="{{ route('activity.insights.save') }}">@csrf
@foreach($range as $key=>$value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
<input class="form-control" name="name" maxlength="100" placeholder="Report name" aria-label="Report name" required><button class="btn btn-light">Save snapshot</button>
</form>
@endif
@elseif($section==='heatmap')
<p>Click rate by day and hour of sending in UTC. Hover over a time to see its counts.</p>
@if($best)<p>Highest click rate with at least 10 sends <strong>{{ $days[$best->weekday] }} {{ sprintf('%02d:00',$best->hour) }} · {{ $rate($best->clicks,$best->sent) }}</strong> from {{ $best->sent }} sends</p>
@else<p>No time slot has both 10 sends and a recorded click yet.</p>@endif
<div class="table-responsive"><table class="table insight-grid"><thead><tr><th>UTC</th>@for($h=0;$h<24;$h++)<th>{{ sprintf('%02d',$h) }}</th>@endfor</tr></thead>
<tbody>
@for($d=1;$d<=7;$d++)<tr><th>{{ $days[$d] }}</th>
@for($h=0;$h<24;$h++)
@php $slot=$heat->get($d.'-'.$h); @endphp

@if($slot)<td title="{{ $slot->sent }} sent, {{ $slot->opens }} opened, {{ $slot->clicks }} clicked" style="background:color-mix(in srgb,var(--ui-accent) {{ min(50,6+100*$slot->clicks/$slot->sent) }}%,transparent)">{{ $rate($slot->clicks,$slot->sent) }}</td>
@else<td>—</td>@endif
@endfor
</tr>@endfor
</tbody></table></div>
@else
@php
    $columns=match($section){
        'comparison'=>array_merge(['Campaign','Sent','Delivered','Opened','Clicked','Purchases'],$owner?['Revenue','Campaign cost','ROI']:[]),
        'revenue'=>['Recipient','Email subject','Conversion (UTC)','Purchase amount'],
        'audience'=>['Month added','New subscribers','Still subscribed','Unsubscribed','Retained'],
        'mailboxes'=>['Sender','Sent','Delivered','Clicked','Bounced','Complaints'],
        'journeys'=>['Journey','Entered','Completed','Stopped','Goals reached','Goal rate'],
        'saved'=>['Report','Period (UTC)','Sent','Delivered','Opened','Clicked','Signups','Purchases','Revenue','View'],
    };
@endphp
@if($section==='comparison' && $owner)<p>ROI compares recorded purchases from the selected sends with the full campaign cost. Enter all values in one currency. Missing costs or purchase values leave ROI blank.</p>
@elseif($section==='revenue')<p>Enter amounts for conversion events attributed to emails sent in this period. Use the same currency as campaign costs.</p>
@elseif($section==='saved')<p>Weekly and monthly snapshots are generated for completed UTC periods. Open current data to see later activity.</p>
@elseif($section==='audience')<p>Subscription status today for leads added in the selected dates. Prospects are excluded.</p>
@endif
<div class="table-responsive"><table class="table">
<thead><tr>@foreach($columns as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
<tbody>
@forelse($items as $r)
<tr>
@if($section==='comparison')
<td><a href="{{ route('sendportal.campaigns.reports.sent',$r->id) }}">{{ $r->name }}</a></td><td>{{ $r->sent }}</td>
<td>{{ $rate($r->delivered,$r->sent) }}</td><td>{{ $rate($r->opened,$r->sent) }}</td><td>{{ $rate($r->clicked,$r->sent) }}</td><td>{{ $r->purchases }}</td>
@if($owner)
<td>{{ number_format($r->revenue,2) }}</td>
<td>@include('insights.amount',['kind'=>'cost','value'=>$r->cost])</td>
@php $roi = $r->valued == $r->purchases ? \App\Services\MarketingInsights::roi((float)$r->revenue,(float)$r->cost) : null; @endphp

<td>{{ $roi===null?'—':$roi.'%' }}</td>
@endif
@elseif($section==='revenue')
<td>{{ $r->recipient_email }}</td><td>{{ $r->subject }}</td><td>{{ $r->occurred_at }}</td>
<td>@include('insights.amount',['kind'=>'conversion','value'=>$r->amount])</td>
@elseif($section==='audience')
<td>{{ $r->cohort }}</td><td>{{ $r->added }}</td><td>{{ $r->retained }}</td><td>{{ $r->lost }}</td><td>{{ $rate($r->retained,$r->added) }}</td>
@elseif($section==='mailboxes')
<td>{{ $r->sender }}</td><td>{{ $r->sent }}</td><td>{{ $rate($r->delivered,$r->sent) }}</td><td>{{ $rate($r->clicked,$r->sent) }}</td><td>{{ $r->bounced }}</td><td>{{ $r->complaints }}</td>
@elseif($section==='journeys')
<td>{{ $r->name }}</td><td>{{ $r->entered }}</td><td>{{ $r->finished }}</td><td>{{ $r->stopped }}</td><td>{{ $r->goals }}</td><td>{{ $rate($r->goals,$r->entered) }}</td>
@else
@php $metrics=json_decode($r->summary,true); @endphp

<td>{{ $r->name }}</td><td>{{ $r->starts }} · {{ $r->ends }}</td>
@foreach(['sent','delivered','opened','clicked','signups','purchases','revenue'] as $key)<td>{{ number_format($metrics[$key],$key==='revenue'?2:0) }}</td>@endforeach
<td><a class="btn btn-light btn-sm" href="{{ route('activity.insights.funnel',['from'=>$r->starts,'to'=>$r->ends]) }}">Current data</a></td>
@endif
</tr>
@empty<tr><td colspan="{{ count($columns) }}">No matching records.</td></tr>@endforelse
</tbody></table></div>
{{ $items->links() }}
@endif
@endsection
