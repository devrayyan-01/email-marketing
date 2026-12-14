@extends('sendportal::layouts.app')
@section('title', 'New campaign')
@section('heading', 'New campaign')
@section('content')
    @if($emailServices->isEmpty())
        <p>Add an email service to create a campaign.</p>
        <a class="btn btn-primary" href="{{ route('sendportal.email_services.create') }}">Add email service</a>
    @else
        <p>Recipient list @include('workbench.tag', ['tag' => $target])</p>
        <form action="{{ route('sendportal.campaigns.store') }}" method="POST" class="form-horizontal">
            @csrf
            <input type="hidden" name="target_list" value="{{ $target->id }}">
            @include('sendportal::campaigns.partials.form')
        </form>
    @endif
@endsection
