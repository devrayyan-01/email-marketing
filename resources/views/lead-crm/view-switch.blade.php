@php
    $query = array_filter(\Illuminate\Support\Arr::only($criteria, ['search','stage','owner','industry','status']),
        fn ($value) => $value !== null && $value !== '');
    $board = request()->routeIs('sendportal.subscribers.crm.pipeline');
@endphp
<nav class="wb-view-switch" aria-label="Lead view">
    <a href="{{ route('sendportal.subscribers.crm.index', $query) }}" @unless($board) aria-current="page" @endunless><i class="fas fa-list" aria-hidden="true"></i> List</a>
    <a href="{{ route('sendportal.subscribers.crm.pipeline', $query) }}" @if($board) aria-current="page" @endif><i class="fas fa-columns" aria-hidden="true"></i> Board</a>
</nav>
