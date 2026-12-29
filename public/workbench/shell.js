(() => {
    'use strict';
    const shell = document.querySelector('[data-workbench]');
    if (!shell) return;
    const root = document.documentElement;
    const nav = shell.querySelector('.mail-sidebar');
    const secondary = shell.querySelector('#workspace-secondary-navigation');
    const mainNav = shell.querySelector('.mail-sidebar-nav');
    const headerBack = shell.querySelector('.wb-header-back');
    const sectionOpen = shell.querySelector('.wb-section-open');
    const sectionCurrent = secondary?.querySelector('[aria-current=page]');
    const sectionParent = sectionCurrent?.closest('details')?.parentElement.querySelector(':scope > a');
    if (sectionParent) headerBack.dataset.parentUrl = sectionParent.href;
    const secondaryClose = shell.querySelector('.wb-secondary-close');
    const page = shell.querySelector('.wb-page');
    const toggle = shell.querySelector('#wb-nav-toggle');
    const mobileToggle = shell.querySelector('.wb-mobile-toggle');
    const close = shell.querySelector('.wb-drawer-close');
    const backdrop = shell.querySelector('.wb-backdrop');
    const appearance = shell.querySelector('[data-workbench-appearance]');
    const mobile = matchMedia('(max-width:64rem)');
    const icons = window.jQuery(nav).find('.wb-brand, .wb-rail-toggle, .wb-nav-link, .wb-account summary');
    const key = 'sendportal:sidebar';
    const secondaryKey = 'sendportal:secondary';
    let compact = false;
    let secondaryOpen = true;
    try { compact = localStorage.getItem(key) === 'compact'; } catch {}
    try { secondaryOpen = localStorage.getItem(secondaryKey) !== 'closed'; } catch {}
    function render(open = false) {
        open = mobile.matches && open;
        root.dataset.nav = compact ? 'compact' : 'expanded';
        root.dataset.secondary = secondary && (secondaryOpen || mobile.matches) ? 'open' : 'closed';
        shell.dataset.drawer = open ? 'open' : 'closed';
        mobileToggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-expanded', String(!compact));
        const label = compact ? 'Expand sidebar' : 'Collapse sidebar';
        toggle.setAttribute('aria-label', label);
        toggle.querySelector('[data-toggle-label]').textContent = label;
        sectionOpen.hidden = !secondary || secondaryOpen || mobile.matches;
        if (secondary) secondary.inert = mobile.matches ? !open : !secondaryOpen;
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
    function setSecondary(value) {
        secondaryOpen = value;
        try { localStorage.setItem(secondaryKey, value ? 'open' : 'closed'); } catch {}
        render(shell.dataset.drawer === 'open');
    }
    page.addEventListener('click', event => {
        if (secondaryOpen || event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a[href]');
        if (link?.closest('[data-chart-destination]')) setSecondary(true);
    });
    function focusCurrentPage() {
        const current = secondary.querySelector('a[aria-current="page"]') || secondary.querySelector('a');
        for (let parent = current?.closest('details'); parent; parent = parent.parentElement.closest('details')) {
            parent.open = true;
        }
        (current || secondaryClose).focus();
    }
    sectionOpen.addEventListener('click', () => {
        setSecondary(true);
        focusCurrentPage();
    });
    secondaryClose?.addEventListener('click', () => {
        setSecondary(false);
        sectionOpen.focus();
    });
    function showMobileSection() {
        if (!secondary) { dismiss(); return; }
        render(true);
        const heading = secondary.querySelector('h2');
        heading.tabIndex = -1;
        heading.focus();
        heading.scrollIntoView({block:'nearest'});
    }
    mainNav.addEventListener('click', event => {
        const link = event.target.closest('a.wb-nav-link');
        if (!link || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        setSecondary(true);
        if (link.href === location.href) {
            event.preventDefault();
            if (mobile.matches) showMobileSection();
        } else if (mobile.matches) {
            try { sessionStorage.setItem('sendportal:open-section', link.href); } catch {}
        }
    });
    secondary?.addEventListener('click', event => {
        if (mobile.matches && event.target.closest('[data-campaign-tab]') && shell.querySelector('[data-campaigns]')) dismiss();
    });
    mobileToggle.addEventListener('click', () => {
        render(true);
        const section = mainNav.querySelector('a[aria-current="page"]');
        if (secondary && section) {
            focusCurrentPage();
        }
    });
    close.addEventListener('click', dismiss);
    backdrop.addEventListener('click', dismiss);
    function revealSection() {
        const current = mainNav.querySelector('a[aria-current="page"]');
        if (!current || mobile.matches) return;
        const bounds = mainNav.getBoundingClientRect();
        const link = current.getBoundingClientRect();
        if (link.bottom > bounds.bottom) mainNav.scrollTop += link.bottom - bounds.bottom + 6;
        else if (link.top < bounds.top) mainNav.scrollTop += link.top - bounds.top - 6;
    }
    // Reading geometry synchronously here forces layout before the table is prepared.
    const navObserver = new ResizeObserver(revealSection);
    navObserver.observe(mainNav);
    // Reading fonts.ready during parsing forces layout of every pending table.
    // ResizeObserver covers the initial size, then late font swaps can move links.
    document.fonts.addEventListener('loadingdone', () => requestAnimationFrame(revealSection));
    mobile.addEventListener('change', () => {
        render();
        revealSection();
    });
    document.addEventListener('click', e => {
        for (const menu of shell.querySelectorAll('details.wb-menu[open]')) {
            if (menu.classList.contains('wb-filter-menu') && e.target.closest('.wb-column-filters')) continue;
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
        const items = [...nav.querySelectorAll('a[href],button,summary')].filter(el => el.getClientRects().length && !el.closest('[inert]'));
        if (e.shiftKey && document.activeElement === items[0]) { e.preventDefault(); items.at(-1)?.focus(); }
        if (!e.shiftKey && document.activeElement === items.at(-1)) { e.preventDefault(); items[0]?.focus(); }
    });
    render();
    try {
        const destination = sessionStorage.getItem('sendportal:open-section');
        sessionStorage.removeItem('sendportal:open-section');
        if (mobile.matches && destination === location.href) showMobileSection();
    } catch {}

    // Only traverse entries that were rendered by the signed-in workspace.
    const navigation = window.navigation;
    function previousWorkspaceEntry() {
        if (!navigation?.currentEntry) return false;
        const previous = navigation.entries()[navigation.currentEntry.index - 1];
        return !!previous && (previous.sameDocument || previous.getState()?.workbench === true);
    }
    function updateBack() {
        if (navigation?.currentEntry && !navigation.currentEntry.getState()?.workbench) {
            navigation.updateCurrentEntry({state:{...navigation.currentEntry.getState(), workbench:true}});
        }
        headerBack.disabled = !previousWorkspaceEntry() && headerBack.dataset.parentUrl === location.href;
    }
    headerBack.addEventListener('click', () => {
        if (previousWorkspaceEntry()) history.back();
        else location.assign(headerBack.dataset.parentUrl);
    });
    navigation?.addEventListener('currententrychange', updateBack);
    window.addEventListener('pageshow', updateBack);
    updateBack();
})();
