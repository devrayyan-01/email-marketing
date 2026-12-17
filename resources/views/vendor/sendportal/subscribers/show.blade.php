@extends('sendportal::layouts.app')

@section('title', __("Subscriber") . " : {$subscriber->full_name}")

@section('heading')
    Lead details
@stop

@section('record-actions')
    <a class="btn btn-light" href="{{ route('sendportal.subscribers.index') }}">All leads</a>
    <a class="btn btn-light" href="{{ route('sendportal.subscribers.edit', $subscriber->id) }}"><i class="fa fa-edit" aria-hidden="true"></i> Edit lead</a>
@endsection

@section('content')
    <section class="wb-table-section" aria-labelledby="subscriber-profile-title">
        <h2 class="wb-detail-title" id="subscriber-profile-title">{{ $subscriber->email }}</h2>
        <div class="wb-inline-actions">
            <span>{{ $subscriber->full_name }}</span>
            <span>{{ $subscriber->unsubscribed_at ? __('Unsubscribed') : ($subscriber->outreach_only ? __('Cold outreach') : __('Newsletter')) }}
                {{ \Sendportal\Base\Facades\Helper::displayDate($subscriber->unsubscribed_at ?? $subscriber->created_at)->format('d M Y') }}</span>
            @if($subscriber->unsubscribed_at && isset(\Sendportal\Base\Models\UnsubscribeEventType::$types[$subscriber->unsubscribe_event_id]))
                <span>{{ \Sendportal\Base\Models\UnsubscribeEventType::$types[$subscriber->unsubscribe_event_id] }}</span>
            @endif
            @include('workbench.lead-tags')
            @include('workbench.status-select', ['scope' => 'contact', 'record' => $subscriber])
        </div>
    </section>

    <div class="wb-table-section mt-4">
        <h2 class="wb-detail-title" id="lead-messages-title">{{ __('Messages') }}</h2>
        <div class="wb-records" tabindex="0" aria-labelledby="lead-messages-title">
            <table class="table">
                <thead>
                <tr>
                    <th>{{ __('Date') }}</th>
                    <th>{{ __('Subject') }}</th>
                    <th>{{ __('Source') }}</th>
                    <th>{{ __('Status') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse($subscriber->messages as $message)
                    <tr class="campaign-link">
                        <td>
                            {{ $message->sent_at ?? $message->created_at }}
                        </td>
                        <td>
                            <a href="{{ route('sendportal.messages.show', $message->id) }}">{{ $message->subject ?: 'View email' }}</a>
                        </td>
                        <td>
                            @if($message->isCampaign())
                                <i class="fas fa-envelope color-gray-300"></i>
                                <a href="{{ route('sendportal.campaigns.reports.index', $message->source_id) }}">
                                    {{ $message->source->name ?? 'Campaign' }}
                                </a>
                            @elseif(\Sendportal\Base\Facades\Helper::isPro() && $message->isAutomation())
                                <i class="fas fa-sync-alt color-gray-300"></i>
                                <a href="{{ route('sendportal.automations.show', $message->source->automation_step->automation_id) }}">
                                    {{ $message->source->automation_step->automation->name }}
                                </a>
                            @endif
                        </td>
                        <td>
                            @include('sendportal::messages.partials.status-row')
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="100%">
                            <p class="empty-table-text">{{ __('No Messages') }}</p>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

@stop
