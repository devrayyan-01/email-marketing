@php
    $reportDays = $days ?? $filters['days'] ?? 30;
    $sections = [
        'dashboard' => ['Dashboard', ['sendportal.dashboard', 'activity.reports', 'dashboard.records'], [['Overview', 'sendportal.dashboard'], ['Campaign history', 'activity.reports'], ['Records', 'dashboard.records']]],
        'analytics' => ['Analytics', ['activity.show','activity.forms','activity.campaigns','activity.trend'], [['Overview', 'activity.show'], ['Delivery and engagement trend', 'activity.trend', ['days' => $reportDays]], ['Form conversion', 'activity.forms', ['days' => $reportDays]], ['Campaign comparison', 'activity.campaigns', ['days' => $reportDays]]]],
        'campaigns' => ['Campaigns', ['sendportal.campaigns.*', 'editor.*'], [['Draft campaigns', 'sendportal.campaigns.index'], ['Sent campaigns', 'sendportal.campaigns.sent']]],
        'templates' => ['Templates', ['sendportal.templates.*'], [['All templates', 'sendportal.templates.index']]],
        'subscribers' => ['Subscribers', ['sendportal.subscribers.*', 'sendportal.tags.*'], [['All subscribers', 'sendportal.subscribers.index'], ['Lists and tags', 'sendportal.tags.index']]],
        'messages' => ['Messages', ['sendportal.messages.*'], [['All messages', 'sendportal.messages.index'], ['Draft messages', 'sendportal.messages.draft']]],
        'replies' => ['Replies', ['replies.*'], [['All replies', 'replies.index']]],
        'outreach' => ['Outreach', ['outreach.*'], [['Outreach', 'outreach.index']]],
        'audience' => ['Audience tools', ['audience.*'], [['Audience tools', 'audience.index']]],
        'services' => ['Email services', ['sendportal.email_services.*'], [['All services', 'sendportal.email_services.index']]],
        'users' => ['Manage users', ['users.*'], [['Manage users', 'users.index']]],
        'account' => ['Account and workspaces', ['profile.*', 'workspaces.*', 'api-tokens.*'], [['Profile', 'profile.show'], ['Workspaces', 'workspaces.index']]],
    ];
    $section = null;
    foreach ($sections as $sectionKey => $definition) {
        if (request()->routeIs(...$definition[1])) { $section = $sectionKey; break; }
    }
    $section ??= 'account';
    [$secondaryTitle, , $browseLinks] = $sections[$section];
    $contextLinks = [];
    $routeId = static function (...$names): ?int {
        foreach ($names as $name) {
            $value = request()->route($name);
            if (is_object($value) && method_exists($value, 'getRouteKey')) $value = $value->getRouteKey();
            if (is_scalar($value) && ctype_digit((string) $value) && (int) $value > 0) return (int) $value;
        }
        return null;
    };
    if ($section === 'account' && $role !== 'reviewer') $browseLinks[] = ['API tokens', 'api-tokens.index'];
    $pages = \App\Http\Controllers\RecordSelectionController::PAGES[$section] ?? [];
    $id = $routeId('id', 'campaign', 'template', 'subscriber', 'message', 'reply');
    $chooseRoute = ($section === 'replies' ? 'replies' : 'sendportal.'.$section).'.choose';
    foreach ($pages as $page => [$label, $target]) {
        $useRecord = $id && !($section === 'campaigns' && $page !== 'status' && isset($campaign) && $campaign->draft);
        $contextLinks[] = $useRecord ? [$label, $target, [$id]] : [$label, $chooseRoute, ['page' => $page]];
    }
    $onlyCurrentPage = count($browseLinks) === 1 && !$contextLinks && request()->routeIs($browseLinks[0][1]);
@endphp
@if(!$onlyCurrentPage)
<aside id="workspace-secondary-navigation" class="mail-secondary" aria-label="{{ $secondaryTitle }} navigation" data-secondary-section="{{ $section }}">
    <div class="wb-secondary-header">
        <div><span class="wb-secondary-eyebrow">Workspace</span><h2>{{ $secondaryTitle }}</h2></div>
        <button type="button" class="wb-secondary-close" aria-label="Hide section navigation" title="Hide section navigation"><i class="fas fa-angle-double-left" aria-hidden="true"></i></button>
    </div>
    <nav class="wb-secondary-nav" aria-label="{{ $secondaryTitle }} destinations">
        @foreach (['Browse' => $browseLinks, 'Record pages' => $contextLinks] as $groupTitle => $items)
            @if(count($items))
                <details class="wb-secondary-group" open>
                    <summary>{{ $groupTitle }}</summary>
                    <div class="wb-secondary-items">
                        @foreach($items as $item)
                            @php [$label, $name] = $item; @endphp
                            @if(\Illuminate\Support\Facades\Route::has($name))
                                @php
                                    $parameters = $item[2] ?? [];
                                    $href = route($name, $parameters);
                                    $current = request()->routeIs($name)
                                        && ($name !== $chooseRoute || request()->route('page') === $parameters['page']);
                                @endphp
                                <a class="wb-secondary-link" data-secondary-link="{{ $name }}" href="{{ $href }}" @if($current) aria-current="page" @endif>{{ $label }}</a>
                            @endif
                        @endforeach
                    </div>
                </details>
            @endif
        @endforeach
    </nav>
</aside>
@endif
