@extends('sendportal::layouts.app')

@section('title', __("Subscriber") . " : {$subscriber->full_name}")

@section('heading')
    {{ __('Subscribers') }}
@stop

@section('record-actions')
    @include('workbench.status-create', ['scope' => 'contact'])
    <a class="btn btn-light" href="{{ route('sendportal.subscribers.edit', $subscriber->id) }}"><i class="fa fa-edit" aria-hidden="true"></i> Edit lead</a>
@endsection

@section('content')
    <section class="wb-table-section" aria-labelledby="subscriber-profile-title">
        <h2 class="wb-detail-title" id="subscriber-profile-title">Lead details</h2>
        <div class="wb-records" tabindex="0" role="region" aria-label="Lead details">
            <table class="table" data-detail-summary>
                <thead><tr>@foreach(['Email address','First name','Last name','Subscription','Subscription date','Tags','Lead status'] as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
                <tbody><tr>
                    <th scope="row">{{ $subscriber->email }}</th>
                    <td>{{ $subscriber->first_name ?: '—' }}</td><td>{{ $subscriber->last_name ?: '—' }}</td>
                    <td>{{ $subscriber->unsubscribed_at ? __('Unsubscribed') : __('Subscribed') }}
                        @if($subscriber->unsubscribed_at && isset(\Sendportal\Base\Models\UnsubscribeEventType::$types[$subscriber->unsubscribe_event_id]))
                            <small>{{ \Sendportal\Base\Models\UnsubscribeEventType::$types[$subscriber->unsubscribe_event_id] }}</small>
                        @endif
                    </td>
                    <td>{{ \Sendportal\Base\Facades\Helper::displayDate($subscriber->unsubscribed_at ?? $subscriber->created_at)->format('d M Y') }}</td>
                    <td>{{ $subscriber->tags->pluck('name')->join(', ') ?: '—' }}</td>
                    <td>@include('workbench.status-select', ['scope' => 'contact', 'record' => $subscriber])</td>
                </tr></tbody>
            </table>
        </div>
    </section>

    <div class="card">
        <h2 class="wb-detail-title" id="lead-messages-title">{{ __('Messages') }}</h2>
        <div class="card-table" aria-labelledby="lead-messages-title">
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
                            {{ $message->subject }}
                        </td>
                        <td>
                            @if($message->isCampaign())
                                <i class="fas fa-envelope color-gray-300"></i>
                                <a href="{{ route('sendportal.campaigns.reports.index', $message->source_id) }}">
                                    {{ $message->source->name }}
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
