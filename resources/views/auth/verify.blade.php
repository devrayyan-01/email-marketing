@extends('sendportal::layouts.base')

@prepend('css')
    @include('workbench.styles')
@endprepend

@section('htmlBody')
@include('workbench.public-header', ['heading' => __('Verify Your Email Address'), 'headingId' => 'public-heading'])
<main class="wb-auth"><div class="wb-auth__panel"><div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">


                <div class="card-body">
                    @if (session('resent'))
                        <div class="alert alert-success" role="alert">
                            {{ __('A fresh verification link has been sent to your email address.') }}
                        </div>
                    @endif

                    {{ __('Before proceeding, please check your email for a verification link.') }}
                    {{ __('If you did not receive the email') }},
                        <a href="{{ route('verification.resend') }}"
                           onclick="event.preventDefault(); document.getElementById('verification-resend-form').submit();"
                        >{{ __('click here to request another') }}</a>.
                    <form id="verification-resend-form" action="{{ route('verification.resend') }}" method="POST" style="display: none;">
                        {{ csrf_field() }}
                    </form>
                </div>
            </div>
        </div>
    </div>
</div></div></main>
@include('workbench.appearance')
@endsection
