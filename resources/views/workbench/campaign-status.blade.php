@extends('sendportal::layouts.app')
@section('title', __('Campaign status'))
@section('heading', __('Campaign status'))

@section('content')
    <section class="card" aria-labelledby="campaign-status-name">
        <div class="card-body">
            <h2 id="campaign-status-name">{{ $campaign->name }}</h2>
            @include('sendportal::campaigns.partials.status')
            <p class="mt-3 mb-0">
                {{ __(':submitted of :total messages submitted to transport.', [
                    'submitted' => number_format($progress->submitted),
                    'total' => number_format($progress->total),
                ]) }}
            </p>
        </div>
    </section>
@endsection
