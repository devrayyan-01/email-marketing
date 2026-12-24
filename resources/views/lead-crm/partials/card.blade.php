@php
    $fullName = trim($lead->first_name.' '.$lead->last_name);
    $label = $fullName ?: ($lead->company ?: $lead->email);
    $initials = mb_strtoupper(mb_substr($label,0,1).($lead->first_name ? mb_substr($lead->last_name ?? '',0,1) : ''));
@endphp
<article class="lead-pipeline-card" draggable="true">
    <a draggable="false" href="{{ route('sendportal.subscribers.crm.show',$lead->id) }}" title="{{ $lead->email }}">
        <span class="pipeline-initials" aria-hidden="true">{{ $initials }}</span>
        <span class="pipeline-identity">
            <strong>{{ $label }}</strong>
            @if($label !== $lead->email)<small>{{ $lead->email }}</small>@endif
            @if($fullName && $lead->company)<small>{{ $lead->company }}</small>@endif
        </span>
    </a>
    <form method="post" action="{{ route('sendportal.subscribers.crm.stage',$lead->id) }}">
        @csrf @method('PUT')
        <label class="pipeline-move" title="Change stage">
            <i class="fas fa-chevron-down" aria-hidden="true"></i>
            <select name="stage" aria-label="Change stage for {{ $lead->email }}">
                @foreach($stages as $option)
                    <option value="{{ $option }}" @selected($stage === $option)>{{ ucfirst($option) }}</option>
                @endforeach
            </select>
        </label>
    </form>
</article>
