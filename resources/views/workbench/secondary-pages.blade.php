<ul class="wb-page-tree">
    @foreach($items as $item)
        @php
            [$label, $name] = $item;
            $parameters = $item[2] ?? [];
            $children = $item[3] ?? [];
            $current = (request()->routeIs($name)
                    || ($name === 'sendportal.subscribers.crm.index' && request()->routeIs('sendportal.subscribers.crm.pipeline'))
                    || ($name === 'sendportal.campaigns.reports.index' && request()->routeIs('sendportal.campaigns.reports.*')))
                && ($tableKey === null || $tableKey === ($parameters['view'] ?? $defaultTableKey))
                && (!isset($parameters['page']) || request()->route('page') === $parameters['page']);
        @endphp
        @if(Route::has($name))
            <li>
                <a class="wb-secondary-link" data-secondary-link="{{ $name }}" href="{{ route($name, $parameters) }}" @if($current) aria-current="page" @endif>
                    <i aria-hidden="true" class="wb-tree-icon far {{ $children ? 'fa-folder' : 'fa-file-alt' }}"></i>
                    <span>{{ $label }}</span>
                </a>
                @if($children)
                    <details class="wb-tree-branch" @if($section !== 'reports' || $current || request()->routeIs(...array_column($children, 1))) open @endif>
                        <summary aria-label="Subpages of {{ $label }}"></summary>
                        @include('workbench.secondary-pages', ['items' => $children])
                    </details>
                @endif
            </li>
        @endif
    @endforeach
</ul>
