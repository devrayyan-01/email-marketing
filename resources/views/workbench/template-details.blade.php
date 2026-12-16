@extends('sendportal::layouts.app')
@section('title', __('Template details'))
@section('heading', __('Template details'))
@push('css')
<link rel="stylesheet" href="{{ asset('workbench/template-preview.css') }}">
@endpush
@section('content')
<section class="template-review">
    <div class="template-review-tools">
        @if($campaigns->isNotEmpty())
            <form data-preview-options method="get" action="{{ route('sendportal.templates.show', $template->id) }}">
                <select class="form-control" name="campaign" aria-label="Preview content" onchange="this.form.requestSubmit()">
                    <option value="">Template only</option>
                    @foreach($campaigns as $item)
                        <option value="{{ $item->id }}" @selected($item->id == $campaign?->id)>{{ $item->name }}</option>
                    @endforeach
                </select>
            </form>
        @else
            <strong>{{ $template->name }}</strong>
        @endif
        @foreach($signupForms as $signup)
            <a class="btn btn-light" target="_blank" rel="noopener" href="{{ route('audience.public.show', $signup->public_id) }}">{{ $signupForms->count() === 1 ? 'Open signup form' : $signup->name }}</a>
        @endforeach
    </div>
    @if(filled($template->content))
        @include('workbench.template-preview')
    @else
        <p>{{ __('No template content.') }}</p>
    @endif
</section>
@endsection
