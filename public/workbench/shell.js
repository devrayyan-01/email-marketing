(() => {
    'use strict';
    const shell = document.querySelector('[data-workbench]');
    if (!shell) return;
    document.body.classList.add('mail-workbench');
    const root = document.documentElement;
    const nav = shell.querySelector('.mail-sidebar');
    const page = shell.querySelector('.wb-page');
    const toggle = shell.querySelector('#wb-nav-toggle');
    const mobileToggle = shell.querySelector('.wb-mobile-toggle');
    const close = shell.querySelector('.wb-drawer-close');
    const backdrop = shell.querySelector('.wb-backdrop');
    const appearance = shell.querySelector('[data-workbench-appearance]');
    const mobile = matchMedia('(max-width:52rem)');
    const icons = window.jQuery(nav).find('.wb-brand, .wb-rail-toggle, .wb-nav-link, .wb-account summary');
    const key = 'sendportal:sidebar';
    let compact = false;
    try { compact = localStorage.getItem(key) === 'compact'; } catch {}
    function render(open = false) {
        open = mobile.matches && open;
        root.dataset.nav = compact ? 'compact' : 'expanded';
        shell.dataset.drawer = open ? 'open' : 'closed';
        mobileToggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-expanded', String(!compact));
        const label = compact ? 'Expand sidebar' : 'Collapse sidebar';
        toggle.setAttribute('aria-label', label);
        toggle.querySelector('[data-toggle-label]').textContent = label;
        if (compact && !mobile.matches) {
            icons.tooltip({
                title() { return this.getAttribute('aria-label'); },
                placement: 'right', container: nav, boundary: 'viewport',
                trigger: 'hover focus', animation: false, delay: 0,
            });
        } else {
            icons.tooltip('dispose');
        }
        nav.inert = mobile.matches && !open;
        page.inert = open;
        if (appearance) appearance.inert = open;
        backdrop.hidden = !open;
        document.body.classList.toggle('wb-drawer-open', open);
        if (open) close.focus();
    }
    function dismiss() {
        render(false);
        mobileToggle.focus();
    }
    toggle.addEventListener('click', () => {
        compact = !compact;
        try { localStorage.setItem(key, compact ? 'compact' : 'expanded'); } catch {}
        render();
    });
    mobileToggle.addEventListener('click', () => render(true));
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
            if (nav.querySelector('.tooltip')) icons.tooltip('hide');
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
