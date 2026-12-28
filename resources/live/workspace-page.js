import {parseSnapshot} from './snapshot.js';
import morphdom from 'morphdom';

// Keep server-owned records current while preserving user-owned editor and form state.
export function liveWorkspacePage(main) {
    if (!main?.hasAttribute('data-live-workspace')) return null;

    const dirtyForms = new WeakSet();
    const widgets = '[data-live-editor], #gjs, [contenteditable=true], [wire\\:id], .select2-container, .CodeMirror, canvas';
    const rememberEdit = event => {
        if (event.target.form) dirtyForms.add(event.target.form);
    };
    main.addEventListener('input', rememberEdit);
    main.addEventListener('change', rememberEdit);
    let active = false;
    let firstConnection = true;
    let pending = null;
    let targetRevision = -1;
    let forceRefresh = false;
    let retryTimer;
    let retries = 0;

    function patch(next) {
        next.querySelectorAll('script:not([type="application/json"])').forEach(node => node.remove());
        document.dispatchEvent(new CustomEvent('workspace:prepare-snapshot', {detail:next}));
        morphdom(main, next, {
            childrenOnly: true,
            onBeforeElUpdated(current, incoming) {
                if (current.matches(widgets)) return false;
                if (current.matches('[data-record-picker][open]')) return false;
                if (current.tagName === 'FORM' && current.action === incoming.action &&
                    (dirtyForms.has(current) || current.contains(document.activeElement) ||
                    current.querySelector('#gjs, .select2-container, .CodeMirror, [contenteditable=true]'))) return false;
                if (current.tagName === 'DETAILS') incoming.open = current.open;
                // These are installed by records.js after render and determine the scroll viewport.
                if (current.classList.contains('wb-records') && current.querySelector('table')) {
                    incoming.classList.add('wb-records');
                    for (const prop of ['--wb-record-limit', '--wb-header-height', '--wb-table-space']) {
                        incoming.style.setProperty(prop, current.style.getPropertyValue(prop));
                    }
                }
                return !current.isEqualNode(incoming);
            },
            onBeforeNodeDiscarded(node) {
                if (node.matches?.('.wb-column-filters')) return false;
                return node.nodeName !== 'SCRIPT' || node.type === 'application/json';
            },
        });
        for (const selector of ['.wb-header h1', '.wb-switcher', '.wb-account-name']) {
            const current = document.querySelector(selector);
            const incoming = next.ownerDocument.querySelector(selector);
            if (!current || !incoming) continue;
            if (current.tagName === 'DETAILS') incoming.open = current.open;
            if (!current.isEqualNode(incoming)) morphdom(current, incoming);
        }
        main.dataset.liveRevision = next.dataset.liveRevision;
        document.dispatchEvent(new Event('workspace:records-updated'));
        document.dispatchEvent(new Event('workspace:page-updated'));
    }

    async function refresh(initial = false) {
        if (!active || pending || (!forceRefresh && targetRevision <= Number(main.dataset.liveRevision))) return;
        forceRefresh = false;
        const requestedRevision = targetRevision;
        const url = new URL(location.href);
        url.hash = '';
        const request = new AbortController();
        pending = request;
        try {
            const headers = {Accept: 'text/html', 'X-Workspace-Snapshot': main.dataset.liveWorkspace};
            if (initial && Number(main.dataset.liveRevision) >= 0) {
                headers['X-Initial-List'] = main.dataset.liveUser + ':' + main.dataset.liveRevision;
            }
            const response = await fetch(url, {cache: 'no-store', signal: request.signal, headers});
            if (request.signal.aborted) return;
            if (response.redirected || [401,403,404].includes(response.status)) {
                location.reload();
                return;
            }
            if (!response.ok) throw new Error('Workspace snapshot unavailable');
            if (initial && response.status === 204) {
                main.dataset.liveState = 'live';
            } else {
                const next = parseSnapshot(await response.text()).getElementById(main.id);
                if (request.signal.aborted || !active) return;
                if (!next || next.dataset.liveWorkspace !== main.dataset.liveWorkspace ||
                    next.dataset.liveUser !== main.dataset.liveUser) throw new Error('Invalid workspace snapshot');
                const revision = Number(next.dataset.liveRevision);
                if (!Number.isSafeInteger(revision) || revision < 0) throw new Error('Invalid workspace revision');
                if (revision < requestedRevision) throw new Error('Workspace snapshot is behind the notification');
                // A fresh server-rendered list already contains this revision.
                // Rebuilding it here used to close popovers during the first click.
                if (!initial || revision !== Number(main.dataset.liveRevision)) patch(next);
                main.dataset.liveState = 'live';
            }
            clearTimeout(retryTimer);
            retries = 0;
        } catch (error) {
            if (request.signal.aborted) return;
            main.dataset.liveState = 'delayed';
            // Retry a failed push-triggered request; idle pages do not issue timers or fetches.
            clearTimeout(retryTimer);
            if (retries < 3) {
                retryTimer = setTimeout(() => { forceRefresh = true; refresh(); }, 500 * 2 ** retries++);
            }
            return;
        } finally {
            if (pending === request) pending = null;
        }
        if (forceRefresh || targetRevision > Number(main.dataset.liveRevision)) refresh();
    }

    document.addEventListener('workspace:form-saved', () => {
        forceRefresh = true;
        refresh();
    });

    return {
        context: main,
        connect() {
            active = true;
            const initial = firstConnection && !forceRefresh;
            firstConnection = false;
            forceRefresh = true;
            refresh(initial);
        },
        update(revision) { targetRevision = Math.max(targetRevision, revision); refresh(); },
        disconnect() {
            active = false;
            pending?.abort();
            pending = null;
            clearTimeout(retryTimer);
            main.dataset.liveState = 'reconnecting';
        },
    };
}
