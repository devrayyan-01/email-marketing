import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const root = document.getElementById('workspace-activity');
const status = document.getElementById('activity-status');
const overview = document.getElementById('overview-live');
const overviewStatus = document.getElementById('overview-status');
const context = root || overview;

if (context) {
    let revision = root ? Number(root.dataset.revision) : 0;
    let subscription = 0;
    let overviewGeneration = 0;
    let overviewRevision = overview?.hasAttribute('data-revision')
        ? Number(overview.dataset.revision) : -1;
    let requestedOverviewRevision = overviewRevision;
    let overviewPending = false;
    let overviewRequest = null;
    let connected = false;

    function apply(snapshot) {
        if (!root || snapshot.revision < revision) return;
        revision = snapshot.revision;
        root.dataset.revision = String(revision);
        for (const element of root.querySelectorAll('[data-count]')) {
            element.textContent = Number(snapshot[element.dataset.count]).toLocaleString();
        }
    }

    function refreshOverview(force = false) {
        if (!overview || !overview.dataset.workspace || !connected) return;
        if (force) overviewPending = true;
        if (!overviewPending && requestedOverviewRevision <= overviewRevision) return;
        if (overviewRequest) return;

        const generation = overviewGeneration;
        const workspace = overview.dataset.workspace;
        const targetRevision = requestedOverviewRevision;
        overviewPending = false;
        const controller = new AbortController();
        overviewRequest = controller;

        fetch(overview.dataset.snapshot, {
            headers: {Accept: 'text/html'}, cache: 'no-store', signal: controller.signal,
        }).then(async (response) => {
            if (!response.ok) throw new Error('Overview unavailable');
            const fragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            const updated = fragment.querySelector('.workbench-overview[data-workspace]');
            const returnedRevision = Number(updated?.dataset.revision);
            if (!updated || !fragment.getElementById('overview-chart-data') ||
                updated.dataset.workspace !== workspace) {
                throw new Error('Invalid overview response');
            }
            if (generation !== overviewGeneration || overview.dataset.workspace !== workspace) return;

            // An event received during the request may be newer than its response.
            if (requestedOverviewRevision > targetRevision &&
                (!Number.isFinite(returnedRevision) || returnedRevision < requestedOverviewRevision)) {
                overviewPending = true;
                return;
            }
            if (Number.isFinite(returnedRevision) && returnedRevision < targetRevision) {
                requestedOverviewRevision = overviewRevision;
                if (overviewStatus) overviewStatus.textContent = 'Refresh delayed. Waiting for updates.';
                return;
            }
            if (Number.isFinite(returnedRevision) && returnedRevision <= overviewRevision) {
                if (overviewStatus) overviewStatus.textContent = 'Live';
                return;
            }

            overviewRevision = Number.isFinite(returnedRevision)
                ? returnedRevision : targetRevision;
            overview.dataset.revision = String(overviewRevision);
            document.dispatchEvent(new CustomEvent('workspace:overview-updated', {
                detail: {fragment},
            }));
            if (overviewStatus) overviewStatus.textContent = 'Live';
        }).catch(() => {
            if (generation !== overviewGeneration || overview.dataset.workspace !== workspace) return;
            requestedOverviewRevision = overviewRevision;
            overviewPending = false;
            if (overviewStatus) overviewStatus.textContent = 'Refresh failed. Waiting for updates.';
        }).finally(() => {
            if (overviewRequest !== controller) return;
            overviewRequest = null;
            if (generation === overviewGeneration && overview.dataset.workspace === workspace &&
                overviewPending) refreshOverview();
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
            overviewGeneration++;
            overviewRequest?.abort();
            overviewRequest = null;
            if (status) status.textContent = 'Reconnecting…';
            if (overviewStatus) overviewStatus.textContent = 'Reconnecting…';
        }
    });

    echo.private(context.dataset.channel)
        .listen('.workspace.activity', (snapshot) => {
            apply(snapshot);
            if (overview && Number(snapshot.revision) > requestedOverviewRevision) {
                requestedOverviewRevision = Number(snapshot.revision);
                refreshOverview();
            }
        })
        .subscribed(async () => {
            const generation = ++subscription;
            connected = true;
            refreshOverview(true);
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
            if (overviewStatus) overviewStatus.textContent = 'Subscription unavailable. Reload to reconnect.';
        });
}
