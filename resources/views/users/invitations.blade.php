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
