@extends('sendportal::layouts.app')

@section('title', $campaign->name)

@section('content')
    @include('sendportal::campaigns.reports.partials.nav')

    <div class="card">
        <div class="card-table table-responsive">
            <table class="table" aria-label="{{ __('Sent emails') }}">
                <thead>
                    <tr>
                        @foreach(['Recipient', 'Subject', 'Sent', 'Status', 'From', 'Actions'] as $label)
                            <th scope="col">{{ __($label) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($messages as $message)
                        @php($url = route('sendportal.messages.show', $message->id))
                        <tr data-sent-message="{{ $message->id }}">
                            <td><a href="{{ $url }}">{{ $message->recipient_email }}</a></td>
                            <td><span class="wb-sent-subject" title="{{ $message->subject }}">{{ $message->subject }}</span></td>
                            <td>{{ $message->sent_at->format('d M Y, H:i T') }}</td>
                            <td>
                                @if($message->complained_at)
                                    <span class="badge badge-danger">{{ __('Complained') }}</span>
                                @else
                                    @include('sendportal::messages.partials.status-row')
                                @endif
                            </td>
                            <td>{{ $message->from_email }}</td>
                            <td><a class="btn btn-sm btn-light" href="{{ $url }}">{{ __('View email') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><p class="empty-table-text">{{ __('No emails have been sent for this campaign.') }}</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @include('sendportal::layouts.partials.pagination', ['records' => $messages])
@endsection
