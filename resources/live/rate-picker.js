import {parseSnapshot} from './snapshot.js';
// Keep a keyboard user's search and scroll position across pushed chart updates.
export function preservePicker(current, next) {
    const picker = current.querySelector('.rate-picker[open]');
    if (picker) next.querySelector('.rate-picker')?.replaceWith(picker);
}

export function installRatePicker(panel, snapshotKey, committed) {
    let searchRequest, selectionRequest, timer;
    function setRecipient(url, email) {
        if (email) url.searchParams.set('recipient', email);
        else url.searchParams.delete('recipient');
        return url;
    }

    async function list(picker, after = '') {
        searchRequest?.abort();
        const request = new AbortController();
        searchRequest = request;
        const results = picker.querySelector('.rate-results');
        const status = picker.querySelector('[role=status]');
        const url = new URL(picker.dataset.source);
        url.searchParams.set('q', picker.querySelector('input').value);
        if (after) url.searchParams.set('after', after);
        else results.replaceChildren();
        status.textContent = 'Loading…';
        try {
            const response = await fetch(url, {headers:{Accept:'application/json'}, signal:request.signal, cache:'no-store'});
            if (!response.ok) throw new Error();
            const {addresses, next} = await response.json();
            if (request.signal.aborted || !picker.open) return;
            results.querySelector('[data-after]')?.remove();
            const selected = picker.closest('.rate-radar').dataset.recipient;
            picker.querySelector('[data-email=""]').setAttribute('aria-pressed', String(!selected));
            for (const address of addresses) {
                const button = document.createElement('button');
                button.type = 'button';
                button.dataset.email = address;
                button.textContent = address;
                button.setAttribute('aria-pressed', String(address.toLowerCase() === selected.toLowerCase()));
                results.append(button);
            }
            if (next) {
                const more = document.createElement('button');
                more.type = 'button';
                more.dataset.after = next;
                more.textContent = 'Show more';
                results.append(more);
            }
            status.textContent = results.children.length ? '' : 'No matching recipients';
        } catch (error) {
            if (!request.signal.aborted) status.textContent = 'Could not load recipients. Search again to retry.';
        }
    }

    async function select(picker, email) {
        selectionRequest?.abort();
        const request = new AbortController();
        selectionRequest = request;
        const url = setRecipient(new URL(panel.dataset[snapshotKey]), email);
        picker.querySelector('[role=status]').textContent = 'Updating…';
        try {
            const response = await fetch(url, {headers:{Accept:'text/html'}, cache:'no-store', signal:request.signal});
            if (!response.ok) throw new Error();
            const doc = parseSnapshot(await response.text());
            const next = doc.querySelector('.rate-radar');
            const current = document.querySelector('.rate-radar');
            if (request.signal.aborted || !current || !panel.isConnected) return;
            if (!next || next.dataset.recipient !== email || next.closest('[data-workspace]')?.dataset.workspace !== panel.dataset.workspace) throw new Error();
            const receivedRevision = Number(next.closest('[data-revision]')?.dataset.revision);
            panel.dataset[snapshotKey] = url.href;
            current.replaceWith(next);
            history.replaceState(history.state, '', setRecipient(new URL(location.href), email));
            document.querySelectorAll('.dashboard-period-form,.analytics-range form').forEach(form => {
                let input = form.elements.namedItem('recipient');
                if (!input) {
                    input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'recipient';
                    form.append(input);
                }
                input.value = email;
            });
            next.querySelector('summary').focus({preventScroll:true});
            committed(receivedRevision);
        } catch (error) {
            if (!request.signal.aborted) picker.querySelector('[role=status]').textContent = 'Could not update. Choose an address to retry.';
        }
    }
    document.addEventListener('toggle', event => {
        const picker = event.target;
        if (!picker.matches?.('.rate-picker') || !picker.open) return;
        picker.querySelector('input').focus({preventScroll:true});
        list(picker);
    }, true);
    document.addEventListener('input', event => {
        if (event.target.id !== 'rate-search') return;
        const picker = event.target.closest('.rate-picker');
        searchRequest?.abort();
        clearTimeout(timer);
        timer = setTimeout(() => { if (picker.open) list(picker); }, 160);
    });
    document.addEventListener('click', event => {
        const picker = document.querySelector('.rate-picker[open]');
        if (!picker) return;
        if (!picker.contains(event.target)) { picker.open = false; return; }
        const button = event.target.closest('button');
        if (button?.hasAttribute('data-email')) select(picker, button.dataset.email);
        if (button?.hasAttribute('data-after')) list(picker, button.dataset.after);
    });
    document.addEventListener('keydown', event => {
        const picker = event.target.closest('.rate-picker[open]');
        if (picker && event.key === 'Escape') {
            picker.open = false;
            picker.querySelector('summary').focus();
            event.preventDefault();
        }
    });
}
