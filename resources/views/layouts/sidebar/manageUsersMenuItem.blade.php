@auth()
    <li class="nav-item {{ request()->is('live-activity*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('activity.show') }}"><i class="fa-fw fas fa-chart-line mr-2"></i>Live activity</a>
    </li>
    <li class="nav-item {{ request()->is('editor*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('editor.index') }}"><i class="fa-fw fas fa-pen mr-2"></i>Campaign editor</a>
    </li>
    @if (auth()->user()->ownsCurrentWorkspace())
        <li class="nav-item {{ request()->is('outreach*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('outreach.index') }}"><i class="fa-fw fas fa-paper-plane mr-2"></i>Outreach</a>
        </li>
        <li class="nav-item {{ request()->is('audience*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('audience.index') }}"><i class="fa-fw fas fa-address-book mr-2"></i>Audience tools</a>
        </li>
    @endif
    @if (auth()->user()->ownsCurrentWorkspace())
        <li class="nav-item {{ request()->is('users*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('users.index') }}">
                <i class="fa-fw fas fa-users mr-2"></i><span>{{ __('Manage Users') }}</span>
            </a>
        </li>
    @endif
@endauth
