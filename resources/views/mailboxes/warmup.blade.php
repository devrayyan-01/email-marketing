@php($progress = app(\App\Mail\MailboxSafety::class)->progress($mailbox, \Carbon\CarbonImmutable::now('UTC')))
<div>
    <strong>{{ $progress['percent'] }}% cap</strong> · {{ $limits['daily'] }}/day · {{ $limits['minute'] }}/min
    <progress class="wb-warmup-progress" aria-label="Warm-up days for {{ $mailbox->address }}"
              value="{{ $progress['completed'] }}" max="14"></progress>
    <small class="d-block text-muted">
        @if($mailbox->warmup_stopped && $progress['completed'] < 14) Warm-up stopped · @endif
        {{ $progress['completed'] === 14 ? 'Warm-up complete' : $progress['completed'].' of 14 active days' }}
        @if($progress['today']) · Today counts at midnight UTC @endif
    </small>
</div>
