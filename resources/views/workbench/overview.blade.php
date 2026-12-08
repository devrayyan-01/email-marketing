@extends('sendportal::layouts.app')

@section('title', __('Dashboard'))
@section('heading', __('Dashboard'))

@section('content')
    @include('workbench.overview-content')
@endsection

@push('css')
    <link rel="stylesheet" href="{{ asset('workbench/overview.css') }}">
@endpush
@push('js')
    <script src="{{ asset('vendor/sendportal/js/Chart.bundle.min.js') }}"></script>
    <script defer src="{{ asset('workbench/overview.js') }}"></script>
    <script defer src="{{ asset('js/workspace-activity.js') }}"></script>
@endpush
