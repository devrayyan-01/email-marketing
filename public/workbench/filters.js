(() => {
    'use strict';
    const main = document.querySelector('#workspace-main');
    if (!main) return;
    const timers = new WeakMap();
    const searches = new WeakMap();
    const stateKey = 'workbench:pending-filter';
    main.addEventListener('change', event => {
        if (event.target.matches('[data-auto-status]')) event.target.form.requestSubmit();
    });
    const recipientSearch = document.querySelector('[data-recipient-search]');
    recipientSearch?.addEventListener('input', () => {
        clearTimeout(timers.get(recipientSearch));
        searches.get(recipientSearch)?.abort();
        const options = recipientSearch.list;
        options.replaceChildren();
        if (!recipientSearch.value.trim()) return;
        const controller = new AbortController();
        searches.set(recipientSearch,controller);
        timers.set(recipientSearch,setTimeout(async () => {
            const url = new URL(recipientSearch.dataset.recipientSearch);
            url.searchParams.set('q',recipientSearch.value.trim());
            try {
                const result = await fetch(url,{signal:controller.signal});
                if (!result.ok) return;
                const {addresses} = await result.json();
                if (!controller.signal.aborted) options.replaceChildren(...addresses.map(value => new Option(value,value)));
            } catch { /* The search form can still be submitted. */ }
        },180));
    });

    function menuBefore(element) {
        const menu = document.createElement('details');
        menu.className = 'wb-filter-menu wb-menu';
        const trigger = document.createElement('summary');
        trigger.innerHTML = '<i class="fas fa-filter" aria-hidden="true"></i> Filters';
        menu.append(trigger);
        element.before(menu);
        return menu;
    }

    function prepare(scope = main) {
        for (const form of scope.querySelectorAll('form')) {
            if (form.method !== 'get' || form.hasAttribute('data-standalone-search') || form.closest('.wb-filter-menu, [data-dashboard], dialog') ||
                !form.querySelector('[name=q],[name=search],[name=status],[name=type],[name=tag_id],input[name=name]')) continue;
            const menu = menuBefore(form);
            form.classList.add('wb-filter-body');
            form.dataset.autoFilter = '';
            menu.append(form);
            for (const button of form.querySelectorAll('button[type=submit],input[type=submit]')) button.hidden = true;
            for (const field of form.querySelectorAll('input:not([type=hidden]),select')) {
                if (!field.labels?.length && !field.hasAttribute('aria-label')) {
                    field.setAttribute('aria-label', field.placeholder || field.name.replaceAll('_',' '));
                }
            }
        }
        for (const nav of scope.querySelectorAll('nav.wb-filters:not(.wb-filter-menu nav)')) menuBefore(nav).append(nav);
    }

    function submit(form, field) {
        clearTimeout(timers.get(form));
        if (!form.isConnected) return;
        if (!form.matches('.campaign-filters')) {
            const url = new URL(form.action);
            url.search = new URLSearchParams(new FormData(form)).toString();
            try { sessionStorage.setItem(stateKey, JSON.stringify({url:url.href, field:field.name})); } catch {}
        }
        form.requestSubmit();
    }

    async function choices(menu, page = 1) {
        const field = menu.querySelector('input');
        const options = menu.querySelector('.wb-filter-options');
        searches.get(menu)?.abort();
        const controller = new AbortController();
        searches.set(menu, controller);
        const url = new URL(menu.dataset.recordPicker);
        url.searchParams.set('q', field.value.trim());
        url.searchParams.set('page', page);
        options.setAttribute('aria-busy', 'true');
        try {
            const res = await fetch(url, {headers: {Accept:'application/json'}, signal:controller.signal});
            if (!res.ok) throw new Error();
            const result = await res.json();
            if (controller.signal.aborted) return;
            options.replaceChildren();
            for (const item of result.items) {
                const link = document.createElement('a');
                link.href = item.url;
                link.className = 'wb-filter-choice';
                link.textContent = item.label;
                if (link.pathname === location.pathname) link.setAttribute('aria-current','page');
                options.append(link);
            }
            if (!result.items.length) options.textContent = 'No matching records.';
            if (page > 1 || result.more) {
                const pages = document.createElement('div');
                for (const [label, target, enabled] of [['Previous', page - 1, page > 1], ['Next', page + 1, result.more]]) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'btn btn-light btn-sm';
                    button.textContent = label;
                    button.disabled = !enabled;
                    button.onclick = () => choices(menu, target);
                    pages.append(button);
                }
                options.append(pages);
            }
        } catch {
            if (!controller.signal.aborted) {
                const retry = document.createElement('button');
                retry.type = 'button';
                retry.textContent = 'Retry';
                retry.onclick = () => choices(menu, page);
                options.replaceChildren(retry);
            }
        } finally {
            if (!controller.signal.aborted) options.removeAttribute('aria-busy');
        }
    }

    main.addEventListener('toggle', event => {
        const menu = event.target;
        if (menu.matches('[data-record-picker]') && menu.open) choices(menu);
    }, true);
    main.addEventListener('input', event => {
        const field = event.target;
        if (!field.matches('input[type=search],input[type=text],input:not([type])') || event.isComposing) return;
        const picker = field.closest('[data-record-picker]');
        const form = field.closest('[data-auto-filter]');
        if (!picker && !form) return;
        clearTimeout(timers.get(picker || form));
        if (picker) searches.get(picker)?.abort();
        timers.set(picker || form, setTimeout(() => picker ? choices(picker) : submit(form, field), 350));
    });
    main.addEventListener('change', event => {
        const field = event.target;
        if (field.matches('select,input[type=date],input[type=checkbox]') && field.closest('[data-auto-filter]')) submit(field.form, field);
    });
    main.addEventListener('submit', event => clearTimeout(timers.get(event.target)), true);
    prepare();
    try {
        const saved = JSON.parse(sessionStorage.getItem(stateKey));
        sessionStorage.removeItem(stateKey);
        if (saved?.url === location.href) {
            const field = [...main.querySelectorAll('[data-auto-filter] [name]')].find(el => el.name === saved.field);
            if (field) {
                field.closest('details').open = true;
                field.focus({preventScroll:true});
                if (field.setSelectionRange && /^(text|search)$/.test(field.type)) field.setSelectionRange(field.value.length, field.value.length);
            }
        }
    } catch {}
    document.addEventListener('workspace:prepare-snapshot', event => prepare(event.detail));
    document.addEventListener('workspace:records-updated', () => prepare());
})();
