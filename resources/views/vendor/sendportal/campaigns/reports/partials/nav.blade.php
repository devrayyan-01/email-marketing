<ul class="nav nav-pills mb-3" aria-label="{{ __('Campaign report') }}">
    @foreach(\App\Http\Controllers\RecordSelectionController::PAGES['campaigns'] as $page => [$label, $destination])
        @continue($page === 'status')
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs($destination) ? 'active' : '' }}"
               @if(request()->routeIs($destination)) aria-current="page" @endif
               href="{{ route($destination, $campaign->id) }}">{{ __($page === 'report' ? 'Overview' : $label) }}</a>
        </li>
    @endforeach
</ul>
