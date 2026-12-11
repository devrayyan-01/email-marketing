@extends('sendportal::layouts.app')
@section('title', __('Template details'))
@section('heading', __('Template details'))

@section('content')
    @if(filled($template->content))
        <iframe class="wb-template-preview" title="{{ __('Template preview') }}" sandbox referrerpolicy="no-referrer"
                srcdoc="&lt;meta http-equiv=&quot;Content-Security-Policy&quot; content=&quot;default-src 'none'; style-src 'unsafe-inline'; img-src https: data:;&quot;&gt;{{ $template->content }}"></iframe>
    @else
        <p>{{ __('No template content.') }}</p>
    @endif
@endsection
