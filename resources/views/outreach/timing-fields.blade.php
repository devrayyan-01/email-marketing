<fieldset class="wb-sequence-timing">
    <legend>Send timing</legend>
    <label>Timing type
        <select class="form-control" name="timing_mode" data-timing-mode>
            <option value="delay" @selected(!$fixed)>After a delay</option>
            <option value="fixed" @selected($fixed)>Specific date and time</option>
        </select>
    </label>
    <label data-timing-delay @if($fixed) style="display:none" @endif>Hours after {{ $description }}
        <input class="form-control" type="number" name="delay_hours" min="0" max="2160" value="{{ $delay }}">
    </label>
    <label data-timing-fixed @if(!$fixed) style="display:none" @endif>Date and time (UTC)
        <input class="form-control" type="datetime-local" name="scheduled_at" value="{{ $fixed ? \Carbon\CarbonImmutable::parse($fixed, 'UTC')->format('Y-m-d\\TH:i') : '' }}">
    </label>
    <small>A contact enrolled after a fixed time will not receive that step.</small>
</fieldset>
@once
@push('js')
<script>
function syncStepTiming(mode) {
    const group = mode.closest('.wb-sequence-timing');
    const fixed = mode.value === 'fixed';
    group.querySelector('[data-timing-delay]').style.display = fixed ? 'none' : '';
    group.querySelector('[data-timing-fixed]').style.display = fixed ? '' : 'none';
    group.querySelector('[name="delay_hours"]').required = !fixed;
    group.querySelector('[name="scheduled_at"]').required = fixed;
    group.querySelector('[name="delay_hours"]').disabled = fixed;
    group.querySelector('[name="scheduled_at"]').disabled = !fixed;
}
document.addEventListener('change', event => {
    if (event.target.matches('[data-timing-mode]')) syncStepTiming(event.target);
});
document.querySelectorAll('[data-timing-mode]').forEach(syncStepTiming);
</script>
@endpush
@endonce
