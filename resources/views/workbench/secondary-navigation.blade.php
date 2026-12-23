@php
    $tableKey = \App\Support\TableViews::active();
    $defaultTableKey = array_key_first(\App\Support\TableViews::pages());
    $reportDays = $days ?? $filters['days'] ?? 30;
    $sections = [
        'dashboard' => ['Dashboard', ['sendportal.dashboard', 'activity.reports', 'dashboard.records'], [['Overview', 'sendportal.dashboard'], ['Campaign history', 'activity.reports'], ['Records', 'dashboard.records'], ['Completed campaigns', 'sendportal.campaigns.sent'], ['All leads','sendportal.subscribers.index']]],
        'analytics' => ['Analytics', ['activity.show','activity.forms','activity.campaigns','activity.trend','activity.insights.*'], [['Overview', 'activity.show'], ['Daily email activity', 'activity.trend', ['days' => $reportDays]], ['Form conversion', 'activity.forms', ['days' => $reportDays]], ['Campaign comparison', 'activity.campaigns', ['days' => $reportDays]]]],
        'campaigns' => ['Campaigns', ['sendportal.campaigns.*', 'editor.*'], [['Draft campaigns', 'sendportal.campaigns.index'], ['Sent campaigns', 'sendportal.campaigns.sent']]],
        'templates' => ['Templates', ['sendportal.templates.*'], [['All templates', 'sendportal.templates.index']]],
        'subscribers' => ['Leads', ['sendportal.subscribers.*', 'sendportal.tags.*'], [['All leads', 'sendportal.subscribers.index'], ['Lists and tags', 'sendportal.tags.index']]],
        'messages' => ['Messages', ['sendportal.messages.*'], [['All messages', 'sendportal.messages.index'], ['Draft messages', 'sendportal.messages.draft']]],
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
    $pages = isset(\App\Http\Controllers\RecordSelectionController::COLLECTIONS[$section])
        ? [] : (\App\Http\Controllers\RecordSelectionController::PAGES[$section] ?? []);
    $id = $routeId('id', 'campaign', 'template', 'subscriber', 'message', 'reply', 'sequence');
    $chooseRoute = (in_array($section, ['replies', 'outreach'], true) ? $section : 'sendportal.'.$section).'.choose';
    foreach ($pages as $page => [$label, $target]) {
        $useRecord = $id && !($section === 'campaigns' && $page !== 'status' && isset($campaign) && $campaign->draft);
        $contextLinks[$page] = $useRecord ? [$label, $target, [$id]] : [$label, $chooseRoute, ['page' => $page]];
    }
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
        $children = [['Sales pipeline','sendportal.subscribers.crm.pipeline']];
        if ($id && request()->routeIs('sendportal.subscribers.crm.show')) {
            $children[] = ['Lead profile','sendportal.subscribers.crm.show',[$id]];
        }
        $browseLinks[0][3] = [['Manage leads','sendportal.subscribers.crm.index',[],$children]];
    }
    if ($section === 'automations' && $id) {
        $browseLinks[0][3][] = ['Edit journey', 'automations.edit', [$id]];
        $browseLinks[0][3][] = ['Simulation','automations.simulate',[$id]];
        $browseLinks[0][3][] = ['Step results', 'automations.results', [$id]];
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
        foreach (['recipients'=>'Recipients', 'performance'=>'Step performance', 'replies'=>'Replies'] as $key=>$title) {
            $stepLinks[] = [$title, $sequencePage, $sequenceArgs + ['view'=>$key]];
        }
        $browseLinks = [
            ['Follow-up sequences','outreach.index',[], [['Messages and timing',$sequencePage,$sequenceArgs,$stepLinks]]],
            ['Sender profiles','outreach.index',['view'=>'senders']],
            ['Delivery and reply activity','outreach.index',['view'=>'activity']],
        ];
        $contextLinks = [];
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
    if ($section === 'analytics') {
        $insights = [];
        foreach (\App\Http\Controllers\InsightsController::PAGES as $key=>$label) {
            if ($key === 'funnel' || (!$isOwner && in_array($key,['revenue','saved']))) continue;
            $insights[] = [$label,'activity.insights.'.$key,request()->only('from','to')];
        }
        $browseLinks[] = ['Marketing funnel','activity.insights.funnel',request()->only('from','to'),$insights];
    }
    $onlyCurrentPage = count($browseLinks) === 1 && empty($browseLinks[0][3]) && !$contextLinks && request()->routeIs($browseLinks[0][1]);
    // Page nodes contain the pages reached from them. Forms stay on the owning page.
    if (in_array($section, ['dashboard', 'analytics'], true)) {
        $browseLinks[0][3] = array_splice($browseLinks, 1);
    } elseif ($section === 'campaigns') {
        $report = $contextLinks['report'];
        $report[3] = array_diff_key($contextLinks, array_flip(['status', 'report']));
        $browseLinks[1][3] = [$report];
        array_splice($browseLinks,1,0,[
            ['Scheduled campaigns','sendportal.campaigns.tools.scheduled'],
            ['Active campaigns','sendportal.campaigns.tools.active'],
        ]);
        $browseLinks[] = ['Archived campaigns','sendportal.campaigns.tools.archived'];
        $browseLinks[] = ['Campaign folders','sendportal.campaigns.tools.folders'];
        $browseLinks[] = ['Campaign calendar','sendportal.campaigns.tools.calendar'];
        if ($id) {
            $tools = [['Versions','sendportal.campaigns.tools.versions',[$id]],
                ['Team notes','sendportal.campaigns.tools.notes',[$id]],
                ['Testing centre','sendportal.campaigns.tools.testing',[$id]]];
            $parent = isset($campaign) && $campaign->draft ? 0 : 3;
            $browseLinks[$parent][3] = array_merge($browseLinks[$parent][3] ?? [],$tools);
        }
        // Status applies to both lists, including scheduled campaigns.
        $browseLinks[] = $contextLinks['status'];
    } elseif ($contextLinks) {
        $browseLinks[0][3] = $contextLinks;
    }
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
