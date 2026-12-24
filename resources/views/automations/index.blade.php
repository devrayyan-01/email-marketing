@extends('sendportal::layouts.app')
@section('title', 'Automation journeys')
@section('heading', 'Automation journeys')
@section('content')
<div class="wb-list-page">
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <section class="wb-list-section">
        <header class="wb-section-heading">
            <h2>Journeys</h2>
            <div class="wb-action-group">
                <a class="btn btn-light" href="{{ route('automations.create',['blank'=>1]) }}"><i class="far fa-file" aria-hidden="true"></i> Start from scratch</a>
                <a class="btn btn-primary" href="{{ route('automations.create') }}"><i class="fas fa-plus" aria-hidden="true"></i> New automation</a>
            </div>
        </header>
        <div class="wb-records" tabindex="0" aria-label="Automation journeys">
            <table class="table">
                <thead><tr><th>Journey</th><th>Starting list</th><th>Trigger</th><th>Status</th><th class="text-right">Enrolled</th><th class="td-fit">Actions</th></tr></thead>
                <tbody>
                @forelse($flows as $flow)
                    <tr>
                        <th scope="row">{{ $flow->name }}
                            @if($flow->has_revision)<small class="d-block text-muted">Unpublished changes</small>@endif
                        </th>
                        <td>{{ $flow->list_name ?? 'List unavailable' }}</td>
                        <td>{{ \App\Automation\Engagement::STARTS[$flow->start_event] ?? 'Unknown' }}
                            @if($flow->start_tag)<small class="d-block text-muted">{{ $flow->start_tag }}</small>@endif
                        </td>
                        <td><span class="badge {{ $flow->active ? 'badge-success' : ($flow->published_at ? 'badge-warning' : '') }}">{{ $flow->active ? 'Active' : ($flow->published_at ? 'Paused' : 'Draft') }}</span>
                            @if($flow->published_at)<small>v{{ $flow->version }}</small>@endif
                        </td>
                        <td class="text-right">{{ number_format($flow->enrolled) }}</td>
                        <td class="td-fit"><div class="wb-inline-actions">
                            <a class="btn btn-sm btn-light" href="{{ route('automations.edit',$flow->id) }}">{{ $flow->published_at ? 'Revise' : 'Edit' }}</a>
                            <a class="btn btn-sm btn-light" href="{{ route('automations.runs',$flow->id) }}">Runs</a>
                            <form method="post" action="{{ route('automations.status',$flow->id) }}">
                                @csrf
                                <input type="hidden" name="workspace_id" value="{{ $workspace }}">
                                <input type="hidden" name="active" value="{{ $flow->active ? 0 : 1 }}">
                                <button class="btn btn-sm btn-light" type="submit">{{ $flow->active ? 'Pause' : 'Activate' }}</button>
                            </form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="6">No journeys yet. <a href="{{ route('automations.create') }}">Build your first automation</a></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $flows->links() }}
    </section>
</div>
@endsection
