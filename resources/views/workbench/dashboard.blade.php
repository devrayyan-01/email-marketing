@extends('sendportal::layouts.app')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('content')
    @include('workbench.dashboard-content')
@endsection
@push('css')
    <link rel="stylesheet" href="{{ asset('workbench/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('workbench/dashboard-header.css') }}">
@endpush
