import {refreshGeography} from './geography';
import morphdom from 'morphdom';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import {liveWorkspacePage} from './workspace-page';
import {installRatePicker, preservePicker} from './rate-picker';

import {notificationBar} from './notifications';

const updateNotifications = notificationBar();
const root = document.getElementById('workspace-activity');
const status = document.getElementById('activity-status');
const overview = document.getElementById('overview-live');
const replies = document.getElementById('replies-live');
const analytics = root?.hasAttribute('data-analytics-snapshot') ? root : null;
const campaigns = document.getElementById('campaigns-live');
const panel = overview || replies || analytics || campaigns;
const dashboard = document.querySelector('[data-dashboard]');
const panelStatus = analytics ? status : document.getElementById(overview ? 'overview-status' : campaigns ? 'campaigns-status' : 'replies-status');
const pageUpdates = !root && !panel ? liveWorkspacePage(document.getElementById('workspace-main')) : null;
const context = root || panel || pageUpdates?.context;

// Native lazy loading can request every authenticated preview in a scroll
// panel. Observe the actual clipped rows, including after a tab or live update.
if (campaigns) {
    const load = img => {
        img.src = img.dataset.previewSrc;
        img.removeAttribute('data-preview-src');
    };
    const observer = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
        for (const {target, isIntersecting} of entries) {
            if (!isIntersecting || !target.isConnected || !target.dataset.previewSrc) continue;
            observer.unobserve(target);
            load(target);
        }
    }) : null;
    const watchPreviews = () => {
        observer?.disconnect();
        for (const img of document.querySelectorAll('.campaign-thumbnail img[data-preview-src]')) {
            if (observer) observer.observe(img);
            else load(img);
        }
    };
    document.addEventListener('workspace:records-updated', watchPreviews);
    watchPreviews();
}

