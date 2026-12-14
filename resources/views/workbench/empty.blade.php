@if ($missingValue ?? false)
    <span aria-hidden="true">&mdash;</span><span class="sr-only">{{ $message ?? __('Not available') }}</span>
@else
    <span class="wb-empty-label">{{ $message ?? __('No records yet') }}</span>
@endif
