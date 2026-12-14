<span class="wb-tags">
    @forelse($subscriber->tags as $tag)
        @include('workbench.tag')
    @empty
        &mdash;
    @endforelse
</span>
