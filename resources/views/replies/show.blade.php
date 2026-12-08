@extends('sendportal::layouts.app')
@section('heading', 'Replies')
@section('title', 'Reply')
@section('content')
<a class="btn btn-light mb-3" href="{{ route('replies.index', ['page' => max(1, request()->integer('page', 1))]) }}">Back to replies</a>
<article class="card">
    <div class="card-header">
        <h2 class="h5 mb-1 text-break">{{ $reply->reply_subject ?: 'Reply' }}</h2>
        <span>{{ $reply->contact ?? 'Unknown contact' }}</span>
        <small class="text-muted ml-2">{{ $reply->occurred_at }} UTC</small>
    </div>
    <div class="card-body">
        @if($reply->original_subject)
            <p class="text-muted text-break">In reply to {{ $reply->original_subject }}</p>
        @endif
        @if(filled($reply->reply_text))
            <div class="wb-reply-text">{{ $reply->reply_text }}</div>
        @else
            <p class="text-muted mb-0">This reply was recorded without message text.</p>
        @endif
    </div>
</article>
@endsection
