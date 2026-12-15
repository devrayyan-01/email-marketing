@php($leadTags = $subscriber->tags->unique('id')->values())
<span class="wb-tags">
    @forelse(($compact ?? false) ? $leadTags->take(1) : $leadTags as $tag)
        @include('workbench.tag')
    @empty
        &mdash;
    @endforelse
    @if(($compact ?? false) && $leadTags->count() > 1)
        <button type="button" class="wb-tags-more" popovertarget="lead-tags-{{ $subscriber->id }}"
                aria-label="All {{ $leadTags->count() }} tags for {{ $subscriber->email }}">+{{ $leadTags->count() - 1 }}</button>
        <span class="wb-tag-list" id="lead-tags-{{ $subscriber->id }}" popover="auto" role="group" aria-label="All tags">
            @foreach($leadTags as $tag)
                @include('workbench.tag')
            @endforeach
        </span>
    @endif
</span>
