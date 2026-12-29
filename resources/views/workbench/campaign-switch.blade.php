@php
    $calendar = $calendar ?? false;
    $selection = ['q' => $search !== '' ? $search : null, 'folder' => $folder ?: null];
    $current = $tab ?? request('tab', 'all');
    if (!is_string($current) || !isset(\App\Services\CampaignWorkbench::VIEWS[$current])) $current = 'all';
@endphp
@push('css')
<style>
.campaign-switch,.campaign-switch form {display:flex;align-items:center;flex-wrap:wrap;gap:.5rem}
.campaign-switch {justify-content:space-between;margin-block:1rem;gap:.85rem}
.campaign-switch .form-control {width:auto;max-width:13rem}
.campaign-stages nav {max-width:100%}
@media(min-width:64.01rem){
    html[data-secondary=open] .mail-workbench:has([data-secondary-section=campaigns] .wb-tree-branch[open]) .campaign-stages {display:none}
}
@media(max-width:40rem){.campaign-switch {margin-block:.6rem}.campaign-switch nav a {padding:.48rem .65rem}.campaign-stages nav {gap:.22rem}.campaign-stages nav a {font-size:.8rem;padding:.4rem .48rem}}
@media(max-width:32rem) {
    .campaign-switch form {display:grid;grid-template-columns:minmax(0,1fr) auto;width:100%;align-items:stretch}
    .campaign-switch form .form-control {width:100%;max-width:none;min-width:0}
    .campaign-switch form input[type=search],.campaign-switch form:has(input[type=search]) > a {grid-column:1/-1}
    .campaign-switch .campaign-page-actions {width:100%}
}
</style>
@endpush
<div class="campaign-switch wb-action-group">
    <nav class="wb-view-switch" aria-label="Campaign view">
        <a href="{{ route('sendportal.campaigns.index', $selection + ['tab'=>$current]) }}" @unless($calendar) aria-current="page" @endunless><i class="fas fa-list" aria-hidden="true"></i> List</a>
        <a data-calendar-switch href="{{ route('sendportal.campaigns.index', $selection + ['view'=>'calendar','tab'=>$current]) }}" @if($calendar) aria-current="page" @endif><i class="far fa-calendar-alt" aria-hidden="true"></i> Calendar</a>
    </nav>
    <form action="{{ route('sendportal.campaigns.index') }}" method="get" data-standalone-search>
        <input type="hidden" name="tab" value="{{ $current }}">
        @if($calendar)
            <input type="hidden" name="view" value="calendar">
            <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
            <input type="search" name="q" value="{{ $search }}" class="form-control" aria-label="Search campaigns" placeholder="Search campaigns">
        @else
            <input type="hidden" name="q" value="{{ $search }}">
            <input type="hidden" name="days" value="{{ $days }}">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
        @endif
        <select name="folder" class="form-control" aria-label="Filter by folder" data-auto-status>
            <option value="">All folders</option>
            @foreach($folders as $key => $label)
                <option value="{{ $key }}" @selected($folder === (int) $key)>{{ $label }}</option>
            @endforeach
        </select>
        @if($calendar)<button class="btn btn-light">Search</button>@endif
        <noscript><button class="btn btn-light">Apply</button></noscript>
        <a href="#new-campaign-folder" class="btn btn-light wb-form-launch" data-form-title="New folder" aria-haspopup="dialog">New folder</a>
    </form>
    @unless($calendar)
        <div class="campaign-page-actions wb-action-group">
            <a class="campaign-editor-link btn btn-light" href="{{ route('editor.index') }}"><i class="fas fa-pen-nib" aria-hidden="true"></i> Campaign editor</a>
            <a class="campaign-new-link btn btn-primary" href="{{ route('sendportal.campaigns.create') }}"><i class="fas fa-plus" aria-hidden="true"></i> New campaign</a>
        </div>
    @endunless
    <details data-form-section id="new-campaign-folder">
        <summary>New folder</summary>
        <form class="wb-sequence-form" method="post" action="{{ route('sendportal.campaigns.tools.folders.create') }}">
            @csrf
            <label>Folder name<input class="form-control" name="name" placeholder="Product launches" maxlength="120" required></label>
            <button class="btn btn-primary">Create folder</button>
        </form>
    </details>
</div>
@unless($calendar)
    <div class="campaign-switch campaign-stages">
        <nav class="wb-view-switch" aria-label="Delivery stage">
            @foreach(\App\Services\CampaignWorkbench::VIEWS as $key => $label)
                <a data-campaign-tab="{{ $key }}" href="{{ route('sendportal.campaigns.index', $selection + ['tab'=>$key,'days'=>$days]) }}" @if($tab === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>
@endunless