function updateReport(updated) {
    const current = document.getElementById(updated.id);
    const active = document.activeElement;
    const focusId = current.contains(active) && active.id;
    const focusedLink = current.contains(active) && active.closest('a')?.href;
    const regions = [...current.querySelectorAll('.wb-records')];
    const positions = regions.map(el => [el.scrollLeft, el.scrollTop]);
    const focusedRegion = regions.indexOf(active);
    if (current.querySelector('.analytics-range[open]')) {
        const filter = updated.querySelector('.analytics-range');
        if (filter) filter.open = true;
    }
    preservePicker(current, updated);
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
        if (!next) continue;
        if (next.outerHTML === regionMarkup.get(key)) {
            if (key === 'geography' && !section.querySelector('.geo-individuals').hidden) refreshGeography(section);
            continue;
        }
        regionMarkup.set(key, next.outerHTML);
        const forms = [...section.querySelectorAll('form')];
        next.querySelectorAll('form').forEach((form, index) => {
            if (forms[index]) form.replaceWith(forms[index]);
        });
        preservePicker(section, next);
        if (key === 'geography') {
            morphdom(section, next, {onBeforeElUpdated: (current, incoming) =>
                !current.matches('.dashboard-map') && !current.isEqualNode(incoming)});
            refreshGeography(section);
        } else {
            section.replaceWith(next);
        }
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
    let campaignNavigating = false;
    let campaignNavigationRequest = null;
    let campaignNavigationSequence = 0;
    let campaignDisplayedUrl = location.href;
    const campaignCache = new Map();
    const campaignRoot = campaigns?.closest('[data-campaigns]');
    const campaignLinks = document.querySelectorAll('[data-campaigns] [data-campaign-tab]');
    if (analytics || dashboard) {
        installRatePicker(panel, analytics ? 'analyticsSnapshot' : 'snapshot', receivedRevision => {
            if (panelRequest || receivedRevision < Math.max(panelRevision, requestedPanelRevision)) {
                panelGeneration++;
                panelRequest?.abort();
                panelRequest = null;
                refreshPanel(true);
            }
        });
    }

    function campaignTab(url) {
        if (!campaignRoot) return null;
        const base = new URL(campaignLinks[0].href).pathname;
        if (url.pathname === base + '/sent') return 'sent';
        if (url.pathname !== base || url.searchParams.get('view') === 'calendar') return null;
        const tab = url.searchParams.get('tab') || 'all';
        return [...campaignLinks].some(link => link.dataset.campaignTab === tab) ? tab : 'all';
    }

    function campaignKey(url) {
        const tab = campaignTab(url);
        if (!tab) return null;
        return [tab, url.searchParams.get('folder') || '', url.searchParams.get('q') || '', url.searchParams.get('status') || 'all',
            url.searchParams.get('days') || 'all', url.searchParams.get('page') || '1', url.searchParams.get('per_page') || '25'].join('\u001f');
    }

    function campaignSnapshotUrl(url) {
        const snapshot = new URL(campaigns.dataset.snapshot, location.href);
        snapshot.searchParams.set('tab', campaignTab(url));
        snapshot.searchParams.set('folder', url.searchParams.get('folder') || '');
        if (url.searchParams.has('per_page')) snapshot.searchParams.set('per_page', url.searchParams.get('per_page'));
        else snapshot.searchParams.delete('per_page');
        snapshot.searchParams.set('q', url.searchParams.get('q') || '');
        snapshot.searchParams.set('status', url.searchParams.get('status') || 'all');
        snapshot.searchParams.set('days', url.searchParams.get('days') || 'all');
        snapshot.searchParams.set('page', url.searchParams.get('page') || '1');
        return snapshot;
    }

    function setCampaignControls(updated) {
        const tab = updated.dataset.tab;
        campaignRoot.dataset.tab = tab;
        const search = updated.dataset.search || '';
        const days = updated.dataset.days || '30';
        for (const link of campaignLinks) {
            const selected = link.dataset.campaignTab === tab;
            link.classList.toggle('active', selected);
            if (selected) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
            const href = new URL(link.href);
            href.search = '';
            href.searchParams.set('tab', link.dataset.campaignTab);
            if (Number(updated.dataset.folder)) href.searchParams.set('folder', updated.dataset.folder);
            if (search) href.searchParams.set('q', search);
            href.searchParams.set('days', days);
            link.href = href.href;
        }
        const form = campaignRoot.querySelector('.campaign-filters');
        const draftSearch = document.activeElement === form.elements.q && form.elements.q.value !== search
            ? form.elements.q.value : null;
        const draftDays = document.activeElement === form.elements.days && form.elements.days.value !== days
            ? form.elements.days.value : null;
        const draftStatus = document.activeElement === form.elements.status
            ? form.elements.status.value : null;
        form.action = [...campaignLinks]
            .find(link => link.classList.contains('active')).href.split('?')[0];
        form.elements.q.value = search;
        form.elements.tab.value = tab;
        const switcher = campaignRoot.querySelector('.campaign-switch form');
        switcher.elements.tab.value = tab;
        switcher.elements.q.value = search;
        switcher.elements.days.value = days;
        switcher.elements.status.value = updated.dataset.status || 'all';
        const calendar = campaignRoot.querySelector('[data-calendar-switch]');
        const href = new URL(calendar.href);
        href.searchParams.set('tab', tab);
        href.searchParams.set('q', search);
        calendar.href = href.href;
        form.elements.days.value = days;
        const status = form.elements.status;
        const options = JSON.parse(updated.dataset.statusOptions || '{}');
        status.replaceChildren(new Option('All statuses', 'all'),
            ...Object.entries(options).map(([id, label]) => new Option(label, id)));
        status.value = updated.dataset.status || 'all';
        if (draftSearch !== null) form.elements.q.value = draftSearch;
        if (draftDays !== null) form.elements.days.value = draftDays;
        if (draftStatus !== null && [...status.options].some(option => option.value === draftStatus)) {
            status.value = draftStatus;
        }
        campaigns.dataset.snapshot = updated.dataset.snapshotUrl;
        campaigns.dataset.revision = updated.dataset.revision;
    }

    function renderCampaignNavigation(updated, url, focus) {
        const current = document.getElementById('campaign-list-content');
        if (!current || current.outerHTML !== updated.outerHTML) updateReport(updated);
        setCampaignControls(updated);
        const value = Number(updated.dataset.revision);
        if (Number.isFinite(value)) panelRevision = value;
        if (focus === 'tab') [...campaignLinks].find(link => link.classList.contains('active'))?.focus({preventScroll:true});
        if (focus === 'page') campaignRoot.querySelector('.campaign-list-scroll')?.focus({preventScroll:true});
        campaignCache.set(campaignKey(url), {markup:updated.outerHTML, revision:panelRevision});
        campaignDisplayedUrl = url.href;
        campaignRoot.classList.remove('is-loading');
    }

    async function navigateCampaign(url, {history = true, focus = null} = {}) {
        if (!campaignRoot || !campaignTab(url)) return;
        const sequence = ++campaignNavigationSequence;
        campaignNavigating = true;
        campaignNavigationRequest?.abort();
        panelGeneration++;
        panelRequest?.abort();
        panelRequest = null;
        const controller = new AbortController();
        campaignNavigationRequest = controller;
        campaignRoot.classList.add('is-loading');
        const key = campaignKey(url);
        if (history) window.history.pushState({campaigns:true}, '', url.href);
        if (panelStatus) panelStatus.textContent = 'Updating…';

        const cached = campaignCache.get(key);
        let usedCached = false;
        if (cached && cached.revision >= requestedPanelRevision) {
            const copy = new DOMParser().parseFromString(cached.markup, 'text/html')
                .getElementById('campaign-list-content');
            if (copy && copy.dataset.workspace === campaigns.dataset.workspace) {
                renderCampaignNavigation(copy, url, focus);
                usedCached = true;
            }
        }

        try {
            const response = await fetch(campaignSnapshotUrl(url), {
                headers:{Accept:'text/html'}, cache:'no-store', signal:controller.signal,
            });
            if (!response.ok) throw new Error('Campaign view unavailable');
            const fragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            const updated = fragment.getElementById('campaign-list-content');
            if (!updated || updated.dataset.workspace !== campaigns.dataset.workspace ||
                updated.dataset.tab !== campaignTab(url)) throw new Error('Invalid campaign view');
            if (sequence !== campaignNavigationSequence) return;
            if (Number(updated.dataset.revision) < requestedPanelRevision) {
                throw new Error('Campaign view has not caught up');
            }
            renderCampaignNavigation(updated, url, focus);
            if (panelStatus) panelStatus.textContent = 'Live';
        } catch (error) {
            if (error.name !== 'AbortError' && sequence === campaignNavigationSequence && panelStatus) {
                panelStatus.textContent = 'Update failed. Try again.';
                if (!usedCached) window.history.replaceState({campaigns:true}, '', campaignDisplayedUrl);
            }
        } finally {
            if (sequence !== campaignNavigationSequence) return;
            campaignNavigating = false;
            campaignNavigationRequest = null;
            campaignRoot.classList.remove('is-loading');
            if (panelPending || requestedPanelRevision > panelRevision) refreshPanel();
        }
    }

    if (campaignRoot) {
        const initial = document.getElementById('campaign-list-content');
        const key = campaignKey(new URL(location.href));
        if (initial && key) campaignCache.set(key, {markup:initial.outerHTML, revision:Number(initial.dataset.revision)});
        document.addEventListener('click', event => {
            const link = event.target.closest('[data-campaigns] [data-campaign-tab], [data-campaigns] .campaign-pagination a[href]');
            if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey ||
                event.altKey || link.target || link.hasAttribute('download')) return;
            const url = new URL(link.href);
            if (url.origin !== location.origin || !campaignTab(url)) return;
            if (link.dataset.campaignTab) {
                const form = campaignRoot.querySelector('.campaign-filters');
                url.searchParams.set('q', form.elements.q.value);
                url.searchParams.set('days', form.elements.days.value);
                url.searchParams.delete('status');
                url.searchParams.delete('page');
            }
            event.preventDefault();
            navigateCampaign(url, {focus:link.dataset.campaignTab ? 'tab' : 'page'});
        });
        campaignRoot.querySelector('.campaign-filters').addEventListener('submit', event => {
            event.preventDefault();
            const form = event.currentTarget;
            const url = new URL(form.action);
            url.search = new URLSearchParams(new FormData(form)).toString();
            navigateCampaign(url);
        });
        window.addEventListener('popstate', () => {
            const url = new URL(location.href);
            if (campaignTab(url)) navigateCampaign(url, {history:false, focus:'tab'});
        });
    }

    function apply(snapshot) {
        if (!root || snapshot.revision < revision) return;
        revision = snapshot.revision;
        root.dataset.revision = String(revision);
        for (const element of root.querySelectorAll('[data-count]')) {
            element.textContent = Number(snapshot[element.dataset.count]).toLocaleString();
        }
        for (const row of root.querySelectorAll('[data-signal]')) {
            const count = snapshot[row.dataset.signal];
            const total = snapshot[row.dataset.base];
            if (count !== Number(row.dataset.filled) || total !== Number(row.dataset.total)) {
                row.querySelector('[data-meter]').style.setProperty('--share', total ? count / total : 0);
                const totalLabel = row.querySelector('[data-signal-total]');
                if (totalLabel) totalLabel.textContent = total.toLocaleString();
                Object.assign(row.dataset, {filled:count, total});
            }
        }
    }

    function refreshPanel(force = false, initial = false) {
        if (!panel || !panel.dataset.workspace || !connected) return;
        if (campaigns && campaignNavigating) { panelPending = true; return; }
        if (force) panelPending = true;
        if (!panelPending && requestedPanelRevision <= panelRevision) return;
        if (panelRequest) return;

        const generation = panelGeneration;
        const workspace = panel.dataset.workspace;
        const targetRevision = requestedPanelRevision;
        panelPending = false;
        const controller = new AbortController();
        panelRequest = controller;

        const headers = {Accept: 'text/html'};
        if (initial && (dashboard || campaigns) && panel.dataset.initialUser && panelRevision >= 0) {
            headers['X-Initial-Panel'] = panel.dataset.initialUser + ':' + panelRevision;
        }
        fetch(analytics ? panel.dataset.analyticsSnapshot : panel.dataset.snapshot, {
            headers, cache: 'no-store', signal: controller.signal,
        }).then(async (response) => {
            if (!response.ok) throw new Error('Snapshot unavailable');
            if (response.status === 204 && headers['X-Initial-Panel']) {
                if (generation !== panelGeneration || panel.dataset.workspace !== workspace) return;
                if (requestedPanelRevision > panelRevision) panelPending = true;
                else if (panelStatus) panelStatus.textContent = 'Live';
                return;
            }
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
            if (campaigns) {
                updateReport(updated);
                campaigns.dataset.snapshot = updated.dataset.snapshotUrl;
                const key = campaignKey(new URL(location.href));
                if (key) campaignCache.set(key, {markup:updated.outerHTML, revision:panelRevision});
            } else if (analytics) {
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
            pageUpdates?.disconnect();
            connected = false;
            subscription++;
            panelGeneration++;
            panelRequest?.abort();
            panelRequest = null;
            if (status) status.textContent = 'Reconnecting…';
            if (panelStatus) panelStatus.textContent = 'Reconnecting…';
        }
    });

    function leaveWorkspace() {
        pageUpdates?.disconnect();
        panelRequest?.abort();
        campaignNavigationRequest?.abort();
        document.getElementById('workspace-main')?.replaceChildren();
        echo.disconnect();
        const directory = document.querySelector('[data-workspace-directory]')?.dataset.workspaceDirectory;
        if (directory) location.replace(directory);
        else location.reload();
    }

    echo.private(context.dataset.channel)
        .listen('.workspace.revoked', event => {
            if (String(event.workspace) !== String(context.dataset.workspace || context.dataset.liveWorkspace)) return;
            leaveWorkspace();
        })
        .listen('.workspace.activity', (snapshot) => {
            updateNotifications();
            pageUpdates?.update(Number(snapshot.revision));
            apply(snapshot);
            if (panel && Number(snapshot.revision) > requestedPanelRevision) {
                requestedPanelRevision = Number(snapshot.revision);
                refreshPanel();
            }
        })
        .subscribed(async () => {
            if (subscription) updateNotifications();
            const generation = ++subscription;
            connected = true;
            pageUpdates?.connect();
            refreshPanel(true, generation === 1);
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
        .error(error => {
            if ([401,403].includes(Number(error?.status))) {
                leaveWorkspace();
                return;
            }
            if (status) status.textContent = 'Subscription unavailable. Reload to reconnect.';
            if (panelStatus) panelStatus.textContent = 'Subscription unavailable. Reload to reconnect.';
        });
}
