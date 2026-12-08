(() => {
    'use strict';
    const shell = document.querySelector('[data-workbench]');
    if (!shell) return;
    document.body.classList.add('mail-workbench');
    const root = document.documentElement;
    const nav = shell.querySelector('.mail-sidebar');
    const page = shell.querySelector('.wb-page');
    const toggle = shell.querySelector('#wb-nav-toggle');
    const close = shell.querySelector('.wb-drawer-close');
    const backdrop = shell.querySelector('.wb-backdrop');
    const appearance = shell.querySelector('[data-workbench-appearance]');
    const mobile = matchMedia('(max-width:52rem)');
    const key = 'sendportal:sidebar';
    let compact = false;
    try { compact = localStorage.getItem(key) === 'compact'; } catch {}
    function render(open = false) {
        open = mobile.matches && open;
        root.dataset.nav = compact ? 'compact' : 'expanded';
        shell.dataset.drawer = open ? 'open' : 'closed';
        toggle.setAttribute('aria-expanded', String(mobile.matches ? open : !compact));
        const label = mobile.matches ? 'Open navigation' : (compact ? 'Expand sidebar' : 'Collapse sidebar');
        toggle.setAttribute('aria-label', label);
        toggle.title = label;
        nav.inert = mobile.matches && !open;
        page.inert = open;
        if (appearance) appearance.inert = open;
        backdrop.hidden = !open;
        document.body.classList.toggle('wb-drawer-open', open);
        if (open) close.focus();
    }
    function dismiss() {
        render(false);
        toggle.focus();
    }
    toggle.addEventListener('click', () => {
        if (mobile.matches) return render(true);
        compact = !compact;
        try { localStorage.setItem(key, compact ? 'compact' : 'expanded'); } catch {}
        render();
    });
    close.addEventListener('click', dismiss);
    backdrop.addEventListener('click', dismiss);
    mobile.addEventListener('change', () => render());
    document.addEventListener('click', e => {
        for (const menu of shell.querySelectorAll('details.wb-menu[open]')) {
            if (!menu.contains(e.target)) menu.open = false;
        }
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            const menu = shell.querySelector('.wb-menu[open]');
            if (menu) { menu.open = false; menu.querySelector('summary').focus(); }
            else if (shell.dataset.drawer === 'open') dismiss();
        }
        if (e.key !== 'Tab' || shell.dataset.drawer !== 'open') return;
        const items = [...nav.querySelectorAll('a[href],button,summary')].filter(el => el.getClientRects().length);
        if (e.shiftKey && document.activeElement === items[0]) { e.preventDefault(); items.at(-1)?.focus(); }
        if (!e.shiftKey && document.activeElement === items.at(-1)) { e.preventDefault(); items[0]?.focus(); }
    });
    render();
})();
