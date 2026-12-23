@extends('sendportal::layouts.app')
@section('title', 'Notes and replies')
@section('heading', 'Notes and replies')
@section('content')
<div class="wb-list-page">
    <section class="wb-list-section">
        <header class="wb-section-heading"><h2>{{ $contact->email }}</h2></header>
        @if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
        <form class="wb-page-fields" method="post" action="{{ route('conversations.items.store', $contact->id) }}">
            @csrf
            <div class="form-group">
                <label for="entry-kind">Entry type</label>
                <select class="form-control" id="entry-kind" name="kind">
                    <option value="note">Internal note</option>
                    <option value="draft" @selected(old('kind') === 'draft')>Reply draft</option>
                </select>
            </div>
            <div class="form-group">
                <label for="parent-message">Reply thread</label>
                <select class="form-control" id="parent-message" name="parent_message_id">
                    <option value="">Latest replied message</option>
                    @foreach($replyMessages as $message)
                        <option value="{{ $message->id }}" @selected(old('parent_message_id') == $message->id)>{{ $message->subject }} &middot; {{ $message->sent_at }}</option>
                    @endforeach
                </select>
            </div>
            @if($savedReplies->isNotEmpty())
                <div class="form-group">
                    <label for="reply-template">Saved reply</label>
                    <select class="form-control" id="reply-template">
                        <option value="">Choose a reply</option>
                        @foreach($savedReplies as $reply)
                            <option value="{{ $reply->id }}" data-body="{{ $reply->body }}">{{ $reply->title }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="form-group wb-field-wide">
                <label for="conversation-body">Message</label>
                <textarea class="form-control" name="body" id="conversation-body" rows="7" required>{{ old('body') }}</textarea>
            </div>
            <div class="wb-field-wide"><button type="submit" class="btn btn-primary">Save entry</button></div>
        </form>
        <script>
            document.getElementById('reply-template')?.addEventListener('change', function () {
                const body = this.selectedOptions[0]?.dataset.body;
                if (!body) return;
                const field = document.getElementById('conversation-body');
                field.setRangeText(body,field.selectionStart,field.selectionEnd,'end');
                field.form.elements.kind.value = 'draft';
                field.focus();
                this.value = '';
            });
        </script>
    </section>
</div>
@endsection
