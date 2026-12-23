@extends('sendportal::layouts.app')
@section('title', 'Conversation')
@section('heading', 'Conversation with '.$contact->email)
@section('content')
<div class="wb-list-page"><p><a href="{{ route('conversations.index') }}">← Inbox</a></p>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<section class="wb-list-section"><header class="wb-section-heading"><h2>Thread</h2></header>
@php
$thread = collect();
foreach($messages as $message) $thread->push(['at'=>$message->sent_at ?? $message->created_at, 'kind'=>'outgoing', 'record'=>$message]);
foreach($events as $event) $thread->push(['at'=>$event->occurred_at, 'kind'=>'incoming', 'record'=>$event]);
foreach($items as $item) $thread->push(['at'=>$item->created_at, 'kind'=>$item->kind, 'record'=>$item]);
$thread = $thread->sortBy('at');
@endphp
@forelse($thread as $entry)<article class="card mb-3"><div class="card-body"><strong>{{ ucfirst($entry['kind']) }}</strong> · {{ $entry['at'] }}
@if($entry['kind']==='outgoing')<p>{{ $entry['record']->subject }}</p><a href="{{ route('sendportal.messages.show', $entry['record']->id) }}">View message</a>@if($entry['record']->sent_at && $entry['record']->hash) · <a href="{{ route('conversations.preferences', $entry['record']->hash) }}">Recipient preference link</a>@endif
@elseif($entry['kind']==='incoming')<p>{{ $entry['record']->reply_subject }}</p><p style="white-space:pre-wrap">{{ $entry['record']->reply_text }}</p>
@else<p style="white-space:pre-wrap">{{ $entry['record']->body }}</p>@if($entry['kind']==='draft' && $entry['record']->parent_message_id)<p>Replying to message #{{ $entry['record']->parent_message_id }}</p>@endif @endif
@if($entry['kind']==='draft' && !in_array($entry['record']->id,$queued) && $events->isNotEmpty() && \App\Http\Controllers\AutomationController::allowed(auth()->user()))
<form method="post" action="{{ route('conversations.queue',[$contact->id,$entry['record']->id]) }}">@csrf
<input type="hidden" name="workspace_id" value="{{ $contact->workspace_id }}">
<button class="btn btn-light btn-sm">{{ config('delivery.external') ? 'Queue reply' : 'Queue local preview' }}</button></form>
@endif
</div></article>@empty<p>No messages or notes yet.</p>@endforelse
</section>
<section class="wb-list-section"><header class="wb-section-heading"><h2>Lead details</h2></header><form method="post" action="{{ route('conversations.update', $contact->id) }}">@csrf
<div class="form-group"><label>Pipeline stage</label><select class="form-control" name="stage">@foreach(['new','contacted','interested','qualified','customer','lost'] as $stage)<option value="{{ $stage }}" @selected(($crm->stage ?? 'new')===$stage)>{{ ucfirst($stage) }}</option>@endforeach</select></div>
<div class="form-group"><label>Interest</label><select class="form-control" name="interest">@foreach(['unknown','interested','uninterested','follow_up'] as $interest)<option value="{{ $interest }}" @selected(($crm->interest ?? 'unknown')===$interest)>{{ ucfirst(str_replace('_',' ',$interest)) }}</option>@endforeach</select></div>
@if(auth()->user()->ownsCurrentWorkspace())<div class="form-group"><label>Owner</label><select class="form-control" name="assignee_id"><option value="">Unassigned</option>@foreach($members as $member)<option value="{{ $member->id }}" @selected(($crm->assignee_id ?? null)===$member->id)>{{ $member->name }}</option>@endforeach</select></div>@endif
<div class="form-group">
    <label for="score-mode">Scoring</label>
    <select class="form-control" name="manual_score" id="score-mode">
        <option value="0" @selected(!($crm->manual_score ?? false))>Automatic</option>
        <option value="1" @selected($crm->manual_score ?? false)>Manual</option>
    </select>
    <label for="lead-score">Lead score (0 to 100)</label>
    <input class="form-control" id="lead-score" type="number" name="score" min="0" max="100" required value="{{ $crm->score ?? 0 }}">
    <small>Automatic scores refresh every 15 minutes from the last 90 days of activity.</small>
</div>
<script>
(() => {
    const mode = document.getElementById('score-mode');
    const update = () => document.getElementById('lead-score').readOnly = mode.value === '0';
    mode.addEventListener('change',update);
    update();
})();
</script>
<div class="form-group"><label>Remind at (UTC)</label><input class="form-control" type="datetime-local" name="remind_at" value="{{ isset($crm->remind_at) ? str_replace(' ','T',substr($crm->remind_at,0,16)) : '' }}"></div>
<div class="form-group"><label><input type="checkbox" name="out_of_office" value="1" @checked($crm->out_of_office ?? false)> Pause follow-ups while out of office</label></div>
<div class="form-group"><label>Custom fields (JSON object)</label><textarea class="form-control" name="custom_fields">{{ $crm->custom_fields ?? '{}' }}</textarea></div><button class="btn btn-primary">Save details</button></form></section>
<section class="wb-list-section"><header class="wb-section-heading"><h2>Notes and replies</h2></header><form method="post" action="{{ route('conversations.items.store', $contact->id) }}">@csrf
<div class="form-group"><label>Entry type</label><select class="form-control" name="kind"><option value="note">Internal note</option><option value="draft">Reply draft</option></select></div>
<div class="form-group"><label for="parent-message">Reply thread</label><select class="form-control" id="parent-message" name="parent_message_id"><option value="">Latest replied message</option>@foreach($replyMessages as $replyMessage)<option value="{{ $replyMessage->id }}">{{ $replyMessage->subject }} · {{ $replyMessage->sent_at }}</option>@endforeach</select></div>
<div class="form-group"><label>Text</label><textarea class="form-control" name="body" id="conversation-body" rows="5" required></textarea></div><button class="btn btn-primary">Save entry</button></form>
<h3>Saved replies</h3>@foreach($savedReplies as $reply)<details><summary>{{ $reply->title }}</summary><p style="white-space:pre-wrap">{{ $reply->body }}</p><button class="btn btn-sm btn-light" type="button" data-reply-template>Use reply</button></details>@endforeach
<form method="post" action="{{ route('conversations.saved-replies.store') }}">@csrf<div class="form-group"><label>Title</label><input class="form-control" name="title" required></div><div class="form-group"><label>Reply text</label><textarea class="form-control" name="body" required></textarea></div><button class="btn btn-light">Save reusable reply</button></form></section></div>
<script>
document.querySelectorAll('[data-reply-template]').forEach(button=>button.addEventListener('click',()=>{
    const input=document.getElementById('conversation-body');
    input.value=button.previousElementSibling.textContent;
    input.form.elements.kind.value='draft';
    input.focus();
}));
</script>
@endsection
