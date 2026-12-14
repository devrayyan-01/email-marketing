<div class="wb-people" data-people="{{ $kind }}"
     @if($kind !== 'team') data-url="{{ route('audience.leads') }}" @endif>
    <div class="wb-people-input">
        <input type="search" class="form-control" autocomplete="off" maxlength="255"
            aria-label="{{ $kind === 'team' ? 'Find teammates' : 'Find leads' }}"
            placeholder="{{ $kind === 'team' ? 'Add teammates by name or email' : 'Search leads by name or email' }}"
            aria-expanded="false" aria-controls="{{ $kind }}-choices"
            @if($kind === 'single') name="email" value="{{ old('email') }}" @endif>
        <button type="button" aria-label="Show options" class="wb-people-toggle"><i class="fas fa-chevron-down" aria-hidden="true"></i></button>
    </div>
    <div id="{{ $kind }}-choices" class="wb-people-panel" hidden>
        <div class="wb-people-tools">
            <button type="button" data-all hidden>Select all</button>
            <button type="button" data-clear>Clear</button>
            <button type="button" data-close>Done</button>
        </div>
        <div class="wb-people-options"></div>
        <button type="button" data-more hidden>Show more</button>
    </div>
    <div class="wb-people-summary" role="status"></div>
    <div class="wb-people-values"></div>
</div>
