@extends('sendportal::layouts.app')
@section('title', 'Permission control')
@section('heading', 'Permission control')
@section('content')
<div class="wb-list-page">
    @php
        $isOwner = auth()->user()->ownsCurrentWorkspace();
    @endphp
    @if(\App\Support\TableViews::active() === 'invitations')
        @include('users.invitations')
    @else
        <section class="wb-list-section">
            <header class="wb-section-heading">
                <h2>People &amp; access</h2>
                <div class="wb-action-group">
                    @if($isOwner)
                        <a class="btn btn-light wb-form-launch" href="#campaign-policy" data-form-title="Approval settings" aria-haspopup="dialog">Approval settings</a>
                        <a class="btn btn-primary wb-form-launch" href="#workspace-invite" data-form-title="Invite member" aria-haspopup="dialog"><i class="fas fa-plus" aria-hidden="true"></i> Invite member</a>
                    @endif
                </div>
            </header>
            <div class="wb-records" tabindex="0" aria-label="People &amp; access">
                <table class="table">
                    <thead><tr><th>Team member</th><th>Workspace role</th><th>Automation access</th><th class="td-fit">Actions</th></tr></thead>
                    <tbody>
                    @foreach($users as $member)
                        @php
                            $owner = $member->id == $workspace->owner_id;
                            $access = $owner ? 'Super Admin' : ($member->workspace_admin ? 'Admin' : ucfirst($member->role));
                            $editable = !$owner && $member->id !== auth()->id() && ($isOwner || (!$member->workspace_admin && !$member->automation_manager));
                        @endphp
                        <tr>
                            <th scope="row">@include('users.person')</th>
                            <td><span class="badge {{ $owner || $member->workspace_admin ? 'badge-success' : '' }}">{{ $access }}</span></td>
                            <td>{{ $owner ? 'Full access' : ($member->automation_manager ? 'Manager' : ($member->role === 'reviewer' ? 'Read only' : 'Standard')) }}</td>
                            <td class="td-fit">
                                @if($editable)
                                    <div class="wb-inline-actions">
                                        <form class="access-change" action="{{ route('users.role',$member->id) }}" method="post">
                                            @csrf
                                            <input type="hidden" name="workspace_id" value="{{ $workspace->id }}">
                                            <select class="form-control wb-status-select" name="role" aria-label="Role for {{ $member->email }}">
                                                @foreach($isOwner ? ['Admin','Member','Reviewer'] : ['Member','Reviewer'] as $choice)
                                                    <option value="{{ strtolower($choice) }}" @selected($access === $choice)>{{ $choice }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-light">Save role</button>
                                        </form>
                                        @if($isOwner)
                                            <form action="{{ route('users.destroy',$member->id) }}" method="post">
                                                @csrf
                                                @method('delete')
                                                <button type="submit" class="btn btn-sm btn-light">Remove</button>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted"><i class="fas fa-lock" aria-hidden="true"></i> {{ $owner ? 'Workspace owner' : 'Protected' }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $users->links() }}
        </section>
        @if($isOwner)
            @include('users.invite')
            @include('users.review-settings')
        @endif
    @endif
</div>
@endsection
