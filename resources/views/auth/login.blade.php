@extends('sendportal::layouts.base')

@prepend('css')
    @include('workbench.styles')
@endprepend

@section('htmlBody')
@include('workbench.public-header', ['heading' => __('Sign in'), 'headingId' => 'login-title'])
<main class="wb-login wb-auth">
    <section class="card wb-auth__panel" aria-labelledby="login-title">
        <div class="wb-brand"><span class="wb-brandmark" aria-hidden="true"><i class="fas fa-paper-plane"></i></span>SendPortal</div>

        <form method="post" action="{{ route('login') }}">
            @csrf
            <div class="form-group">
                <label for="email">{{ __('Email address') }}</label>
                <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email') <span id="email-error" class="invalid-feedback" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="form-group">
                <label for="password">{{ __('Password') }}</label>
                <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                @error('password') <span id="password-error" class="invalid-feedback" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" name="remember" id="remember" type="checkbox" @checked(old('remember'))>
                <label class="form-check-label" for="remember">{{ __('Remember me') }}</label>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('Sign in') }}</button>
        </form>
        <div class="wb-auth__links">
            @if(config('sendportal-host.auth.password_reset'))
                <a class="btn btn-light" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
            @endif
            @if(config('sendportal-host.auth.register'))
                <a class="btn btn-light" href="{{ route('register') }}">{{ __('Create an account') }}</a>
            @endif
        </div>
    </section>
</main>
@include('workbench.appearance')
@endsection
