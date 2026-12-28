@php($progress = app(\App\Mail\MailboxSafety::class)->progress($mailbox, \Carbon\CarbonImmutable::now('UTC')))
<div>
    <strong>{{ $progress['percent'] }}%</strong> · {{ $limits['daily'] }}/day · {{ $limits['minute'] }}/min
    <small class="d-block text-muted">
        {{ $progress['completed'] === 14 ? 'Warm-up complete' : $progress['completed'].' of 14 active days' }}
        @if($progress['today']) · Today counts at midnight UTC @endif
    </small>
</div>
