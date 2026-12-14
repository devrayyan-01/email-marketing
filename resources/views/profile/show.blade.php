@extends('sendportal::layouts.app')
@section('heading', __('Profile'))

@section('content')
    <div class="row no-gutters">
        <div class="col-12">
            <header class="wb-section-heading">
                <h2>{{ __('Profile') }}</h2>
                <div class="wb-action-group wb-list-actions">
                    <a href="{{ route('profile.password.edit') }}" class="btn btn-light">{{ __('Change Password') }}</a>
                    <a href="{{ route('profile.edit') }}" class="btn btn-primary">{{ __('Edit Profile') }}</a>
                </div>
            </header>
            <div class="card">
                <table class="table">
                    <tbody>
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <td>{{ auth()->user()->name }}</td>
                    </tr>

                    <tr>
                        <th>{{ __('Email') }}</th>
                        <td>{{ auth()->user()->email}}</td>
                    </tr>

                    <tr>
                        <th>{{ __('Locale') }}</th>
                        <td>{{ auth()->user()->locale }}</td>
                    </tr>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
@endsection
