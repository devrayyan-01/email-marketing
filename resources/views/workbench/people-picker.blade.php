<div class="wb-people" data-people="{{ $kind }}"
     @if($kind !== 'team') data-url="{{ route('audience.leads') }}" @endif>
    @if(in_array($kind, ['campaign','outreach','leads']))
        <details class="wb-recipient-filters" @if(!empty($preset)) open @endif>
            <summary class="btn btn-light"><i class="fas fa-filter" aria-hidden="true"></i> Filters <span data-count></span></summary>
            <input type="hidden" name="target_kind" value="{{ $kind }}">
            @if($kind === 'outreach')
                <input type="hidden" name="sequence_id" value="{{ $sequence->id }}">
            @endif
            <div class="wb-recipient-choices">
                @if(isset($lists) && $lists->isNotEmpty())
                    <fieldset class="wb-filter-options">
                        <legend>Lists</legend>
                        @foreach($lists as $list)
                            <label><input name="{{ $kind === 'campaign' ? 'tags[]' : 'filter_lists[]' }}" type="checkbox" value="{{ $list->id }}"
                                @checked(in_array($list->id, $preset ?? []))> {{ $list->name }}
                                @isset($list->eligible_count) ({{ $list->eligible_count }}) @endisset</label>
                        @endforeach
                    </fieldset>
                @endif
                @include('workbench.tag-filter')
            </div>
        </details>
    @endif
    <div class="wb-people-input">
        <input type="search" class="form-control" autocomplete="off" maxlength="255"
            aria-label="{{ $kind === 'team' ? 'Find teammates' : 'Find leads' }}"
            placeholder="{{ $kind === 'team' ? 'Add teammates by name or email' : 'Search leads by name or email' }}"
            aria-expanded="false" aria-controls="{{ $kind }}-choices"
            @if($kind === 'single' && !empty($selectLeadId)) required value="{{ $lead?->email }}"
            @elseif($kind === 'single') name="email" value="{{ old('email') }}" @endif>
        @if($kind === 'single' && !empty($selectLeadId))
            <input type="hidden" name="subscriber_id" value="{{ $lead?->id }}">
        @endif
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
