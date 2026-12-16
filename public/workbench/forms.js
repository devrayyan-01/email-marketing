// The frame runs the original Laravel form, including its validation, upload and editor scripts.
(() => {
    'use strict';
    const root = document.documentElement;
    if (root.hasAttribute('data-form-frame')) {
        parent.workbenchForms.attach(window);
        return;
    }

    const dialog = document.getElementById('wb-form-dialog');
    if (!dialog?.showModal) return;
    root.dataset.formDialogs = '';
    const heading = dialog.querySelector('h2');
    const body = dialog.querySelector('.wb-form-body');
    const closeButton = dialog.querySelector('.wb-form-close');
    const backButton = dialog.querySelector('.wb-form-back');
    const previous = [];
    let current;
    const status = document.querySelector('.wb-form-status');
    const routes = JSON.parse(document.getElementById('wb-form-routes').textContent);
    let task;
    let frame;
    let trigger;
    let observer;
    let dirty = false;
    let submitted = false;
    let saved = false;
    let fields = [];
    let noticeTimer;

    function routeFor(url) {
        const parts = url.pathname.split('/');
        for (const [path, title, size] of routes) {
            const pattern = path.split('/');
            if (parts.length === pattern.length && pattern.every((part, i) =>
                part === '__record__' ? /^\d+$/.test(parts[i]) : part === parts[i])) return {title, size};
        }
        return null;
    }
    function actionFor(link, url) {
        if (url.origin !== location.origin) return null;
        const section = url.hash.slice(1);
        const title = link.dataset.formTitle;
        if (section && title) return {title, section, size:link.dataset.formSize || 'compact'};
        return routeFor(url);
    }
    function setTask(action) {
        task = action;
        heading.textContent = action.title;
        dialog.dataset.size = action.size;
        frame.title = action.title;
    }
    function canDiscard() {
        return !dirty || window.confirm('Discard your unsaved changes?');
    }
    function close() {
        if (canDiscard()) dialog.close();
    }
    function back() {
        if (!previous.length) return close();
        if (!canDiscard()) return;
        const entry = previous.pop();
        current = null;
        fields = [];
        dirty = false;
        backButton.disabled = true;
        body.setAttribute('aria-busy', 'true');
        setTask(entry.task);
        frame.contentWindow.location.replace(entry.href);
    }
    function open(link, url, action) {
        current = null;
        previous.length = 0;
        backButton.disabled = false;
        trigger = link;
        fields = [];
        status.hidden = true;
        if (document.querySelector('[data-workbench][data-drawer=open]')) {
            document.querySelector('.wb-drawer-close').click();
            trigger = document.querySelector('.wb-mobile-toggle');
        }
        dirty = submitted = saved = false;
        frame = document.createElement('iframe');
        frame.dataset.workbenchFormFrame = '';
        frame.style.colorScheme = getComputedStyle(root).colorScheme;
        setTask({...action, path:url.pathname});
        body.setAttribute('aria-busy', 'true');
        frame.addEventListener('load', () => body.setAttribute('aria-busy', 'false'));
        frame.src = url.href;
        body.replaceChildren(frame);
        dialog.showModal();
    }
    function plainClick(event, link) {
        return link && !event.defaultPrevented && !event.button && !event.ctrlKey && !event.metaKey &&
            !event.shiftKey && !event.altKey && !link.target && !link.hasAttribute('download');
    }
    document.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (!plainClick(event, link)) return;
        const url = new URL(link.getAttribute('href'), link.baseURI);
        const action = actionFor(link, url);
        if (!action) return;
        event.preventDefault();
        event.stopPropagation();
        open(link, url, action);
    }, true);
    backButton.addEventListener('click', back);
    closeButton.addEventListener('click', close);
    dialog.addEventListener('cancel', event => { event.preventDefault(); close(); });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const box = dialog.getBoundingClientRect();
        if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) close();
    });
    dialog.addEventListener('close', () => {
        observer?.disconnect();
        fields = [];
        body.replaceChildren();
        if (!trigger?.isConnected && trigger?.href) {
            trigger = [...document.links].find(link => link.href === trigger.href && link.getClientRects().length);
        }
        (trigger || document.getElementById('workspace-main')).focus({preventScroll:true});
        if (saved) document.dispatchEvent(new Event('workspace:form-saved'));
    });

    function attach(child) {
        if (!dialog.open || child !== frame.contentWindow) return;
        const doc = child.document;
        if (root.dataset.theme) doc.documentElement.dataset.theme = root.dataset.theme;
        const main = doc.getElementById('workspace-main');
        if (!main) return;
        const url = new URL(child.location.href);
        const parentMain = document.getElementById('workspace-main');
        if (main.dataset.liveWorkspace !== parentMain.dataset.liveWorkspace ||
            main.dataset.liveUser !== parentMain.dataset.liveUser) {
            location.reload();
            return;
        }
        // The parent stays subscribed. Its live list can change while the form is being edited.
        main.removeAttribute('data-live-workspace');
        const section = task.section && task.path === url.pathname && doc.getElementById(task.section);
        const alerts = [...main.querySelectorAll('.alert')];
        const invalid = main.matches('[data-form-errors]') || !!main.querySelector('.alert-danger,.is-invalid');
        const issuedToken = main.querySelector('[data-issued-token]');
        if (submitted && !invalid) saved = true;
        if (saved && main.querySelector('[data-open-created-sequence]')) {
            location.assign(url.href);
            return;
        }
        const route = routeFor(url);
        if (issuedToken && submitted) {
            previous.length = 0;
            setTask({title:'New API token', size:'compact'});
            main.replaceChildren(issuedToken);
        } else if (section && (!submitted || invalid)) {
            if (section.tagName === 'DETAILS') section.open = true;
            main.replaceChildren(...alerts.filter(alert => !section.contains(alert)), section);
            if (invalid) {
                for (const field of fields) {
                    const input = section.querySelectorAll('input,textarea,select')[field.index];
                    if (input?.name !== field.name || input.type !== field.type) continue;
                    if (input.type === 'checkbox' || input.type === 'radio') input.checked = field.checked;
                    else if (input.multiple) [...input.options].forEach(option => { option.selected = field.values.includes(option.value); });
                    else input.value = field.value;
                }
            }
        } else if (route) {
            // Remember only known form GETs. Never replay a submit or leave the parent page.
            if (current && !invalid && current.href !== url.href) {
                if (!submitted && current.task.path !== url.pathname) previous.push(current);
                else if (main.querySelector('[data-form-return]')) {
                    // After creating a draft, reopen the saved record instead of another blank form.
                    const target = new URL(main.querySelector('[data-form-return]').dataset.formReturn, url);
                    const edit = target.origin === location.origin && routeFor(target);
                    if (edit) previous.push({href:target.href, task:{...edit, path:target.pathname}});
                }
            }
            setTask({...route, path:url.pathname});
        } else if (!invalid && submitted) {
            const notice = main.querySelector('.alert-success p:last-child,.alert-warning')?.textContent.trim();
            status.textContent = notice || 'Changes saved.';
            status.hidden = false;
            clearTimeout(noticeTimer);
            noticeTimer = setTimeout(() => { status.hidden = true; }, 6500);
            dialog.close();
            return;
        } else if (!invalid && !section) {
            // Deliberate navigation from a form to an ordinary record or list.
            location.assign(url.href);
            return;
        }
        current = issuedToken ? null : {href:url.href, task};
        backButton.disabled = false;
        doc.documentElement.dataset.formLayout = dialog.dataset.size;
        dirty = !!invalid;
        submitted = false;
        const markDirty = event => {
            if ((event.target.form && !event.target.form.matches('[data-preview-options]')) || event.target.isContentEditable || event.type === 'workspace:design-edited') dirty = true;
        };
        for (const type of ['input','change','workspace:design-edited']) doc.addEventListener(type, markDirty);
        doc.addEventListener('submit', event => {
            if (event.defaultPrevented || event.target.method.toLowerCase() === 'get') return;
            submitted = true;
            backButton.disabled = true;
            if (section) {
                // Some legacy inline forms have no old-input binding on validation failure.
                fields = [...section.querySelectorAll('input,textarea,select')].flatMap((input, index) => {
                    if (!input.name || ['hidden','file','password','submit'].includes(input.type)) return [];
                    return [{index, name:input.name, type:input.type, checked:input.checked, value:input.value,
                        values:input.multiple ? [...input.selectedOptions].map(option => option.value) : []}];
                });
            }
        });
        doc.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !event.defaultPrevented && !doc.querySelector('.modal.show,.dropdown-menu.show,.gjs-mdl-container:not([style*="display: none"])')) {
                event.preventDefault();
                close();
            }
        });
        doc.addEventListener('click', event => {
            const link = event.target.closest('a[href]');
            if (!plainClick(event, link) || !link.getAttribute('href') || link.getAttribute('href').startsWith('#')) return;
            const destination = new URL(link.href);
            if (destination.origin === location.origin && (destination.pathname === location.pathname ||
                /^(cancel|back)$/i.test(link.textContent.trim()))) {
                event.preventDefault();
                close();
                return;
            }
            if (!canDiscard()) { event.preventDefault(); return; }
            dirty = false;
        });
        observer?.disconnect();
        const header = heading.parentElement;
        const resize = () => {
            doc.documentElement.style.setProperty('--form-gutter', getComputedStyle(header).paddingInlineStart);
            frame.style.height = dialog.dataset.size === 'canvas' ? '88dvh' : Math.ceil(main.getBoundingClientRect().height + 2) + 'px';
        };
        observer = new ResizeObserver(resize);
        observer.observe(main);
        observer.observe(header);
        resize();
        body.setAttribute('aria-busy', 'false');
    }
    window.workbenchForms = {attach};
})();
