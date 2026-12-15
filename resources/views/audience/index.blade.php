@extends('sendportal::layouts.app')
@section('title', 'Audience')
@section('heading', 'Audience')
@section('content')
<div class="wb-list-page">
@php $tableView = \App\Support\TableViews::active(); @endphp
@if($tableView === 'segments')
<section class="wb-list-section" id="audience-segments">
    <header class="wb-section-heading"><h2>Audience segments</h2>
        <a class="btn btn-primary wb-form-launch" href="#segment-create" data-form-title="Create segment" aria-haspopup="dialog">Create segment</a>
    </header>
    <div class="wb-records" tabindex="0" aria-label="Saved segments">
        <table class="table">
            <thead><tr><th>Segment</th><th>Source list</th><th>Email domain</th><th>Members</th><th>Last refreshed</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($segments as $segment)
                <tr><th scope="row">{{ $segment->name }}</th><td>{{ $tags->get($segment->source_tag_id)?->name ?? 'Removed list' }}</td>
                    <td>{{ $segment->email_domain ?: 'All domains' }}</td><td>{{ number_format($tags->get($segment->target_tag_id)?->subscribers_count ?? 0) }}</td>
                    <td>{{ $segment->refreshed_at ?? 'Never' }}</td>
                    <td><div class="wb-inline-actions">
                        <a class="btn btn-sm btn-light" href="{{ route('sendportal.campaigns.create', ['target_list' => $segment->target_tag_id]) }}">Target segment</a>
                        <form method="post" action="{{ route('audience.segments.refresh', $segment->id) }}">@csrf<button class="btn btn-sm btn-light">Refresh members</button></form>
                    </div></td></tr>
            @empty
                <tr><td colspan="6">No segments yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@elseif($tableView === 'lists')
<section class="wb-list-section" id="audience-lists">
    <header class="wb-section-heading"><h2>Audience lists</h2>
        <a class="btn btn-primary wb-form-launch" href="#list-create" data-form-title="Create list" aria-haspopup="dialog">Create list</a>
    </header>
    <div class="wb-records" tabindex="0" aria-label="Audience lists"><table class="table">
        <thead><tr><th>List</th><th>Members</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($tags->except($segments->pluck('target_tag_id')->all()) as $tag)
            <tr><th scope="row">@include('workbench.tag')</th><td>{{ number_format($tag->subscribers_count) }}</td>
                <td><div class="wb-inline-actions">
                    <a class="btn btn-sm btn-light" href="{{ route('sendportal.campaigns.create', ['target_list' => $tag->id]) }}">Target list</a>
                    <a class="btn btn-sm btn-light wb-form-launch" href="{{ route('audience.index', ['source_list' => $tag->id]) }}#segment-create" data-form-title="Create segment" aria-haspopup="dialog">Create segment</a>
                </div></td></tr>
        @empty
            <tr><td colspan="3">No lists yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>
@endif
</div>
@include('workbench.list-create')
<details id="segment-create" data-form-section class="wb-disclosure" @if($errors->any()) open @endif>
            <summary>Create segment</summary>
            <form method="post" action="{{ route('audience.segments.store') }}" class="form-row">@csrf
                <div class="form-group col-md-4"><label for="segment-name">Segment name</label><input id="segment-name" class="form-control" name="name" required></div>
                <div class="form-group col-md-4"><label for="audience-source_tag_id">Source list tag</label><select id="audience-source_tag_id" class="form-control" name="source_tag_id">@foreach($tags as $tag)<option value="{{ $tag->id }}" @selected((int) old('source_tag_id', request('source_list')) === (int) $tag->id)>{{ $tag->name }}</option>@endforeach</select></div>
                <div class="form-group col-md-2"><label for="audience-email_domain">Email domain (optional)</label><input id="audience-email_domain" class="form-control" name="email_domain" placeholder="example.com"></div>
                <div class="form-group col-md-2"><label>&nbsp;</label><button class="btn btn-primary btn-block" type="submit">Create</button></div>
            </form>
        </details>
@endsection
