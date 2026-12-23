@extends('sendportal::layouts.app')
@section('title', 'Automation managers')
@section('heading', 'Automation managers')
@section('content')
<div class="wb-list-page">
    <section class="wb-list-section">
        <header class="wb-section-heading">
            <div><h2>Manager access</h2><p>Managers can publish journeys, approve emails and send inbox replies.</p></div>
            <a class="btn btn-light" href="{{ route('users.index') }}"><i class="fas fa-users" aria-hidden="true"></i> People &amp; access</a>
        </header>
        <div class="wb-records" tabindex="0" aria-label="Automation managers">
            <table class="table">
                <thead><tr><th>Team member</th><th>Workspace role</th><th>Access</th><th class="td-fit">Actions</th></tr></thead>
                <tbody>
                @forelse($team as $member)
                    <tr>
                        <th scope="row">@include('users.person')</th>
                        <td>{{ $member->workspace_admin ? 'Admin' : 'Member' }}</td>
                        <td><span class="badge {{ $member->automation_manager ? 'badge-success' : '' }}">{{ $member->automation_manager ? 'Manager' : 'Standard' }}</span></td>
                        <td class="td-fit">
                            <form method="post" action="{{ route('automations.managers') }}">
                                @csrf
                                <input type="hidden" name="workspace_id" value="{{ $workspace }}">
                                <input type="hidden" name="manager" value="{{ $member->id }}">
                                <input type="hidden" name="grant" value="{{ $member->automation_manager ? 0 : 1 }}">
                                <button class="btn btn-sm btn-light" type="submit">{{ $member->automation_manager ? 'Revoke access' : 'Grant access' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">No eligible teammates yet. Add an Admin or Member in <a href="{{ route('users.index') }}">People &amp; access</a>.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $team->links() }}
    </section>
</div>
@endsection
