@extends('sendportal::layouts.base')

@prepend('css')
    {{-- The base layout loads these sequential scripts after the last row. --}}
    @foreach(['jquery-3.6.0.min.js', 'popper.min.js', 'bootstrap.min.js'] as $dependency)
        <link rel="preload" as="script" href="{{ asset('vendor/sendportal/js/'.$dependency) }}">
    @endforeach
    @include('workbench.styles')
    @if(request()->routeIs('sendportal.campaigns.index', 'sendportal.subscribers.index'))
        <script>
            // Avoid laying out a partial table on every HTML parser yield. Reveal
            // it before deferred scripts measure the rows, even if those scripts fail.
            if (document.readyState === 'loading') {
                document.addEventListener('readystatechange', () => {
                    document.documentElement.classList.remove('wb-reading-list');
                }, {once: true});
                document.documentElement.classList.add('wb-reading-list');
            }
        </script>
    @endif
    <script>
        // Apply the global selectors before the browser sees the first table row.
        if (window.PointerEvent && matchMedia('(hover: hover) and (pointer: fine)').matches &&
            !matchMedia('(forced-colors: active)').matches) {
            document.documentElement.classList.add('mail-custom-scrollbars');
        }
    </script>
    <script defer src="{{ asset('workbench/scroll.js').'?v='.filemtime(public_path('workbench/scroll.js')) }}" onerror="document.documentElement.classList.remove('mail-custom-scrollbars')"></script>
@endprepend

@section('htmlBody')
@php
    $user = auth()->user();
    $workspace = $user?->currentWorkspace;
    $role = $workspace?->pivot?->role;
    $isOwner = $workspace && $user->ownsWorkspace($workspace);
    $links = [
        ['Dashboard', 'sendportal.dashboard', 'sendportal.dashboard', 'th-large'],
        ['Analytics', 'activity.show', 'activity.*', 'signal'],
        ['Reports', 'reports.index', 'reports.*', 'report'],
        ['Campaigns', 'sendportal.campaigns.index', 'sendportal.campaigns.*', 'paper-plane'],
        ['Templates', 'sendportal.templates.index', 'sendportal.templates.*', 'clone'],
        ['Leads', 'sendportal.subscribers.index', 'sendportal.subscribers.*', 'user-friends'],
        ['Messages', 'sendportal.messages.index', 'sendportal.messages.*', 'envelope'],
        ['Replies', 'replies.index', 'replies.*', 'reply'],
        ['Notifications', 'notifications.index', 'notifications.*', 'bell'],
    ];
    if ($role !== 'reviewer') $links[] = ['Inbox','conversations.index','conversations.*','inbox'];
    if ($isOwner || ($role === 'member' && \App\Http\Controllers\AutomationController::allowed($user))) {
        $links[] = ['Automations','automations.index','automations.*','project-diagram'];
    }
    if ($isOwner) {
        $links[] = ['Outreach', 'outreach.index', 'outreach.*', 'share-alt'];
        $links[] = ['Audience tools', 'audience.index', 'audience.*', 'address-book'];
    }
    $settings = [];
    if ($role !== 'reviewer') {
        $settings[] = ['Email services', 'sendportal.email_services.index', 'sendportal.email_services.*', 'server'];
    }
    if ($isOwner || ($role === 'member' && $workspace?->pivot?->workspace_admin)) {
        $settings[] = ['Permission control', 'users.index', 'users.*', 'user-cog'];
    }
    $title = $workspace?->name ?? __('Workspace');
    $isDashboard = request()->routeIs('sendportal.dashboard');
    $isReportPage = \App\Support\ReportNavigation::active();
    $parentRoute = 'sendportal.dashboard';
    foreach (array_merge($links, $settings) as [, $index, $pattern]) {
        if (!request()->routeIs($index) && request()->routeIs($pattern)) $parentRoute = $index;
    }
    if (request()->routeIs('editor.*')) $parentRoute = 'sendportal.campaigns.index';
    if (request()->routeIs('sendportal.tags.*')) $parentRoute = 'sendportal.subscribers.index';
    if (request()->routeIs('profile.edit', 'profile.password.*')) $parentRoute = 'profile.show';
    if (request()->routeIs('workspaces.edit')) $parentRoute = 'workspaces.index';
    if ($isReportPage && !request()->routeIs('reports.index')) $parentRoute = 'reports.index';
