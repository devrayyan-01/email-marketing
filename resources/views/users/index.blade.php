@extends('sendportal::layouts.app')

@section('heading')
    {{ __('Workspace Members') }}
@endsection

@section('content')

    <div class="wb-list-page">
            @if(\App\Support\TableViews::active() !== 'invitations')
            <section class="wb-list-section" id="workspace-members">
                <header class="wb-section-heading"><h2>Current members</h2>
                    @if(auth()->user()->ownsCurrentWorkspace())<a class="btn btn-primary wb-form-launch" href="#workspace-invite" data-form-title="Invite member" aria-haspopup="dialog">Invite member</a>@endif
                </header>

                <div class="card-table table-responsive wb-records" tabindex="0" aria-label="Current users">
                    <table class="table">
                        <thead>
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Email') }}</th>
                            <th>{{ __('Role') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                        </thead>

                        <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ ucwords($user->pivot->role) }}</td>
                                <td>
                                    @if ($user->id === auth()->user()->id)
                                        <button
                                            class="btn btn-sm btn-light"
                                            disabled
                                            title="{{ __('You cannot remove yourself from the workspace.') }}"
                                        >
                                            Remove
                                        </button>
                                    @else
                                        <form action="{{ route('users.destroy', $user->id) }}"
                                              method="post">
                                            @csrf
                                            @method('delete')
                                            <input type="submit" class="btn btn-sm btn-light"
                                                   value="{{ __('Remove') }}">
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4">@include('workbench.empty', ['message' => 'No users yet.'])</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            @elseif(auth()->user()->ownsCurrentWorkspace())
                <section class="wb-list-section" id="workspace-invitations">
                    <header class="wb-section-heading"><h2>Pending invitations</h2></header>

                    <div class="card-table table-responsive wb-records" tabindex="0" aria-label="Invited users">
                        <table class="table">
                            <thead>
                            <tr>
                                <th>{{ __('Email') }}</th>
                                <th>{{ __('Expires') }}</th>
                                <th>&nbsp;</th>
                            </tr>
                            </thead>

                            <tbody>
                            @forelse ($invitations as $invitation)
                                <tr>
                                    <td>{{ $invitation->email }}</td>
                                    <td>{{ $invitation->expires_at->format('Y-m-d') }}</td>
                                    <td class="td-fit">
                                        <form
                                            action="{{ route('users.invitations.destroy', $invitation) }}"
                                            method="post">
                                            @csrf
                                            @method('delete')
                                            <button type="submit"
                                                    class="btn btn-sm btn-light">{{ __('Retract') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3">@include('workbench.empty', ['message' => 'No invitations yet.'])</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            @if ( auth()->user()->ownsCurrentWorkspace())

                <div data-form-section class="card mt-3" id="workspace-invite">
                    <div class="card-header">
                        {{ __('Invite User') }}
                    </div>
                    <div class="card-body">

                            <form action="{{ route('users.invitations.store') }}" method="post">

                                @csrf
                                <div class="form-group row">
                                    <label for="create-invitation-email" class="col-sm-2">{{ __('Email Address') }}</label>

                                    <div class="col-sm-6">
                                        <input type="text" id="create-invitation-email" class="form-control" name="email">
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <div class="offset-sm-2 col-sm-10">
                                        <input type="submit" class="btn btn-md btn-primary" value="{{ __('Send Invite') }}">
                                    </div>
                                </div>
                            </form>

                    </div>
                </div>
            @endif

    </div>

@endsection
