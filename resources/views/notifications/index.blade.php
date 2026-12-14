@extends('sendportal::layouts.app')
@section('heading', 'Notifications')
@section('title', 'Notifications')
@section('content')
<section class="wb-notices">
    <div class="wb-notice-tools">
        <nav aria-label="Filter notifications">
            @foreach($filters as $choice)
                <a href="{{ route('notifications.index', $choice === 'all' ? [] : ['filter' => $choice]) }}"
                   @if($filter === $choice) aria-current="page" @endif>{{ ucfirst($choice) }}</a>
            @endforeach
        </nav>
        @if($hasUnread)
            @include('notifications.read-all')
        @endif
    </div>
    @include('notifications.items')
    {{ $items->links() }}
</section>
@endsection
