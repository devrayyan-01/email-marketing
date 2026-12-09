@extends('sendportal::layouts.app')
@section('title', $label)
@section('heading', $label)
@section('content')
    <p class="text-muted">{{ __('No matching :records.', ['records' => Str::plural($noun)]) }}</p>
@endsection
