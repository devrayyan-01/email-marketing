@extends('sendportal::layouts.app')
@section('heading', 'Replies')
@section('title', 'Replies')
@section('content')
<section class="wb-table-section" id="replies-live" data-workspace="{{ $workspace }}"
    data-channel="workspaces.{{ $workspace }}.users.{{ auth()->id() }}"
    data-snapshot="{{ route('replies.snapshot', ['workspace' => $workspace, 'page' => $replies->currentPage(), 'per_page' => $replies->perPage()]) }}"
    data-key="{{ config('broadcasting.connections.reverb.key') }}" data-token="{{ csrf_token() }}">
    <header class="wb-table-heading d-flex align-items-baseline justify-content-between">
        <h2 class="h6 mb-0">Received replies</h2>
        <small class="text-muted" role="status" id="replies-status">Connecting&hellip;</small>
    </header>
    @include('replies.list')
</section>
@endsection
