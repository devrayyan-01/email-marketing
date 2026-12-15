<section class="wb-table-section" aria-label="Reply details">
    <header class="wb-section-heading"><h2 class="wb-detail-title">{{ isset($reply) ? __('Received reply') : __('Example reply · Demo') }}</h2><div class="wb-inline-actions">
        <a class="btn btn-light" href="{{ route('replies.index') }}">All replies</a>
        @if($reply->original_id ?? null)
            <a class="btn btn-light" href="{{ route('sendportal.messages.show', $reply->original_id) }}">View original email</a>
        @endif
    </div></header>
    <div class="wb-records" role="region" aria-label="Reply information" tabindex="0">
        <table class="table" data-detail-summary>
            <thead><tr>@foreach(['From','Subject','In reply to','Received (UTC)'] as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
            <tbody><tr>
                <th scope="row">{{ isset($reply) ? ($reply->contact ?: '—') : 'alex@example.test' }}</th>
                <td>{{ isset($reply) ? ($reply->reply_subject ?: '—') : 'Re: Product walkthrough' }}</td>
                <td>{{ isset($reply) ? ($reply->original_subject ?: '—') : 'Product walkthrough' }}</td>
                <td>{{ isset($reply) ? $reply->occurred_at : '10 Jun 2026, 14:30' }}</td>
            </tr></tbody>
        </table>
    </div>
    <p class="wb-reply-text mt-3">{{ isset($reply) ? ($reply->reply_text ?: '—') : 'Thanks for the overview. Could you send me the product walkthrough?' }}</p>
</section>