@endphp
<script>document.body.classList.add('mail-workbench');</script>
<div class="mail-workbench" data-workbench data-workspace-directory="{{ route('workspaces.index') }}">
    <a class="wb-skip" href="#workspace-main">Skip to content</a>
    <button class="wb-backdrop" type="button" aria-label="Close navigation" tabindex="-1" hidden></button>
    <aside id="workspace-navigation" class="mail-sidebar" aria-label="Workspace navigation">
        <button type="button" class="wb-drawer-close" aria-label="Close navigation"><i class="fas fa-times" aria-hidden="true"></i></button>
        <a class="wb-brand" href="{{ route('sendportal.dashboard') }}" aria-label="SendPortal dashboard">
            <span class="wb-brandmark" aria-hidden="true"><i class="fas fa-paper-plane"></i></span>
            <span class="wb-nav-label">SendPortal</span>
        </a>
        <div class="wb-rail-tools">
            <button type="button" class="wb-rail-toggle" id="wb-nav-toggle" aria-controls="workspace-navigation" aria-expanded="true" aria-label="Collapse sidebar">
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
                                $active = $isReportPage
                                    ? $name === 'reports.index'
                                    : request()->routeIs($pattern)
                                        || ($name === 'sendportal.email_services.index' && request()->routeIs('mailboxes.*'))
                                        || ($name === 'sendportal.campaigns.index' && request()->routeIs('editor.*'))
                                        || ($name === 'sendportal.subscribers.index' && request()->routeIs('sendportal.tags.*'));
                            @endphp
                            <a class="wb-nav-link" href="{{ route($name) }}" aria-label="{{ $label }}" @if($active) aria-current="page" @endif>
                                @include('workbench.nav-icon', ['icon' => $icon])
                                <span class="wb-nav-label">{{ $name === 'users.index' ? 'Permissions' : $label }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>
        @if($user)
        <details class="wb-account wb-menu">
            <summary aria-label="Account menu"><span class="wb-avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <span class="wb-nav-label wb-account-name"><strong>{{ $user->name }}</strong><small>{{ $isOwner ? 'Workspace owner' : ucfirst($role ?: 'Member') }}</small></span><i class="fas fa-chevron-up wb-nav-label" aria-hidden="true"></i>
            </summary>
            <div class="wb-popover"><a href="{{ route('profile.show') }}">My profile</a><a href="{{ route('workspaces.index') }}">Workspaces</a>
                @if($role !== 'reviewer')<a href="{{ route('api-tokens.index') }}">API tokens</a>@endif
                <form action="{{ route('logout') }}" method="post">@csrf<button type="submit">Log out</button></form>
            </div>
        </details>
        @endif
        @include('workbench.secondary-navigation', ['role' => $role, 'isOwner' => $isOwner, 'workspace' => $workspace])
    </aside>
    <div class="wb-page">
        <header class="wb-header" @if(request()->routeIs('reports.index')) data-dashboard-header @endif>
            <button type="button" class="wb-mobile-toggle" aria-controls="workspace-navigation" aria-expanded="false" aria-label="Open navigation"><i class="fas fa-bars" aria-hidden="true"></i></button>
            <button type="button" class="wb-section-open" aria-label="Show section navigation" aria-controls="workspace-secondary-navigation" title="Show section navigation" hidden><i class="fas fa-angle-double-right" aria-hidden="true"></i></button>
            <button type="button" class="wb-header-back" aria-label="Go back" title="Go back" data-parent-url="{{ route($parentRoute) }}"><i class="fas fa-arrow-left" aria-hidden="true"></i></button>
            @if($isDashboard)
                <h1>Dashboard</h1>
            @elseif(request()->routeIs('reports.index'))
                <div class="dashboard-heading"><h1>Reports</h1></div>
                <form action="{{ route('dashboard.records', 'sent') }}" method="get" class="dashboard-header-search" role="search" aria-label="Find email performance">
                    <input type="hidden" name="months" value="{{ 3 }}"><input type="hidden" name="performance" value="1">
                    <input name="q" type="search" value="" maxlength="255" aria-label="Search email performance" placeholder="Search emails" list="wb-recipient-suggestions" data-recipient-search="{{ route('performance.recipients', $workspace->id) }}">
                    <datalist id="wb-recipient-suggestions"></datalist>
                    <button type="submit" aria-label="Search"><i class="fas fa-search" aria-hidden="true"></i></button>
                </form>
            @elseif(request()->routeIs('sendportal.campaigns.reports.*'))
                <h1>{{ __('Campaign report') }}</h1>
            @else
                <h1>@hasSection('heading')@yield('heading')@else{{ request()->routeIs('outreach.*') ? 'Outreach' : $title }}@endif</h1>
            @endif
            @if($workspace)
            <details class="wb-menu wb-bell" data-recent="{{ route('notifications.recent', $workspace->id) }}">
                <summary title="Notifications" aria-label="Notifications">
                    @include('workbench.nav-icon', ['icon' => 'bell'])
                    <span class="wb-bell-count" hidden></span>
                </summary>
                <div class="wb-popover">
                    <a href="{{ route('notifications.index') }}">All notifications</a>
                </div>
            </details>
            <details class="wb-switcher wb-menu">
                <summary title="Switch workspace" aria-label="Switch workspace">@if($isDashboard)<span class="dashboard-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>@else<i class="fas fa-layer-group" aria-hidden="true"></i><span>{{ $workspace->name }}</span>@endif<i class="fas fa-chevron-down" aria-hidden="true"></i></summary>
                <div class="wb-popover">@foreach($user->workspaces as $option)
                    <a href="{{ route('workspaces.switch', $option->id) }}" @if($option->is($workspace)) aria-current="true" @endif>{{ $option->name }} @if($option->is($workspace))<i class="fas fa-check" aria-hidden="true"></i>@endif</a>
                @endforeach<a href="{{ route('workspaces.index') }}">Manage workspaces</a></div>
            </details>
            @endif
        </header>
        <main class="main-content" id="workspace-main" data-table-limit="{{ \App\Support\TablePageSize::ROWS }}" tabindex="-1"
            @if($errors->any()) data-form-errors @endif
            @if($workspace)
                data-live-workspace="{{ $workspace->id }}" data-live-user="{{ $user->id }}"
                data-live-revision="{{ request()->attributes->get('workspace_live_revision', -1) }}"
                data-channel="workspaces.{{ $workspace->id }}.users.{{ $user->id }}"
                data-key="{{ config('broadcasting.connections.reverb.key') }}" data-token="{{ csrf_token() }}"
            @endif>
            @include('sendportal::layouts.partials.errors')
            @include('sendportal::layouts.partials.success')
            @include('sendportal::layouts.partials.warning')
            @include('sendportal::layouts.partials.error')
            @hasSection('record-actions')
                <div class="wb-detail-toolbar">
                    @include('workbench.record-filter')
                    <div class="wb-action-group wb-list-actions">@yield('record-actions')</div>
                </div>
            @else
                @include('workbench.record-filter')
            @endif
            @if(request()->routeIs('sendportal.email_services.index') && auth()->user()->ownsCurrentWorkspace())
                @include('workbench.delivery-mode')
            @endif
            @if($isOwner && request()->routeIs('sendportal.campaigns.edit', 'sendportal.campaigns.preview') && isset($campaign) && $campaign->draft)
                <div class="wb-action-group mb-3">@include('workbench.reviewer-button')</div>
            @endif
            @yield('content')
        </main>
        @if($isOwner && request()->routeIs('sendportal.campaigns.index', 'sendportal.campaigns.sent', 'sendportal.campaigns.edit', 'sendportal.campaigns.preview', 'editor.index', 'editor.campaigns.edit'))
            @include('workbench.reviewer-dialog')
        @endif
    </div>
    @include('workbench.appearance')
</div>
@include('workbench.form-dialog')
<script defer src="{{ asset('workbench/filters.js') }}"></script>
<script defer src="{{ asset('workbench/forms.js') }}"></script>
<script defer src="{{ asset('workbench/people.js') . '?v=' . filemtime(public_path('workbench/people.js')) }}"></script>
<script defer src="{{ asset('workbench/shell.js').'?v='.filemtime(public_path('workbench/shell.js')) }}"></script>
<script defer src="{{ asset('workbench/records.js').'?v='.filemtime(public_path('workbench/records.js')) }}"></script>
@if($workspace)<script defer src="{{ asset('js/workspace-activity.js').'?v='.filemtime(public_path('js/workspace-activity.js')) }}"></script>@endif
@endsection
