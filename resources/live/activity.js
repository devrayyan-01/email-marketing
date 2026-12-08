import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const root = document.getElementById('workspace-activity');
const status = document.getElementById('activity-status');
const overview = document.getElementById('overview-live');
const replies = document.getElementById('replies-live');
const analytics = root?.hasAttribute('data-analytics-snapshot') ? root : null;
const campaigns = document.getElementById('campaigns-live');
const panel = overview || replies || analytics || campaigns;
const dashboard = document.querySelector('[data-dashboard]');
const panelStatus = analytics ? status : document.getElementById(overview ? 'overview-status' : campaigns ? 'campaigns-status' : 'replies-status');
const context = root || panel;

function updateReport(updated) {
    const current = document.getElementById(updated.id);
    const active = document.activeElement;
    const focusId = current.contains(active) && active.id;
    const focusedLink = current.contains(active) && active.closest('a')?.href;
    const regions = [...current.querySelectorAll('.wb-records')];
    const positions = regions.map(el => [el.scrollLeft, el.scrollTop]);
    const focusedRegion = regions.indexOf(active);
    current.replaceWith(updated);
    document.dispatchEvent(new Event('workspace:records-updated'));
    updated.querySelectorAll('.wb-records').forEach((el, i) => {
        if (positions[i]) el.scrollTo(...positions[i]);
        if (i === focusedRegion) el.focus({preventScroll:true});
    });
    if (focusId) document.getElementById(focusId)?.focus({preventScroll:true});
    else if (focusedLink) updated.querySelectorAll('a').forEach(link => {
        if (link.href === focusedLink) link.focus({preventScroll:true});
    });
}

function updateReplyList(updated) {
    const current = document.getElementById('reply-list');
    if (current.dataset.contents === updated.dataset.contents) return;
    const records = current.querySelector('.wb-records');
    const active = document.activeElement;
    const focusedLink = current.contains(active) && active.closest('a')?.href;
    const hadFocus = current.contains(active);
    const top = records.scrollTop;
    const left = records.scrollLeft;
    current.replaceWith(updated);
    document.dispatchEvent(new Event('workspace:records-updated'));
    const nextRecords = updated.querySelector('.wb-records');
    if (hadFocus) {
        const link = focusedLink && [...updated.querySelectorAll('a')].find(item => item.href === focusedLink);
        (link || nextRecords).focus({preventScroll: true});
    }
    nextRecords.scrollTop = top;
    nextRecords.scrollLeft = left;
}

// Filters stay in place while a private push refreshes the numbers and rows.
const regionMarkup = new Map();
function updateDashboard(fragment) {
    const scroll = dashboard.querySelector('.wb-records');
    const top = scroll?.scrollTop || 0;
    const left = scroll?.scrollLeft || 0;
    const active = document.activeElement;
    const activeLink = active?.closest('a')?.href;
    let updated = false;
    for (const section of dashboard.querySelectorAll('[data-dashboard-region]')) {
        const key = section.dataset.dashboardRegion;
        const next = fragment.querySelector('[data-dashboard-region="' + key + '"]');
        if (!next || next.outerHTML === regionMarkup.get(key)) continue;
        regionMarkup.set(key, next.outerHTML);
        const forms = [...section.querySelectorAll('form')];
        next.querySelectorAll('form').forEach((form, index) => {
            if (forms[index]) form.replaceWith(forms[index]);
        });
        section.replaceWith(next);
        updated = true;
    }
    if (!updated) return;
    document.dispatchEvent(new Event('workspace:records-updated'));
    if (active?.isConnected && active !== document.body && document.activeElement !== active) {
        active.focus({preventScroll: true});
    } else if (activeLink && !active.isConnected) {
        [...dashboard.querySelectorAll('a')].find(link => link.href === activeLink)?.focus({preventScroll: true});
    }
    const records = dashboard.querySelector('.wb-records');
    if (records) {
        if (active === scroll) records.focus({preventScroll: true});
        records.scrollTop = top;
        records.scrollLeft = left;
    }
}
dashboard?.addEventListener('change', event => {
    if (event.target.id === 'dashboard-period') event.target.form.requestSubmit();
});

