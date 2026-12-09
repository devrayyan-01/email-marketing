(() => {
    'use strict';
    const shell = document.querySelector('[data-workbench]');
    if (!shell) return;
    document.body.classList.add('mail-workbench');
    const root = document.documentElement;
    const nav = shell.querySelector('.mail-sidebar');
    const secondary = shell.querySelector('#workspace-secondary-navigation');
    const mainNav = shell.querySelector('.mail-sidebar-nav');
    const headerBack = shell.querySelector('.wb-header-back');
    const secondaryClose = shell.querySelector('.wb-secondary-close');
    const page = shell.querySelector('.wb-page');
    const toggle = shell.querySelector('#wb-nav-toggle');
    const mobileToggle = shell.querySelector('.wb-mobile-toggle');
    const close = shell.querySelector('.wb-drawer-close');
    const backdrop = shell.querySelector('.wb-backdrop');
    const appearance = shell.querySelector('[data-workbench-appearance]');
    const mobile = matchMedia('(max-width:52rem)');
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
        root.dataset.secondary = secondaryOpen ? 'open' : 'closed';
        shell.dataset.drawer = open ? 'open' : 'closed';
        mobileToggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-expanded', String(!compact));
        const label = compact ? 'Expand sidebar' : 'Collapse sidebar';
        toggle.setAttribute('aria-label', label);
        toggle.querySelector('[data-toggle-label]').textContent = label;
        secondary.inert = !secondaryOpen || (mobile.matches && !open);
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
    secondaryClose.addEventListener('click', () => {
        setSecondary(false);
        (mainNav.querySelector('[aria-current=page]') || mainNav.querySelector('a')).focus();
    });
    function showMobileSection() {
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
    secondary.addEventListener('click', event => {
        const link = event.target.closest('.wb-secondary-link[data-secondary-link]');
        if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target) return;
        if (link.hash && link.pathname === location.pathname && link.search === location.search) {
            const target = document.getElementById(link.hash.slice(1));
            if (target instanceof HTMLDetailsElement) target.open = true;
            if (mobile.matches) dismiss();
        }
        const campaignRoot = shell.querySelector('[data-campaigns]');
        if (!campaignRoot || !['sendportal.campaigns.index', 'sendportal.campaigns.sent'].includes(link.dataset.secondaryLink)) return;
        const tab = link.dataset.secondaryLink === 'sendportal.campaigns.sent' ? 'sent' : 'draft';
        const tabLink = campaignRoot.querySelector(`.campaign-toolbar .nav-link[data-campaign-tab="${tab}"]`);
        if (tabLink) { event.preventDefault(); tabLink.click(); if (mobile.matches) dismiss(); }
    });
    function syncFragmentLink() {
        const target = document.getElementById(location.hash.slice(1));
        if (target instanceof HTMLDetailsElement) target.open = true;
        const sectionHash = target?.dataset.sidebarSection ? '#' + target.dataset.sidebarSection : location.hash;
        for (const link of secondary.querySelectorAll('.wb-secondary-link[href*="#"]')) {
            const url = new URL(link.href);
            const active = url.pathname === location.pathname && url.hash && url.hash === sectionHash;
            if (active) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        }
    }
    window.addEventListener('hashchange', syncFragmentLink);
    syncFragmentLink();
    const campaignRoot = shell.querySelector('[data-campaigns]');
    if (campaignRoot) {
        const syncCampaign = () => {
            const tab = campaignRoot.dataset.tab;
            for (const link of secondary.querySelectorAll('.wb-secondary-link[data-secondary-link^="sendportal.campaigns."]')) {
                const active = link.dataset.secondaryLink === (tab === 'sent' ? 'sendportal.campaigns.sent' : 'sendportal.campaigns.index');
                if (active) link.setAttribute('aria-current', 'page');
                else link.removeAttribute('aria-current');
            }
        };
        new MutationObserver(syncCampaign).observe(campaignRoot, {attributes:true, attributeFilter:['data-tab']});
        syncCampaign();
    }
    mobileToggle.addEventListener('click', () => {
        render(true);
        const section = mainNav.querySelector('a[aria-current="page"]');
        if (secondaryOpen && section && (section.pathname !== location.pathname || location.hash)) {
            secondary.querySelector('a[aria-current="location"], a[aria-current="page"]')?.focus();
        }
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
