<ul class="wb-notice-list">
    @forelse($items as $item)
        @php
            $time = \Illuminate\Support\Carbon::parse($item->event_time);
            $icon = match ($item->category) {
                'replies' => 'reply', 'delivery' => 'paper-plane', 'leads' => 'user-friends', default => 'envelope'
            };
        @endphp
        <li>
            <form method="post" action="{{ route('notifications.open', [$workspaceId, $item->event_key]) }}">
                @csrf
                <button class="wb-notice-item" type="submit" data-event="{{ $item->event_key }}" @if(!$item->read_by) data-new @endif>
                    <span class="wb-notice-icon">@include('workbench.nav-icon', ['icon' => $icon])</span>
                    <span class="wb-notice-copy">
                        <strong>@unless($item->read_by)<span class="sr-only">Unread </span>@endunless{{ $item->label }}</strong>
                        <span>{{ $item->contact }}@if($item->subject) &middot; {{ $item->subject }}@endif</span>
                    </span>
                    <time datetime="{{ $time->toIso8601String() }}" title="{{ $time->toDayDateTimeString() }}">{{ $time->diffForHumans() }}</time>
                </button>
            </form>
        </li>
    @empty
        <li class="wb-notice-empty">{{ ($filter ?? '') === 'unread' ? 'No unread notifications' : 'No notifications yet' }}</li>
    @endforelse
</ul>
