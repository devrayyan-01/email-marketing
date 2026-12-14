<div class="wb-notice-tools" data-unread="{{ $unread > 99 ? '99+' : $unread }}" data-user="{{ auth()->id() }}">
    <strong>Notifications</strong>
    @if($unread)
        @include('notifications.read-all')
    @endif
</div>
@include('notifications.items')
<a class="wb-notice-all" href="{{ route('notifications.index') }}">View all notifications <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
