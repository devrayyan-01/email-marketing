@extends('sendportal::layouts.app')
@section('title', $label)
@section('heading', $label)
@section('content')
    @if($noun === 'reply')
        @include('replies.detail-table')
    @else
        <p class="text-muted">{{ __('No matching :records.', ['records' => Str::plural($noun)]) }}</p>
    @endif
@endsection
