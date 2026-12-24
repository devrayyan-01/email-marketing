@php
    $currentRoute = request()->route()->getName();
@endphp
@foreach(\App\Http\Controllers\RecordSelectionController::PAGES as $section => $pages)
    @continue(isset(\App\Http\Controllers\RecordSelectionController::COLLECTIONS[$section]))
    @foreach($pages as $page => [$label, $destination])
        @if($destination === $currentRoute)
            @php
                $prefix = in_array($section, ['replies', 'outreach'], true) ? $section : 'sendportal.'.$section;
                [, $field, $noun] = \App\Http\Controllers\RecordSelectionController::SOURCES[$section];
                $record = ${$noun};
                $searchLabel = match ($section) {
                    'subscribers' => 'leads', 'outreach' => 'sequences', default => $section,
                };
            @endphp
            <details class="wb-filter-menu wb-menu wb-record-picker" data-record-picker="{{ route($prefix.'.choose', ['page' => $page] + request()->only('view', 'metric', 'interval')) }}">
                <summary>
                    <span class="wb-picker-label">{{ $section === 'journeys' ? 'Journey' : __(ucfirst($noun)) }}</span>
                    <strong>{{ $record->{$field} ?: ucfirst($noun).' #'.$record->id }}</strong>
                    <i class="fas fa-chevron-down" aria-hidden="true"></i>
                </summary>
                <div class="wb-filter-body">
                    <label for="record-filter-search">{{ __('Search :records', ['records' => $searchLabel]) }}</label>
                    <input id="record-filter-search" class="form-control" type="search" placeholder="Search {{ $searchLabel }}" autocomplete="off" maxlength="255">
                    <div class="wb-filter-options" aria-live="polite"></div>
                </div>
            </details>
        @endif
    @endforeach
@endforeach
