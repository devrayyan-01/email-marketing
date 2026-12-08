import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const root = document.getElementById('workspace-activity');
const status = document.getElementById('activity-status');
const overview = document.getElementById('overview-live');
const replies = document.getElementById('replies-live');
const panel = overview || replies;
const panelStatus = document.getElementById(overview ? 'overview-status' : 'replies-status');
const context = root || panel;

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
    document.dispatchEvent(new Event('workspace:replies-updated'));
    const nextRecords = updated.querySelector('.wb-records');
    if (hadFocus) {
        const link = focusedLink && [...updated.querySelectorAll('a')].find(item => item.href === focusedLink);
        (link || nextRecords).focus({preventScroll: true});
    }
    nextRecords.scrollTop = top;
    nextRecords.scrollLeft = left;
}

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

        fetch(panel.dataset.snapshot, {
            headers: {Accept: 'text/html'}, cache: 'no-store', signal: controller.signal,
        }).then(async (response) => {
            if (!response.ok) throw new Error('Snapshot unavailable');
            const fragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            const updated = fragment.querySelector(overview ? '.workbench-overview[data-workspace]' : '#reply-list[data-workspace]');
            const returnedRevision = Number(updated?.dataset.revision);
            if (!updated || (overview && !fragment.getElementById('overview-chart-data')) ||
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
            if (Number.isFinite(returnedRevision) && returnedRevision <= panelRevision) {
                if (panelStatus) panelStatus.textContent = 'Live';
                return;
            }

            panelRevision = Number.isFinite(returnedRevision)
                ? returnedRevision : targetRevision;
            panel.dataset.revision = String(panelRevision);
            if (overview) {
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
                if (status) status.textContent = 'Live';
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
