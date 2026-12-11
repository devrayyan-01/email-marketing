@php $pages = ($paginator ?? $pages)->appends(request()->only(['per_page','search','type','status','q','days','tag_id'])); @endphp
<div class="wb-record-pages" data-page-size="{{ $pages->perPage() }}" data-page="{{ $pages->currentPage() }}" data-total="{{ $pages->total() }}">
    @if($pages->hasPages())
        {{ $pages->onEachSide(1)->links('pagination::bootstrap-4') }}
    @endif
</div>
