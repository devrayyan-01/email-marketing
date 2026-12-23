@extends('sendportal::layouts.app')
@section('title', 'Sales pipeline')
@section('heading', 'Sales pipeline')
@section('record-actions')<a class="btn btn-light" href="{{ route('sendportal.subscribers.crm.index') }}">Lead management</a>@endsection
@section('content')
<p>Drag a card to change its stage, or use the stage selector with a keyboard.</p>
<div class="lead-pipeline" id="lead-pipeline">
@foreach($stages as $stage)<section class="lead-pipeline-column" data-stage="{{ $stage }}" aria-label="{{ ucfirst($stage) }} stage"><h2>{{ ucfirst($stage) }}</h2>
@foreach($leads->where('stage',$stage) as $lead)@include('lead-crm.partials.card')@endforeach
@if($stage === 'new')@foreach($leads->whereNull('stage') as $lead)@include('lead-crm.partials.card')@endforeach @endif
</section>@endforeach</div>
{{ $leads->links() }}
<style>.lead-pipeline{display:flex;gap:1rem;overflow-x:auto;align-items:stretch;padding-bottom:1rem}.lead-pipeline-column{flex:0 0 min(18rem,80vw);border:1px solid var(--border-color,#ddd);border-radius:1rem;padding:1rem;min-height:20rem}.lead-pipeline-column h2{font-size:1.1rem}.lead-pipeline-card{padding:1rem;margin:.75rem 0;border:1px solid var(--border-color,#ddd);border-radius:.75rem;background:var(--card-bg,rgba(127,127,127,.08));cursor:grab}.lead-pipeline-card:focus{outline:2px solid currentColor}</style>
<script>document.addEventListener('DOMContentLoaded',()=>{let active=null;document.querySelectorAll('.lead-pipeline-card').forEach(card=>{card.addEventListener('dragstart',()=>{active=card});card.addEventListener('dragend',()=>{active=null})});document.querySelectorAll('.lead-pipeline-column').forEach(column=>{column.addEventListener('dragover',event=>event.preventDefault());column.addEventListener('drop',event=>{event.preventDefault();if(!active)return;const form=active.querySelector('form');form.querySelector('[name=stage]').value=column.dataset.stage;form.submit()})})})</script>
@endsection
