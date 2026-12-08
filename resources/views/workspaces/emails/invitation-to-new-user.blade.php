<p>{{__('Hi!')}}</p>

<p>
    {{__(':userName has invited you to join their workspace on SendPortal!', ['userName' => $invitation->workspace->owner->name])}}
    {{__('If you do not already have an account, you may click the following link to get started:')}}
</p>

<p>
    @if(config('sendportal-host.auth.register'))
        <a href="{{ url('register?invitation='.$invitation->token) }}">{{ url('register?invitation='.$invitation->token) }}</a>
    @else
        <a href="{{ route('invitation.signup.show', $invitation->token) }}">Accept invitation</a>
    @endif
</p>

<p>{{__('See you soon!')}}</p>
