@extends('sendportal::layouts.base')

@prepend('css')
    @include('workbench.styles')
@endprepend

@section('htmlBody')
@include('workbench.public-header', ['heading' => 'Join '.$invitation->workspace->name, 'headingId' => 'public-heading'])
<main class="wb-auth"><div class="wb-auth__panel"><div class="container"><div class="row justify-content-center"><div class="col-md-8">
    @include('auth.partials.logo')
    <div class="card">

        <div class="card-body">
            <p>Create your account with the email address that received this invitation.</p>
            @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
            <form method="post" action="{{ route('invitation.signup.store', $invitation->token) }}">@csrf
                <div class="form-group"><label for="name">Your name</label><input id="name" class="form-control" name="name" value="{{ old('name') }}" autocomplete="name" required autofocus></div>
                <div class="form-group"><label for="email">Invited email</label><input id="email" class="form-control" type="email" name="email" value="{{ old('email', $invitation->email) }}" autocomplete="email" required></div>
                <div class="form-group"><label for="password">Password</label><input id="password" class="form-control" type="password" name="password" minlength="12" autocomplete="new-password" required></div>
                <div class="form-group"><label for="password_confirmation">Confirm password</label><input id="password_confirmation" class="form-control" type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required></div>
                <button class="btn btn-primary" type="submit">Join workspace</button>
            </form>
        </div>
    </div>
</div></div></div></div></main>
@include('workbench.appearance')
@endsection
