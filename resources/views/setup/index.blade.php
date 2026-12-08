@extends('sendportal::layouts.base')

@section('title', 'Application Setup')

@prepend('css')
    @include('workbench.styles')
@endprepend

@push('css')
    @livewireStyles
@endpush

@section('htmlBody')

    @include('workbench.public-header', ['heading' => __('Application setup'), 'headingId' => 'public-heading'])
<main class="wb-auth"><div class="wb-auth__panel wb-auth__panel--wide"><div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                @include('auth.partials.logo')

                <livewire:setup />
            </div>
        </div>
    </div></div></main>
    @include('workbench.appearance')

@endsection

@push('js')
    @livewireScripts
@endpush
