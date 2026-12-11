@extends('sendportal::layouts.app')
@section('title', __('Templates'))
@section('heading', __('Templates'))
@section('content')
    <header class="wb-section-heading"><h2>Email templates</h2>
        <div class="wb-action-group">
            <a class="btn btn-light" href="{{ route('sendportal.templates.signup') }}">Create signup form</a>
            <a class="btn btn-primary" href="{{ route('sendportal.templates.create') }}"><i class="fas fa-plus" aria-hidden="true"></i> New template</a>
        </div>
    </header>
    @include('sendportal::templates.partials.grid')
@endsection
