@extends('sendportal::layouts.app')

@section('title', __('Message'))

@section('heading', $message->sent_at ? __('Sent message') : __('Draft message'))

@section('content')

    <script>
        function resizeTextArea(element) {
            const newHeight = element.contentWindow.document.body.scrollHeight;
            element.height = (newHeight + 10) + "px";
        }

    </script>

    <div class="card mb-5">
        @unless($message->sent_at)
            <div class="card-header card-header-accent">
                <form action="{{ route('sendportal.messages.send') }}" method="post">
                    @csrf
                    <input type="hidden" name="id" value="{{ $message->id }}">
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('Send now') }}</button>
                </form>
            </div>
        @endunless
        <div class="card-body">
            <table class="wb-message-details">
                <tbody>
                @if(isset($campaign))
                    <tr><th scope="row">{{ __('Campaign') }}</th><td>{{ $campaign->name }}</td></tr>
                @endif
                <tr>
                    <th scope="row">{{ __('To') }}</th>
                    <td>{{ $message->recipient_email }}</td>
                </tr>
                <tr>
                    <th scope="row">{{ __('Subject') }}</th>
                    <td>{{ $subject }}</td>
                </tr>
                <tr>
                    <th scope="row">{{ __('From') }}</th>
                    <td>{{ $message->from_name }} &lt;{{ $message->from_email }}&gt;</td>
                </tr>
                @if($message->sent_at)
                    @php($outcome = $outcomes->get($message->id))
                    @foreach([
                        'Sent' => $message->sent_at, 'Delivered' => $message->delivered_at,
                        'Opened' => $message->opened_at, 'Clicked' => $message->clicked_at,
                        'Confirmed signup' => $outcome?->signup_at, 'Converted' => $outcome?->converted_at,
                        'Bounced' => $message->bounced_at, 'Complained' => $message->complained_at,
                        'Unsubscribed' => $message->unsubscribed_at,
                    ] as $label => $timestamp)
                        @if($timestamp)
                            <tr><th scope="row">{{ __($label) }}</th>
                                <td>{{ \Illuminate\Support\Carbon::parse($timestamp)->format('d M Y, H:i:s T') }}</td>
                            </tr>
                        @endif
                    @endforeach
                @endif
                </tbody>
            </table>

            <hr>
            @if ($message->sent_at && $message->submitted_html === null)
                <p class="text-muted">Historical preview reconstructed from the campaign. This message predates saved delivery copies.</p>
            @endif

            <iframe title="{{ __('Message body') }}" sandbox="allow-same-origin" width="100%" height="100%" scrolling="no" frameborder="0" srcdoc="{{ $content }}" onload="resizeTextArea(this)"></iframe>
        </div>
    </div>

@endsection
