@php
    $currentRoute = request()->route()->getName();
    $nouns = ['campaigns' => 'Campaign', 'templates' => 'Template', 'subscribers' => 'Subscriber', 'messages' => 'Message', 'replies' => 'Reply'];
@endphp
@foreach(\App\Http\Controllers\RecordSelectionController::PAGES as $section => $pages)
    @foreach($pages as $page => [$label, $destination])
        @if($destination === $currentRoute)
            @php $prefix = $section === 'replies' ? 'replies' : 'sendportal.'.$section; @endphp
            <details class="wb-filter-menu wb-menu" data-record-picker="{{ route($prefix.'.choose', ['page' => $page]) }}">
                <summary><i class="fas fa-filter" aria-hidden="true"></i> Filters</summary>
                <div class="wb-filter-body">
                    <label for="record-filter-search">{{ $nouns[$section] }}</label>
                    <input id="record-filter-search" class="form-control" type="search" placeholder="Search {{ $section }}" autocomplete="off" maxlength="255">
                    <div class="wb-filter-options" aria-live="polite"></div>
                </div>
            </details>
        @endif
    @endforeach
@endforeach
