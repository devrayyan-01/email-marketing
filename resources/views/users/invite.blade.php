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
