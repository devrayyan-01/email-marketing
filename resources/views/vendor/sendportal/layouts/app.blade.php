@extends('sendportal::layouts.base')

@prepend('css')
    @include('workbench.styles')
@endprepend

@section('htmlBody')
@php
    $user = auth()->user();
    $workspace = $user?->currentWorkspace;
    $role = $workspace?->pivot?->role;
    $isOwner = $workspace && $user->ownsWorkspace($workspace);
    $links = [
        ['Dashboard', 'sendportal.dashboard', 'sendportal.dashboard', 'th-large'],
        ['Live activity', 'activity.show', 'activity.*', 'signal'],
        ['Campaigns', 'sendportal.campaigns.index', 'sendportal.campaigns.*', 'paper-plane'],
        ['Campaign editor', 'editor.index', 'editor.*', 'pen-nib'],
        ['Templates', 'sendportal.templates.index', 'sendportal.templates.*', 'clone'],
        ['Subscribers', 'sendportal.subscribers.index', 'sendportal.subscribers.*', 'user-friends'],
        ['Messages', 'sendportal.messages.index', 'sendportal.messages.*', 'envelope'],
    ];
    if ($isOwner) {
        $links[] = ['Outreach', 'outreach.index', 'outreach.*', 'share-alt'];
        $links[] = ['Audience tools', 'audience.index', 'audience.*', 'address-book'];
    }
    $settings = [];
    if ($role !== 'reviewer') {
        $settings[] = ['Email services', 'sendportal.email_services.index', 'sendportal.email_services.*', 'server'];
    }
    if ($isOwner) {
        $settings[] = ['Manage users', 'users.index', 'users.*', 'user-cog'];
    }
    $title = $workspace?->name ?? __('Workspace');
@endphp
<div class="mail-workbench" data-workbench>
    <a class="wb-skip" href="#workspace-main">Skip to content</a>
    <button class="wb-backdrop" type="button" aria-label="Close navigation" tabindex="-1" hidden></button>
    <aside id="workspace-navigation" class="mail-sidebar" aria-label="Workspace navigation">
        <button type="button" class="wb-drawer-close" aria-label="Close navigation"><i class="fas fa-times" aria-hidden="true"></i></button>
        <a class="wb-brand" href="{{ route('sendportal.dashboard') }}" aria-label="SendPortal dashboard">
            <span class="wb-brandmark" aria-hidden="true"><i class="fas fa-paper-plane"></i></span>
            <span class="wb-nav-label">SendPortal</span>
        </a>
        <div class="wb-rail-tools">
            <button type="button" class="wb-rail-toggle" id="wb-nav-toggle" aria-controls="workspace-navigation" aria-expanded="true" aria-label="Collapse sidebar" title="Collapse sidebar">
                <svg viewBox="0 0 20 20" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="2.5" y="3" width="15" height="14" rx="3"/><path d="M7.5 3v14"/></svg>
                <span class="wb-nav-label" data-toggle-label>Collapse sidebar</span>
            </button>
        </div>
        <nav class="mail-sidebar-nav" aria-label="Main navigation">
            @foreach ([$links, $settings] as $group)
                @if (count($group))
                    <div class="wb-nav-group">
                        @foreach ($group as [$label, $name, $pattern, $icon])
                            @php
                                $active = request()->routeIs('activity.reports')
                                    ? $name === 'sendportal.dashboard'
                                    : request()->routeIs($pattern);
                            @endphp
                            <a class="wb-nav-link" href="{{ route($name) }}" title="{{ $label }}" aria-label="{{ $label }}" @if($active) aria-current="page" @endif>
                                @include('workbench.nav-icon', ['icon' => $icon])
                                <span class="wb-nav-label">{{ $label }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>
        @if($user)
        <details class="wb-account wb-menu">
            <summary title="Account menu" aria-label="Account menu"><span class="wb-avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <span class="wb-nav-label wb-account-name"><strong>{{ $user->name }}</strong><small>{{ $isOwner ? 'Workspace owner' : ucfirst($role ?: 'Member') }}</small></span><i class="fas fa-chevron-up wb-nav-label" aria-hidden="true"></i>
            </summary>
            <div class="wb-popover"><a href="{{ route('profile.show') }}">My profile</a><a href="{{ route('workspaces.index') }}">Workspaces</a>
                @if($role !== 'reviewer')<a href="{{ route('api-tokens.index') }}">API tokens</a>@endif
                <form action="{{ route('logout') }}" method="post">@csrf<button type="submit">Log out</button></form>
            </div>
        </details>
        @endif
    </aside>
    <div class="wb-page">
        <header class="wb-header">
            <button type="button" class="wb-mobile-toggle" aria-controls="workspace-navigation" aria-expanded="false" aria-label="Open navigation"><i class="fas fa-bars" aria-hidden="true"></i></button>
            <h1>@hasSection('heading')@yield('heading')@else{{ request()->routeIs('outreach.*') ? 'Outreach' : $title }}@endif</h1>
            @if($workspace)
            <details class="wb-switcher wb-menu">
                <summary title="Switch workspace" aria-label="Switch workspace"><i class="fas fa-layer-group" aria-hidden="true"></i><span>{{ $workspace->name }}</span><i class="fas fa-chevron-down" aria-hidden="true"></i></summary>
                <div class="wb-popover">@foreach($user->workspaces as $option)
                    <a href="{{ route('workspaces.switch', $option->id) }}" @if($option->is($workspace)) aria-current="true" @endif>{{ $option->name }} @if($option->is($workspace))<i class="fas fa-check" aria-hidden="true"></i>@endif</a>
                @endforeach<a href="{{ route('workspaces.index') }}">Manage workspaces</a></div>
            </details>
            @endif
        </header>
        <main class="main-content" id="workspace-main" tabindex="-1">
            @include('sendportal::layouts.partials.errors')
            @include('sendportal::layouts.partials.success')
            @include('sendportal::layouts.partials.warning')
            @include('sendportal::layouts.partials.error')
            @yield('content')
        </main>
    </div>
    @include('workbench.appearance')
</div>
<script defer src="{{ asset('workbench/shell.js') }}"></script>
<script defer src="{{ asset('workbench/records.js') }}"></script>
<script defer src="{{ asset('workbench/scroll.js') }}"></script>
@endsection
