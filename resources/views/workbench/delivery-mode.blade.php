@if(config('delivery.external'))
    @php
        $id = (int) auth()->user()->currentWorkspaceId();
        $policy = \App\Mail\DeliveryPolicy::current();
        $selected = auth()->user()->currentWorkspace()->delivery_mode;
        $available = $policy->permitsMode($id, $selected);
    @endphp
    <form method="post" class="wb-inline-actions mb-3" action="{{ route('delivery.mode') }}">
        @csrf
        @if(request()->routeIs('sendportal.email_services.operations.index'))
            <input type="hidden" name="return_to" value="operations">
        @endif
        <input type="hidden" name="workspace_id" value="{{ $id }}">
        <label class="mb-0" for="delivery-mode">Workspace delivery</label>
        <select id="delivery-mode" class="form-control wb-status-select" name="mode">
            @foreach(['disabled'=>'Off','pilot'=>'Test','live'=>'Live'] as $value=>$label)
                <option value="{{ $value }}" @selected($value === $selected)
                    @disabled(!$policy->permitsMode($id, $value))>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-light">Save mode</button>
        @unless($available)<span class="badge badge-warning">Sending blocked</span>@endunless
        @foreach(['pilot'=>'Test','live'=>'Live'] as $mode=>$label)
            @if($reason = $policy->modeBlocker($id, $mode))
                <small class="text-muted">{{ $label }} · {{ $reason }}</small>
            @endif
        @endforeach
    </form>
@else
    <div class="wb-inline-actions mb-3"><strong>Workspace delivery</strong>
        <span class="badge badge-secondary">Local preview</span>
        <span class="text-muted">External sending off</span>
    </div>
@endif
