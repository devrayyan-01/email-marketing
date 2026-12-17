@extends('sendportal::layouts.app')

@section('title', $campaign->name)
@section('heading', $campaign->name)

@section('content')
    @include('sendportal::campaigns.reports.partials.nav')

    <div class="card">
        <div class="card-table table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Lead') }}</th>
                        <th>{{ __('Subject') }}</th>
                        <th>{{ __('Sent') }}</th>
                        <th>{{ __('Delivered') }}</th>
                        <th>{{ __('Opened') }}</th>
                        <th>{{ __('Clicked') }}</th>
                        <th>{{ __('Confirmed signup') }}</th>
                        <th>{{ __('Converted') }}</th>
                        <th>{{ __('Bounced') }}</th>
                        <th>{{ __('Complained') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($messages as $message)
                        <tr>
                            <td>
                                @if($message->subscriber_id)
                                    <a href="{{ route('sendportal.subscribers.show', $message->subscriber_id) }}">{{ $message->recipient_email }}</a>
                                @else
                                    {{ $message->recipient_email }}
                                @endif
                            </td>
                            <td>{{ $message->subject }}</td>
                            <td>{{ \Sendportal\Base\Facades\Helper::displayDate($message->sent_at) }}</td>
                            <td>{{ \Sendportal\Base\Facades\Helper::displayDate($message->delivered_at) }}</td>
                            <td>{{ \Sendportal\Base\Facades\Helper::displayDate($message->opened_at) }}</td>
                            <td>{{ \Sendportal\Base\Facades\Helper::displayDate($message->clicked_at) }}</td>
                            @foreach(['signup_at', 'converted_at'] as $event)
                                @php($at = $outcomes->get($message->id)?->$event)
                                <td>{{ \Sendportal\Base\Facades\Helper::displayDate($at ? \Illuminate\Support\Carbon::parse($at) : null) }}</td>
                            @endforeach
                            <td>{{ \Sendportal\Base\Facades\Helper::displayDate($message->bounced_at) }}</td>
                            <td>{{ \Sendportal\Base\Facades\Helper::displayDate($message->complained_at) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10"><p class="empty-table-text">{{ __('No emails have been sent for this campaign.') }}</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('sendportal::layouts.partials.pagination', ['records' => $messages])
@endsection
