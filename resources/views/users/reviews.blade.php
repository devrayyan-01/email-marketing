@extends('sendportal::layouts.app')
@section('title', 'Campaign reviews')
@section('heading', 'Campaign reviews')
@section('content')
<div class="wb-list-page access-reviews">
    @include('users.review-settings')
</div>
@endsection
