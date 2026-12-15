<ul class="wb-page-tree">
    @foreach($items as $item)
        @php
            [$label, $name] = $item;
            $parameters = $item[2] ?? [];
            $children = $item[3] ?? [];
            $current = request()->routeIs($name)
                && ($tableKey === null || $tableKey === ($parameters['view'] ?? $defaultTableKey))
                && ($name !== $chooseRoute || request()->route('page') === $parameters['page']);
        @endphp
        @if(Route::has($name))
            <li>
                <a class="wb-secondary-link" data-secondary-link="{{ $name }}" href="{{ route($name, $parameters) }}" @if($current) aria-current="page" @endif>{{ $label }}</a>
                @if($children)
                    <details class="wb-tree-branch" open>
                        <summary aria-label="Subpages of {{ $label }}"></summary>
                        @include('workbench.secondary-pages', ['items' => $children])
                    </details>
                @endif
            </li>
        @endif
    @endforeach
</ul>
