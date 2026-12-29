@php
    $tableKey = \App\Support\TableViews::active();
    $defaultTableKey = array_key_first(\App\Support\TableViews::pages());
    $sections = [
        'reports' => ['Reports', ['reports.index'], []],
        'dashboard' => ['Dashboard', ['sendportal.dashboard'], [['Overview', 'sendportal.dashboard']]],
        'analytics' => ['Analytics', ['activity.show'], [['Overview', 'activity.show']]],
        'campaigns' => ['Campaigns', ['sendportal.campaigns.*', 'editor.*'], [['All campaigns', 'sendportal.campaigns.index']]],
        'templates' => ['Templates', ['sendportal.templates.*'], [['All templates', 'sendportal.templates.index']]],
        'subscribers' => ['Leads', ['sendportal.subscribers.*', 'sendportal.tags.*'], [['All leads', 'sendportal.subscribers.index'], ['Lists and tags', 'sendportal.tags.index']]],
        'messages' => ['Messages', ['sendportal.messages.*'], [['Messages', 'sendportal.messages.index']]],
        'notifications' => ['Notifications', ['notifications.*'], [['All notifications', 'notifications.index']]],
        'replies' => ['Replies', ['replies.*'], [['All replies', 'replies.index']]],
        'outreach' => ['Outreach', ['outreach.*'], [['Outreach', 'outreach.index']]],
        'audience' => ['Audience tools', ['audience.*'], [['Audience tools', 'audience.index']]],
        'automations' => ['Automations',['automations.*'],[['Automation journeys','automations.index',[],[['New automation','automations.create'],['Templates','automations.templates']]]]],
        'conversations' => ['Inbox',['conversations.*'],[['Conversations','conversations.index']]],
        'services' => ['Email services', ['sendportal.email_services.*','mailboxes.*'], [['All services', 'sendportal.email_services.index']]],
        'users' => ['Permission control', ['users.*'], [['People & access', 'users.index']]],
        'account' => ['Account and workspaces', ['profile.*', 'workspaces.*', 'api-tokens.*'], [['Profile', 'profile.show'], ['Workspaces', 'workspaces.index']]],
    ];
    $section = null;
    foreach ($sections as $sectionKey => $definition) {
        if (request()->routeIs(...$definition[1])) { $section = $sectionKey; break; }
    }
    if ($isReportPage) $section = 'reports';
    $section ??= 'account';
    [$secondaryTitle, , $browseLinks] = $sections[$section];
    $routeId = static function (...$names): ?int {
        foreach ($names as $name) {
            $value = request()->route($name);
            if (is_object($value) && method_exists($value, 'getRouteKey')) $value = $value->getRouteKey();
            if (is_scalar($value) && ctype_digit((string) $value) && (int) $value > 0) return (int) $value;
        }
        return null;
    };
    if ($section === 'account' && $role !== 'reviewer') $browseLinks[] = ['API tokens', 'api-tokens.index'];
    $id = $routeId('id', 'campaign', 'template', 'subscriber', 'message', 'reply', 'sequence');
    if ($section === 'services' && $isOwner) {
        $browseLinks[0][3] = [['Mailboxes', 'mailboxes.index', [], [
            ['Add mailbox', 'mailboxes.create'],
            ['Sending domains', 'mailboxes.domains'],
        ]]];
    }
    if ($section === 'services' && $isOwner) {
        $browseLinks[] = ['Sending control centre','sendportal.email_services.operations.index',[],[
            ['System health','sendportal.email_services.operations.health'],
            ['Activity log','sendportal.email_services.operations.audit'],
        ]];
    }
    if ($section === 'subscribers' && $role !== 'reviewer') {
        $children = [];
        if ($id && request()->routeIs('sendportal.subscribers.crm.show')) {
            $children[] = ['Lead profile','sendportal.subscribers.crm.show',[$id]];
        }
        $browseLinks[0][3] = [['Manage leads','sendportal.subscribers.crm.index',[],$children]];
    }
    if ($section === 'automations' && $id) {
        $browseLinks[0][3][] = ['Edit journey', 'automations.edit', [$id]];
        $browseLinks[0][3][] = ['Simulation','automations.simulate',[$id]];
        $history = $routeId('run');
        $browseLinks[0][3][] = ['Automation runs', 'automations.runs', [$id],
            $history ? [['Execution history','automations.history',[$id,$history]]] : []];
    }
    if ($section === 'conversations') {
        if ($id) {
            $browseLinks[0][3][] = ['Conversation', 'conversations.show', [$id], [
                ['Notes and replies', 'conversations.compose', [$id]],
                ['Lead details', 'conversations.details', [$id]],
            ]];
        }
        $browseLinks[0][3][] = ['Saved replies', 'conversations.saved'];
    }
    if ($section === 'outreach') {
        $sequencePage = $id ? 'outreach.sequences.show' : 'outreach.choose';
        $sequenceArgs = $id ? [$id] : ['page'=>'details'];
        $stepLinks = [];
        foreach (['recipients'=>'Recipients', 'replies'=>'Replies'] as $key=>$title) {
            $stepLinks[] = [$title, $sequencePage, $sequenceArgs + ['view'=>$key]];
        }
        $browseLinks = [
            ['Follow-up sequences','outreach.index',[], [['Messages and timing',$sequencePage,$sequenceArgs,$stepLinks]]],
            ['Sender profiles','outreach.index',['view'=>'senders']],
        ];
    } elseif ($section === 'templates') {
        $browseLinks = [['Email templates','sendportal.templates.index',[],[
            ['Signup forms','sendportal.templates.index',['view'=>'forms'],[
                ['Welcome sequence steps','sendportal.templates.index',['view'=>'welcome']],
            ]],
        ]]];
    } elseif ($section === 'audience') {
        $browseLinks = [['Audience segments','audience.index',[],[['Audience lists','audience.index',['view'=>'lists']]]]];
    } elseif ($section === 'users') {
        $browseLinks[0][3] = [['Role guide','users.guide']];
        if ($isOwner) {
            $browseLinks[0][3][] = ['Pending invitations','users.index',['view'=>'invitations']];
            $browseLinks[0][3][] = ['Automation managers','users.managers'];
        }
    } elseif ($section === 'account') {
        $browseLinks[1][3] = [['Invitations','workspaces.index',['view'=>'invitations']]];
    }
    if ($section === 'reports') {
        $browseLinks = [['All reports', 'reports.index'], ...\App\Support\ReportNavigation::tree()];
    }
    // Page nodes contain the pages reached from them. Forms stay on the owning page.
    if ($section === 'campaigns') {
        $campaignViews = \App\Services\CampaignWorkbench::VIEWS;
        $campaignList = request()->routeIs('sendportal.campaigns.index', 'sendportal.campaigns.sent');
        $calendarOpen = $campaignList && request('view') === 'calendar';
        $activeStage = request()->routeIs('sendportal.campaigns.sent') ? 'sent' : request('tab');
        if (!is_string($activeStage) || !isset($campaignViews[$activeStage])) $activeStage = 'all';
        $selection = $campaignList ? request()->only(['q', 'folder', 'days']) : [];
        $browseLinks[0][2] = $selection + ['tab'=>'all'];
        if ($id) {
            $browseLinks[0][3] = [['Campaign details', 'sendportal.campaigns.status', [$id], [
                ...(\App\Http\Controllers\AutomationController::allowed(auth()->user())
                    ? [['Campaign controls','sendportal.campaigns.controls.index',[$id]]] : []),
                ['Versions','sendportal.campaigns.tools.versions',[$id]],
                ['Team notes','sendportal.campaigns.tools.notes',[$id]],
                ['Testing centre','sendportal.campaigns.tools.testing',[$id]],
            ]]];
        } else {
            $browseLinks[0][3] = [];
        }
        foreach ($campaignViews as $key => $label) {
            if ($key !== 'all') $browseLinks[0][3][] = [$label, 'sendportal.campaigns.index', $selection + ['tab'=>$key]];
        }
        $browseLinks[0][3][] = ['Calendar', 'sendportal.campaigns.index', $selection + ['view'=>'calendar','tab'=>$activeStage]];
    }
    $onlyCurrentPage = count($browseLinks) === 1 && empty($browseLinks[0][3])
        && (request()->routeIs($browseLinks[0][1]) || $section === 'messages');
@endphp
@if(!$onlyCurrentPage)
<aside id="workspace-secondary-navigation" class="mail-secondary" aria-label="{{ $secondaryTitle }} navigation" data-secondary-section="{{ $section }}">
    <div class="wb-secondary-header">
        <div><h2>{{ $secondaryTitle }}</h2></div>
        <button type="button" class="wb-secondary-close" aria-label="Hide section navigation" title="Hide section navigation"><i class="fas fa-angle-double-left" aria-hidden="true"></i></button>
    </div>
    <nav class="wb-secondary-nav" aria-label="{{ $secondaryTitle }} destinations">
        <div class="wb-secondary-group">
            @include('workbench.secondary-pages', ['items' => $browseLinks])
        </div>
    </nav>
</aside>
@endif
