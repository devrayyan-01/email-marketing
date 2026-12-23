@extends('sendportal::layouts.app')
@section('title', 'Conversation')
@section('heading', 'Conversation')
@section('content')
<div class="wb-list-page">
    <section class="wb-list-section">
        <header class="wb-section-heading"><h2>{{ $contact->email }}</h2></header>
        @if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
        @php
        $thread = collect();
        foreach($messages as $message) $thread->push(['at'=>$message->sent_at ?? $message->created_at, 'kind'=>'outgoing', 'record'=>$message]);
        foreach($events as $event) $thread->push(['at'=>$event->occurred_at, 'kind'=>'incoming', 'record'=>$event]);
        foreach($items as $item) $thread->push(['at'=>$item->created_at, 'kind'=>$item->kind, 'record'=>$item]);
        $thread = $thread->sortBy('at');
        @endphp
        <div class="wb-records" tabindex="0" aria-label="Conversation history">
            <table class="table">
                <thead><tr><th>Time</th><th>Type</th><th>Message</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($thread as $entry)
                    @php
                        $record = $entry['record'];
                    @endphp
                    <tr>
                        <td>{{ $entry['at'] }}</td>
                        <td><span class="badge">{{ ucfirst($entry['kind']) }}</span></td>
                        <td>
                            @if($entry['kind']==='outgoing')
                                {{ $record->subject }}
                            @elseif($entry['kind']==='incoming')
                                <strong>{{ $record->reply_subject }}</strong>
                                <div class="wb-thread-text">{{ $record->reply_text }}</div>
                            @else
                                <div class="wb-thread-text">{{ $record->body }}</div>
                                @if($entry['kind']==='draft' && $record->parent_message_id)
                                    <small>Reply to message #{{ $record->parent_message_id }}</small>
                                @endif
                            @endif
                        </td>
                        <td><div class="wb-inline-actions">
                            @if($entry['kind']==='outgoing')
                                <a class="btn btn-sm btn-light" href="{{ route('sendportal.messages.show', $record->id) }}">View message</a>
                                @if($record->sent_at && $record->hash)
                                    <a class="btn btn-sm btn-light" href="{{ route('conversations.preferences', $record->hash) }}">Preferences</a>
                                @endif
                            @endif
                            @if($entry['kind']==='draft' && !in_array($record->id,$queued) && $events->isNotEmpty() && \App\Http\Controllers\AutomationController::allowed(auth()->user()))
                            <form method="post" action="{{ route('conversations.queue',[$contact->id,$record->id]) }}">@csrf
                            <input type="hidden" name="workspace_id" value="{{ $contact->workspace_id }}">
                            <button class="btn btn-light btn-sm">{{ config('delivery.external') ? 'Queue reply' : 'Queue local preview' }}</button></form>
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="4">No messages or notes yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
