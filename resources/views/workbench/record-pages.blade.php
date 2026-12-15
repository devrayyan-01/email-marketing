@php $pages = ($paginator ?? $pages)->appends(request()->only(['search','name','tags','type','status','q','days','tag_id','view'])); @endphp
<div class="wb-record-pages" data-page-size="{{ $pages->perPage() }}" data-page="{{ $pages->currentPage() }}" data-total="{{ $pages->total() }}">
    @if($pages->hasPages())
        {{ $pages->onEachSide(1)->links('pagination::bootstrap-4') }}
    @endif
</div>
