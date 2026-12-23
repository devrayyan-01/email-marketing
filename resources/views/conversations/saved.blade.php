@extends('sendportal::layouts.app')
@section('title', 'Saved replies')
@section('heading', 'Saved replies')
@section('content')
<div class="wb-list-page">
    <section class="wb-list-section">
        <header class="wb-section-heading">
            <h2>Reply library</h2>
            <a class="btn btn-primary wb-form-launch" href="#new-reply" data-form-title="New saved reply" aria-haspopup="dialog"><i class="fas fa-plus" aria-hidden="true"></i> New reply</a>
        </header>
        @if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
        <div class="wb-records" tabindex="0" aria-label="Saved replies">
            <table class="table">
                <thead><tr><th>Title</th><th>Reply text</th><th>Created</th></tr></thead>
                <tbody>
                @forelse($savedReplies as $reply)
                    <tr><th scope="row">{{ $reply->title }}</th><td class="wb-thread-text">{{ $reply->body }}</td><td>{{ $reply->created_at }}</td></tr>
                @empty
                    <tr><td colspan="3">No saved replies yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $savedReplies->links() }}
    </section>
    <div data-form-section class="card" id="new-reply">
        <div class="card-header">New saved reply</div>
        <div class="card-body">
            <form method="post" action="{{ route('conversations.saved-replies.store') }}">
                @csrf
                <div class="form-group"><label for="reply-title">Title</label><input class="form-control" id="reply-title" name="title" maxlength="120" value="{{ old('title') }}" required></div>
                <div class="form-group"><label for="reply-body">Reply text</label><textarea class="form-control" id="reply-body" name="body" rows="5" required>{{ old('body') }}</textarea></div>
                <button class="btn btn-primary">Save reply</button>
            </form>
        </div>
    </div>
</div>
@endsection