if (context) {
    let revision = root ? Number(root.dataset.revision) : 0;
    let subscription = 0;
    let panelGeneration = 0;
    let panelRevision = panel?.hasAttribute('data-revision')
        ? Number(panel.dataset.revision) : -1;
    let requestedPanelRevision = panelRevision;
    let panelPending = false;
    let panelRequest = null;
    let connected = false;

    function apply(snapshot) {
        if (!root || snapshot.revision < revision) return;
        revision = snapshot.revision;
        root.dataset.revision = String(revision);
        for (const element of root.querySelectorAll('[data-count]')) {
            element.textContent = Number(snapshot[element.dataset.count]).toLocaleString();
        }
    }

    function refreshPanel(force = false) {
        if (!panel || !panel.dataset.workspace || !connected) return;
        if (force) panelPending = true;
        if (!panelPending && requestedPanelRevision <= panelRevision) return;
        if (panelRequest) return;

        const generation = panelGeneration;
        const workspace = panel.dataset.workspace;
        const targetRevision = requestedPanelRevision;
        panelPending = false;
        const controller = new AbortController();
        panelRequest = controller;

        fetch(analytics ? panel.dataset.analyticsSnapshot : panel.dataset.snapshot, {
            headers: {Accept: 'text/html'}, cache: 'no-store', signal: controller.signal,
        }).then(async (response) => {
            if (!response.ok) throw new Error('Snapshot unavailable');
            const fragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            const selector = overview ? '.workbench-overview' : analytics ? '#analytics-content' : campaigns ? '#campaign-list-content' : '#reply-list';
            const updated = fragment.querySelector(selector + '[data-workspace]');
            const returnedRevision = Number(updated?.dataset.revision);
            if (!updated || (dashboard && !updated.hasAttribute('data-dashboard')) ||
                (overview && !dashboard && !fragment.getElementById('overview-chart-data')) ||
                updated.dataset.workspace !== workspace) {
                throw new Error('Invalid workspace snapshot');
            }
            if (generation !== panelGeneration || panel.dataset.workspace !== workspace) return;

            // An event received during the request may be newer than its response.
            if (requestedPanelRevision > targetRevision &&
                (!Number.isFinite(returnedRevision) || returnedRevision < requestedPanelRevision)) {
                panelPending = true;
                return;
            }
            if (Number.isFinite(returnedRevision) && returnedRevision < targetRevision) {
                requestedPanelRevision = panelRevision;
                if (panelStatus) panelStatus.textContent = 'Refresh delayed. Waiting for updates.';
                return;
            }
            if (Number.isFinite(returnedRevision) && (returnedRevision < panelRevision || (!force && returnedRevision === panelRevision))) {
                if (panelStatus) panelStatus.textContent = 'Live';
                return;
            }

            panelRevision = Number.isFinite(returnedRevision)
                ? returnedRevision : targetRevision;
            if (!analytics) panel.dataset.revision = String(panelRevision);
            if (analytics || campaigns) {
                updateReport(updated);
            } else if (dashboard) {
                updateDashboard(updated);
            } else if (overview) {
                document.dispatchEvent(new CustomEvent('workspace:overview-updated', {detail: {fragment}}));
            } else {
                updateReplyList(updated);
            }
            if (panelStatus) panelStatus.textContent = 'Live';
        }).catch(() => {
            if (generation !== panelGeneration || panel.dataset.workspace !== workspace) return;
            requestedPanelRevision = panelRevision;
            panelPending = false;
            if (panelStatus) panelStatus.textContent = 'Refresh failed. Waiting for updates.';
        }).finally(() => {
            if (panelRequest !== controller) return;
            panelRequest = null;
            if (generation === panelGeneration && panel.dataset.workspace === workspace &&
                panelPending) refreshPanel();
        });
    }

    const echo = new Echo({
        broadcaster: 'reverb', Pusher, key: context.dataset.key,
        wsHost: location.hostname, wsPort: Number(location.port) || 80,
        wssPort: Number(location.port) || 443, forceTLS: location.protocol === 'https:',
        enabledTransports: ['ws', 'wss'], disableStats: true,
        auth: {headers: {'X-CSRF-TOKEN': context.dataset.token}},
    });

    echo.connector.pusher.connection.bind('state_change', ({current}) => {
        if (current !== 'connected') {
            connected = false;
            subscription++;
            panelGeneration++;
            panelRequest?.abort();
            panelRequest = null;
            if (status) status.textContent = 'Reconnecting…';
            if (panelStatus) panelStatus.textContent = 'Reconnecting…';
        }
    });

    echo.private(context.dataset.channel)
        .listen('.workspace.activity', (snapshot) => {
            apply(snapshot);
            if (panel && Number(snapshot.revision) > requestedPanelRevision) {
                requestedPanelRevision = Number(snapshot.revision);
                refreshPanel();
            }
        })
        .subscribed(async () => {
            const generation = ++subscription;
            connected = true;
            refreshPanel(true);
            if (!root) return;
            try {
                const response = await fetch(root.dataset.snapshot, {
                    headers: {Accept: 'application/json'}, cache: 'no-store',
                });
                if (!response.ok) throw new Error('Workspace unavailable');
                const snapshot = await response.json();
                if (generation !== subscription) return;
                apply(snapshot);
                if (status && !analytics) status.textContent = 'Live';
            } catch {
                if (generation === subscription && status) {
                    status.textContent = 'Reconnect failed. Reload to refresh.';
                }
            }
        })
        .error(() => {
            if (status) status.textContent = 'Subscription unavailable. Reload to reconnect.';
            if (panelStatus) panelStatus.textContent = 'Subscription unavailable. Reload to reconnect.';
        });
}
