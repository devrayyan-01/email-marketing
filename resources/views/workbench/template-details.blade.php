@extends('sendportal::layouts.app')
@section('title', __('Template details'))
@section('heading', __('Template details'))

@section('content')
    @if(filled($template->content))
        @include('workbench.template-preview')
    @else
        <p>{{ __('No template content.') }}</p>
    @endif
@endsection
