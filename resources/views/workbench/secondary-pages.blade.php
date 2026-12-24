<ul class="wb-page-tree">
    @foreach($items as $item)
        @php
            [$label, $name] = $item;
            $parameters = $item[2] ?? [];
            $children = $item[3] ?? [];
            $campaignTab = match ($name) {
                'sendportal.campaigns.index' => 'draft',
                'sendportal.campaigns.sent' => 'sent',
                default => null,
            };
            if ($campaignTab && request()->routeIs('sendportal.campaigns.index', 'sendportal.campaigns.sent')) {
                $parameters += array_filter(request()->only('q', 'days'), 'is_string');
            }
            $current = request()->routeIs($name)
                && ($tableKey === null || $tableKey === ($parameters['view'] ?? $defaultTableKey))
                && (!isset($parameters['page']) || request()->route('page') === $parameters['page']);
        @endphp
        @if(Route::has($name))
            <li>
                <a class="wb-secondary-link" data-secondary-link="{{ $name }}" @if($campaignTab) data-campaign-tab="{{ $campaignTab }}" @endif href="{{ route($name, $parameters) }}" @if($current) aria-current="page" @endif>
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
