@php
    $reportDays = $days ?? $filters['days'] ?? 30;
    $sections = [
        'dashboard' => ['Dashboard', ['sendportal.dashboard', 'activity.reports', 'dashboard.records'], [['Overview', 'sendportal.dashboard'], ['Campaign history', 'activity.reports']]],
        'analytics' => ['Analytics', ['activity.show','activity.forms','activity.campaigns','activity.trend','activity.records'], [['Overview', 'activity.show'], ['Delivery and engagement trend', 'activity.trend', ['days' => $reportDays]], ['Form conversion', 'activity.forms', ['days' => $reportDays]], ['Campaign comparison', 'activity.campaigns', ['days' => $reportDays]]]],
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
    $metricLinks = [];
    $activeMetric = null;
    if ($section === 'analytics') {
        $reports = ['sent' => 'Emails sent', 'delivered' => 'Delivery rate', 'opened' => 'Open rate', 'clicked' => 'Click rate',
            'optouts' => 'Unsubscribe rate', 'complained' => 'Complaint rate', 'bounced' => 'Bounce rate'];
        if (request()->routeIs('activity.records') && ($filters['basis'] ?? null) === 'sent'
            && !array_diff_key($filters, array_flip(['days', 'basis'])) && isset($reports[request()->route('metric')])) {
            $activeMetric = request()->route('metric');
        }
        foreach ($reports as $metric => $label) {
            $params = ['metric' => $metric, 'days' => $reportDays, 'basis' => 'sent'];
            if ($metric === $activeMetric) $params += request()->only('page');
            $metricLinks[] = [$label, 'activity.records', $params];
        }
    }
    $recordLinks = [];
    $currentRecordKey = null;
    if (in_array($section, ['dashboard', 'analytics'], true)) {
        $recordsRoute = $section === 'dashboard' ? 'dashboard.records' : 'activity.records';
        $recordTypes = ['sent' => 'Sent emails', 'delivered' => 'Delivered emails', 'opened' => 'Opened emails',
            'clicked' => 'Clicked emails', 'optouts' => 'Emails with an unsubscribe', 'complained' => 'Spam complaints',
            'bounced' => 'Bounced emails', 'subscribed' => 'New subscribers', 'unsubscribed' => 'Unsubscribed contacts',
            'performance' => 'Email performance'];
        if (request()->routeIs($recordsRoute) && !$activeMetric) {
            $currentRecordKey = ($showPerformance ?? false) ? 'performance' : request()->route('metric');
        }
        foreach ($recordTypes as $key => $label) {
            $params = ['metric' => $key === 'performance' ? 'sent' : $key];
            if ($currentRecordKey === $key) $params += $filters + request()->only('page');
            else {
                $params += $section === 'analytics' ? ['days' => $reportDays] : ['month' => now()->format('Y-m')];
                if ($key === 'performance') $params['performance'] = 1;
            }
            $recordLinks[] = [$label, $recordsRoute, $params, null, $key];
        }
    }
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
@endphp
<aside id="workspace-secondary-navigation" class="mail-secondary" aria-label="{{ $secondaryTitle }} navigation" data-secondary-section="{{ $section }}">
    <div class="wb-secondary-header">
        <div><span class="wb-secondary-eyebrow">Workspace</span><h2>{{ $secondaryTitle }}</h2></div>
        <button type="button" class="wb-secondary-close" aria-label="Hide section navigation" title="Hide section navigation"><i class="fas fa-angle-double-left" aria-hidden="true"></i></button>
    </div>
    <nav class="wb-secondary-nav" aria-label="{{ $secondaryTitle }} destinations">
        @foreach (['Browse' => $browseLinks, 'Email performance' => $metricLinks, 'Records' => $recordLinks, 'Record pages' => $contextLinks] as $groupTitle => $items)
            @if(count($items))
                <details class="wb-secondary-group" open>
                    <summary>{{ $groupTitle }}</summary>
                    <div class="wb-secondary-items">
                        @foreach($items as $item)
                            @php [$label, $name] = $item; @endphp
                            @if(\Illuminate\Support\Facades\Route::has($name))
                                @php
                                    $parameters = $item[2] ?? [];
                                    $fragment = $item[3] ?? null;
                                    $href = route($name, $parameters).($fragment ? '#'.$fragment : '');
                                    $current = $groupTitle === 'Email performance'
                                        ? $parameters['metric'] === $activeMetric
                                        : ($groupTitle === 'Records' ? $currentRecordKey === $item[4]
                                            : request()->routeIs($name) && !$fragment && ($name !== $chooseRoute || request()->route('page') === $parameters['page']));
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
