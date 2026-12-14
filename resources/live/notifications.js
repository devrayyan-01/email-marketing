// Share the existing private workspace subscription, including reconnects.
export function notificationBar() {
    const bell = document.querySelector('.wb-bell');
    if (!bell || document.documentElement.hasAttribute('data-form-frame')) return () => {};
    const panel = bell.querySelector('.wb-popover');
    const trigger = bell.querySelector('summary');
    const badge = trigger.querySelector('.wb-bell-count');
    const user = document.getElementById('workspace-main').dataset.liveUser;
    let timer, pending;

    async function refresh() {
        pending?.abort();
        const request = pending = new AbortController();
        try {
            const response = await fetch(bell.dataset.recent, {cache:'no-store', signal:request.signal});
            if (!response.ok || response.redirected) {
                if ([401,403].includes(response.status) || response.redirected) location.reload();
                return;
            }
            const fragment = document.createElement('template');
            fragment.innerHTML = await response.text();
            if (request.signal.aborted) return;
            const data = fragment.content.querySelector('[data-unread]')?.dataset;
            if (!data || data.user !== user) return;
            badge.textContent = data.unread;
            badge.hidden = data.unread === '0';
            trigger.setAttribute('aria-label', badge.hidden ? 'Notifications' : 'Notifications, '+data.unread+' unread');
            const active = panel.contains(document.activeElement) && document.activeElement;
            panel.replaceChildren(fragment.content);
            if (active) {
                const replacement = [...panel.querySelectorAll('button[data-event]')].find(el => el.dataset.event === active.dataset.event);
                (replacement || trigger).focus({preventScroll:true});
            }
        } catch { /* The full inbox link remains available when the connection drops. */ }
    }

    function schedule() {
        if (timer) return;
        timer = setTimeout(() => { timer = null; refresh(); }, 500);
    }

    bell.addEventListener('toggle', () => { if (bell.open) schedule(); });
    window.addEventListener('pageshow', event => { if (event.persisted) schedule(); });
    panel.addEventListener('submit', async event => {
        const form = event.target;
        if (!form.matches('[data-read-all]') || document.querySelector('.wb-notices')) return;
        event.preventDefault();
        const button = form.querySelector('button');
        button.disabled = true;
        try {
            const result = await fetch(form.action, {method:'POST', body:new FormData(form), headers:{Accept:'application/json'}});
            if (result.status !== 204) throw new Error();
            await refresh();
        } catch {
            button.textContent = 'Retry mark all as read';
        } finally {
            button.disabled = false;
        }
    });
    refresh();
    return schedule;
}
