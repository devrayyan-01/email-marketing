@php
    $reportDays = $days ?? $filters['days'] ?? 30;
    $sections = [
        'dashboard' => ['Dashboard', ['sendportal.dashboard', 'activity.reports', 'dashboard.records'], [['Overview', 'sendportal.dashboard'], ['Campaign history', 'activity.reports']]],
        'analytics' => ['Analytics', ['activity.show','activity.forms','activity.campaigns','activity.trend','activity.records'], [['Overview', 'activity.show'], ['Delivery and engagement trend', 'activity.trend', ['days' => $reportDays]], ['Form conversion', 'activity.forms', ['days' => $reportDays]], ['Campaign comparison', 'activity.campaigns', ['days' => $reportDays]]]],
        'campaigns' => ['Campaigns', ['sendportal.campaigns.*', 'editor.*'], [['Draft campaigns', 'sendportal.campaigns.index'], ['Sent campaigns', 'sendportal.campaigns.sent'], ['Campaign editor', 'editor.index']]],
        'templates' => ['Templates', ['sendportal.templates.*'], [['All templates', 'sendportal.templates.index']]],
        'subscribers' => ['Subscribers', ['sendportal.subscribers.*', 'sendportal.tags.*'], [['All subscribers', 'sendportal.subscribers.index'], ['Lists and tags', 'sendportal.tags.index']]],
        'messages' => ['Messages', ['sendportal.messages.*'], [['All messages', 'sendportal.messages.index'], ['Draft messages', 'sendportal.messages.draft']]],
        'replies' => ['Replies', ['replies.*'], [['All replies', 'replies.index']]],
        'outreach' => ['Outreach', ['outreach.*'], [['Sender connections', 'outreach.index', [], 'outreach-senders'], ['Campaign senders', 'outreach.index', [], 'outreach-campaign-senders'], ['Follow-up sequences', 'outreach.index', [], 'outreach-sequences'], ['Delivery feedback', 'outreach.index', [], 'outreach-feedback']]],
        'audience' => ['Audience tools', ['audience.*'], [['Signup forms', 'audience.index', [], 'audience-forms'], ['Welcome campaigns', 'audience.index', [], 'audience-welcome'], ['Saved segments', 'audience.index', [], 'audience-segments']]],
        'services' => ['Email services', ['sendportal.email_services.*'], [['All services', 'sendportal.email_services.index']]],
        'users' => ['Manage users', ['users.*'], [['Members', 'users.index', [], 'workspace-members'], ['Invitations', 'users.index', [], 'workspace-invitations'], ['Invite member', 'users.index', [], 'workspace-invite']]],
        'account' => ['Account and workspaces', ['profile.*', 'workspaces.*', 'api-tokens.*'], [['Profile', 'profile.show'], ['Edit profile', 'profile.edit'], ['Change password', 'profile.password.edit'], ['Workspaces', 'workspaces.index', [], 'workspace-list'], ['Workspace invitations', 'workspaces.index', [], 'workspace-invitations'], ['Add workspace', 'workspaces.index', [], 'workspace-create']]],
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
    if (!$activeMetric && request()->routeIs('activity.records', 'dashboard.records')) {
        $browseLinks[] = [
            $__env->yieldContent('heading'), request()->route()->getName(),
            ['metric' => request()->route('metric')] + $filters + request()->only('page'),
        ];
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
    if ($role !== 'reviewer') {
        $extra = [
            'campaigns' => [['New campaign', 'sendportal.campaigns.create']],
            'templates' => [['New template', 'sendportal.templates.create']],
            'subscribers' => [['Add subscriber', 'sendportal.subscribers.create'], ['Import subscribers', 'sendportal.subscribers.import'], ['New list or tag', 'sendportal.tags.create']],
            'services' => [['Add email service', 'sendportal.email_services.create']],
            'account' => [['API tokens', 'api-tokens.index']],
        ];
        foreach ($extra[$section] ?? [] as $link) $browseLinks[] = $link;
    }
    if ($section === 'campaigns' && ($id = $routeId('id', 'campaign'))) {
        $contextLinks[] = ['Current campaign', 'sendportal.campaigns.status', [$id]];
        $record = isset($campaign) && (int) $campaign->id === $id ? $campaign : null;
        $draft = $record && (bool) ($record->draft ?? false);
        $sent = $record && (bool) ($record->sent ?? false);
        if ($draft && $role !== 'reviewer') $contextLinks[] = ['Edit campaign', 'sendportal.campaigns.edit', [$id]];
        if ($draft || request()->routeIs('editor.campaigns.edit')) $contextLinks[] = ['Current design', 'editor.campaigns.edit', [$id]];
        if ($sent || request()->routeIs('sendportal.campaigns.reports.*')) {
            foreach (['index' => 'Campaign report', 'recipients' => 'Recipients', 'opens' => 'Opens', 'clicks' => 'Clicks', 'bounces' => 'Bounces'] as $report => $label) {
                $contextLinks[] = [$label, 'sendportal.campaigns.reports.'.$report, [$id]];
            }
        }
    }
    if ($section === 'templates' && ($id = $routeId('template'))) {
        $contextLinks[] = ['Current template', 'sendportal.templates.show', [$id]];
        if ($role !== 'reviewer') $contextLinks[] = ['Edit template', 'sendportal.templates.edit', [$id]];
    }
    if ($section === 'subscribers') {
        if ($id = $routeId('subscriber')) {
            $contextLinks[] = ['Current subscriber', 'sendportal.subscribers.show', [$id]];
            if ($role !== 'reviewer') $contextLinks[] = ['Edit subscriber', 'sendportal.subscribers.edit', [$id]];
        }
        if (($id = $routeId('tag')) && $role !== 'reviewer') $contextLinks[] = ['Current list or tag', 'sendportal.tags.edit', [$id]];
    }
    if ($section === 'messages' && ($id = $routeId('id'))) $contextLinks[] = ['Current message', 'sendportal.messages.show', [$id]];
    if ($section === 'replies' && ($id = $routeId('id'))) $contextLinks[] = ['Current reply', 'replies.show', [$id]];
    if ($section === 'services' && ($id = $routeId('id'))) $contextLinks[] = ['Current service', 'sendportal.email_services.edit', [$id]];
    if ($section === 'account' && ($id = $routeId('workspace')) && $isOwner) $contextLinks[] = ['Edit workspace', 'workspaces.edit', [$id]];
@endphp
<aside id="workspace-secondary-navigation" class="mail-secondary" aria-label="{{ $secondaryTitle }} navigation" data-secondary-section="{{ $section }}">
    <div class="wb-secondary-header">
        <div><span class="wb-secondary-eyebrow">Workspace</span><h2>{{ $secondaryTitle }}</h2></div>
        <button type="button" class="wb-secondary-close" aria-label="Hide section navigation" title="Hide section navigation"><i class="fas fa-angle-double-left" aria-hidden="true"></i></button>
    </div>
    <nav class="wb-secondary-nav" aria-label="{{ $secondaryTitle }} destinations">
        @foreach (['Browse' => $browseLinks, 'Email performance' => $metricLinks, 'Current record' => $contextLinks] as $groupTitle => $items)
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
                                        : request()->routeIs($name) && !$fragment;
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
