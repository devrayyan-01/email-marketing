@extends('sendportal::layouts.app')
@section('title', 'Automations')
@section('heading', 'Automations')
@section('content')
<div class="wb-list-page">
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <section class="wb-list-section">
        <header class="wb-section-heading"><div><h2>Automation journeys</h2><p>Create a path for people on a list, then activate it when ready.</p></div><div class="wb-action-group"><a class="btn btn-light" href="{{ route('automations.templates') }}">Templates</a><a class="btn btn-primary" href="{{ route('automations.create') }}">New automation</a></div></header>
        <div class="wb-records" tabindex="0" aria-label="Automation journeys"><table class="table"><thead><tr><th>Automation</th><th>Starting list</th><th>Status</th><th>Enrolled</th><th>Actions</th></tr></thead><tbody>
            @forelse($flows as $flow)
                <tr><th scope="row">{{ $flow->name }}@if($flow->draft_definition)<small class="d-block">Revision draft saved</small>@endif</th><td>{{ $flow->list_name ?? 'List unavailable' }}</td><td>{{ $flow->active ? 'Active' : ($flow->published_at ? 'Paused' : 'Draft') }}@if($flow->published_at) · v{{ $flow->version }}@endif</td><td>{{ number_format($flow->enrolled) }}</td><td><div class="wb-inline-actions">
                    <a class="btn btn-sm btn-light" href="{{ route('automations.edit',$flow->id) }}">{{ $flow->published_at ? 'Revise' : 'Edit' }}</a>
                    <a class="btn btn-sm btn-light" href="{{ route('automations.runs',$flow->id) }}">Runs</a>
                    <form method="post" action="{{ route('automations.status',$flow->id) }}">@csrf<input type="hidden" name="workspace_id" value="{{ $workspace }}"><input type="hidden" name="active" value="{{ $flow->active ? 0 : 1 }}"><button class="btn btn-sm {{ $flow->active ? 'btn-light' : 'btn-primary' }}" type="submit">{{ $flow->active ? 'Pause' : 'Activate' }}</button></form>
                </div></td></tr>
            @empty<tr><td colspan="5">No automations yet. <a href="{{ route('automations.create') }}">Build your first journey</a>.</td></tr>@endforelse
        </tbody></table></div>
        {{ $flows->links() }}
    </section>
    @if(auth()->user()->ownsCurrentWorkspace())
    <section class="wb-list-section"><header class="wb-section-heading"><div><h2>Automation managers</h2><p>Managers can publish journeys, approve emails and queue inbox replies.</p></div></header>
        <div class="wb-records" tabindex="0" aria-label="Automation managers"><table class="table"><thead><tr><th>Team member</th><th>Access</th><th>Action</th></tr></thead><tbody>
            @forelse($team as $member)<tr><th scope="row">{{ $member->email }}</th><td>{{ $member->automation_manager ? 'Manager' : 'Member' }}</td><td><form method="post" action="{{ route('automations.managers') }}">@csrf<input type="hidden" name="workspace_id" value="{{ $workspace }}"><input type="hidden" name="manager" value="{{ $member->id }}"><input type="hidden" name="grant" value="{{ $member->automation_manager ? 0 : 1 }}"><button class="btn btn-sm btn-light" type="submit">{{ $member->automation_manager ? 'Remove manager access' : 'Grant manager access' }}</button></form></td></tr>
            @empty<tr><td colspan="3">No teammates available.</td></tr>@endforelse
        </tbody></table></div>
    </section>
    @endif
</div>
@endsection
