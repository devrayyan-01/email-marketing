// Shared by Create list, sequence enrollment and campaign review access.
(() => {
    const number = n => n.toLocaleString();
    function init(root) {
        const get = selector => root.querySelector(selector);
        const input = get('input[type=search]');
        const form = input.form;
        const filters = get('.wb-recipient-filters');
        const team = root.dataset.people === 'team';
        const single = root.dataset.people === 'single';
        const leadId = single && get('input[name=subscriber_id]');
        function selectLead(id) {
            if (!leadId) return;
            leadId.value = id;
            input.setCustomValidity(id ? '' : 'Select a lead from the suggestions.');
        }
        let people = [];
        const panel = get('.wb-people-panel');
        const options = get('.wb-people-options');
        const summary = get('.wb-people-summary');
        const values = get('.wb-people-values');
        const all = get('[data-all]');
        const more = get('[data-more]');
        const selected = new Map();
        const excluded = new Set();
        let results = [], total = 0, page = 1, bulk = null, pending, timer;
        const label = p => p.name || p.email;
        const checked = p => bulk ? !excluded.has(p.id) : selected.has(p.id);
        function field(name, value) {
            const node = document.createElement('input');
            node.type = 'hidden';
            node.name = name;
            node.value = value;
            values.append(node);
        }
        function sync() {
            if (single) return;
            values.replaceChildren();
            summary.replaceChildren();
            if (team) field('selection_present', 1);
            input.readOnly = !!bulk;
            get('[data-clear]').hidden = !!bulk || selected.size > 0;
            if (bulk) {
                field('all_matches', 1);
                field('match_query', bulk.query);
                excluded.forEach(id => field('except_ids[]', id));
                summary.textContent = number(bulk.count - excluded.size) + (bulk.query ? ' matching leads selected' : ' leads selected');
            } else {
                for (const p of selected.values()) field(team ? 'reviewers[]' : 'lead_ids[]', p.id);
                for (const p of [...selected.values()].slice(0, 4)) {
                    const chip = document.createElement('button');
                    chip.type = 'button';
                    chip.textContent = label(p) + ' \u00d7';
                    chip.title = p.email;
                    chip.setAttribute('aria-label', 'Remove ' + p.email);
                    chip.onclick = () => { selected.delete(p.id); sync(); draw(); };
                    summary.append(chip);
                }
                if (selected.size > 4) summary.append('+' + number(selected.size - 4));
            }
            if (bulk && selected.size) {
                selected.forEach(p => field('lead_ids[]', p.id));
                summary.append(' plus previous picks');
            }
            if (selected.size || bulk) {
                const reset = document.createElement('button');
                reset.type = 'button';
                reset.textContent = 'Clear all';
                reset.onclick = clear;
                summary.append(reset);
            }
        }
        function close() {
            clearTimeout(timer);
            pending?.abort();
            if (team) input.value = '';
            panel.hidden = true;
            input.setAttribute('aria-expanded', 'false');
        }
        function clear() {
            bulk = null;
            selected.clear();
            excluded.clear();
            input.value = '';
            selectLead('');
            sync();
            if (!panel.hidden) load();
        }
        function draw() {
            options.replaceChildren();
            all.hidden = single || !total || !!bulk;
            all.textContent = total === 1 ? 'Select' : 'Select all ' + number(total) + (input.value.trim() ? ' matches' : '');
            if (!results.length) options.textContent = team ? 'No matching teammates' : 'No matching leads';
            for (const p of results) {
                const row = document.createElement('label');
                const control = document.createElement('input');
                control.type = single ? 'radio' : 'checkbox';
                control.checked = single ? input.value === p.email : checked(p);
                control.disabled = single && !leadId && p.inactive;
                control.setAttribute('aria-label', p.email);
                const text = document.createElement('span');
                text.textContent = label(p);
                const sub = document.createElement('small');
                sub.textContent = [p.name && p.email, p.inactive && 'Unsubscribed'].filter(Boolean).join(' \u00b7 ');
                if (sub.textContent) text.append(sub);
                row.append(control, text);
                options.append(row);
                // An exact email match is already checked, so selecting it fires no change.
                control.addEventListener(single ? 'click' : 'change', () => {
                    if (single) {
                        input.value = p.email;
                        selectLead(p.id);
                        close();
                    } else {
                        if (bulk) control.checked ? excluded.delete(p.id) : excluded.add(p.id);
                        else control.checked ? selected.set(p.id, p) : selected.delete(p.id);
                        sync();
                    }
                    input.dispatchEvent(new Event('change', {bubbles:true}));
                });
            }
        }
        async function load(next = false) {
            clearTimeout(timer);
            pending?.abort();
            const request = pending = new AbortController();
            panel.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            more.hidden = all.hidden = true;
            const q = input.value.trim();
            if (!next) {
                options.textContent = 'Searching\u2026';
                page = 1;
            }
            try {
                if (team) {
                    results = people.filter(p => (p.name + ' ' + p.email).toLowerCase().includes(q.toLowerCase()));
                    total = results.length;
                } else {
                    const url = new URL(root.dataset.url);
                    url.searchParams.set('q', q);
                    url.searchParams.set('page', next ? page + 1 : 1);
                    for (const field of filters?.querySelectorAll('input:checked, select, input[type=hidden]') || []) {
                        url.searchParams.append(field.name === 'tags[]' ? 'filter_lists[]' : field.name, field.value);
                    }
                    const headers = {Accept:'application/json'};
                    if (form.elements.list_workspace) headers['X-Workspace-Snapshot'] = form.elements.list_workspace.value;
                    const response = await fetch(url, {headers, signal:request.signal});
                    if (!response.ok) throw Error();
                    const data = await response.json();
                    if (request.signal.aborted) return;
                    results = next ? results.concat(data.items) : data.items;
                    if (next) page++;
                    total = data.total;
                    more.hidden = !data.more;
                }
                draw();
                if (!next) options.scrollTop = 0;
            } catch {
                if (!request.signal.aborted) options.textContent = 'Could not load suggestions. Reopen to retry.';
            }
        }
        if (filters) {
            const count = () => {
                const n = filters.querySelectorAll('input:checked').length;
                get('[data-count]').textContent = n ? '(' + n + ')' : '';
            };
            count();
            filters.onchange = () => {
                count();
                close();
                clear();
                load();
            };
        }
        input.onfocus = () => { if (panel.hidden) load(); };
        input.onclick = () => { if (panel.hidden) load(); };
        input.oninput = () => {
            selectLead('');
            pending?.abort();
            clearTimeout(timer);
            options.textContent = 'Searching\u2026';
            more.hidden = all.hidden = true;
            timer = setTimeout(load, 180);
        };
        root.onkeydown = event => {
            if (event.key === 'Escape' && !panel.hidden) {
                event.preventDefault();
                event.stopPropagation();
                close();
            } else if (event.target === input && ['Enter','ArrowDown'].includes(event.key)) {
                event.preventDefault();
                if (panel.hidden) load();
                else options.querySelector('input:enabled')?.focus();
            }
        };
        get('.wb-people-toggle').onclick = () => {
            if (!panel.hidden) return close();
            input.focus();
            if (panel.hidden) load();
        };
        get('[data-close]').onclick = close;
        get('[data-clear]').onclick = clear;
        more.onclick = () => load(true);
        all.onclick = () => {
            if (team) results.forEach(p => selected.set(p.id, p));
            else {
                // Keep explicit picks from earlier searches, deduplicated by SQL UNION.
                selected.forEach((p, id) => {
                    if ((p.name + ' ' + p.email).toLowerCase().includes(input.value.trim().toLowerCase())) selected.delete(id);
                });
                bulk = {query:input.value.trim(), count:total};
            }
            sync();
            draw();
            input.dispatchEvent(new Event('change', {bubbles:true}));
        };
        // Closing the inline panel on pointerdown moves the next button before click.
        document.addEventListener('click', e => { if (!e.composedPath().includes(root)) close(); });
        if (team) {
            const dialog = form.closest('dialog');
            const save = form.querySelector('button[type=submit]');
            const name = dialog.querySelector('[data-review-name]');
            const error = dialog.querySelector('[role=alert]');
            const dismiss = dialog.querySelector('.wb-form-close');
            const headers = {Accept:'application/json'};
            let request;
            dismiss.onclick = () => dialog.close();
            dialog.oncancel = event => { if (save.disabled) event.preventDefault(); };
            dialog.onclose = () => { request?.abort(); close(); };
            document.addEventListener('click', async event => {
                const button = event.target.closest('[data-review-open]');
                if (!button || dialog.open) return;
                close();
                clear();
                form.hidden = true;
                error.hidden = true;
                form.elements.campaign_id.value = button.dataset.reviewOpen;
                name.textContent = 'Loading reviewers...';
                dialog.showModal();
                const controller = request = new AbortController();
                try {
                    const response = await fetch(button.dataset.options, {headers, cache:'no-store', signal:controller.signal});
                    if (!response.ok) throw new Error();
                    const data = await response.json();
                    if (controller.signal.aborted) return;
                    people = data.people;
                    name.textContent = data.name;
                    if (!people.length) {
                        error.textContent = 'There are no additional members in this workspace.';
                        error.hidden = false;
                        return;
                    }
                    const ids = new Set(data.selected);
                    people.filter(p => ids.has(p.id)).forEach(p => selected.set(p.id, p));
                    sync();
                    form.hidden = false;
                } catch {
                    if (controller.signal.aborted) return;
                    name.textContent = 'Campaign unavailable';
                    error.textContent = 'Refresh the campaign list and reopen the draft.';
                    error.hidden = false;
                }
            });
            form.onsubmit = async event => {
                event.preventDefault();
                if (save.disabled) return;
                close();
                save.disabled = dismiss.disabled = root.inert = true;
                error.hidden = true;
                try {
                    const response = await fetch(form.action, {method:'POST', headers, body:new FormData(form)});
                    if (!response.ok || !(await response.json()).saved) throw new Error();
                    dialog.close();
                    const notice = document.querySelector('.wb-form-status');
                    notice.textContent = 'Campaign reviewers updated.';
                    notice.hidden = false;
                    setTimeout(() => { notice.hidden = true; }, 3000);
                } catch {
                    error.textContent = 'Could not save the selection. Reopen the draft to check current access.';
                    error.hidden = false;
                } finally {
                    save.disabled = dismiss.disabled = root.inert = false;
                }
            };
        }
    }
    function initTags(root) {
        const field = root.querySelector('[name=labels]');
        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'form-control';
        input.placeholder = 'Add a tag';
        input.autocomplete = 'off';
        input.maxLength = 100;
        input.setAttribute('list', 'wb-tag-options');
        const chips = document.createElement('div');
        chips.className = 'wb-tags';
        field.type = 'hidden';
        field.after(input);
        root.append(chips);
        const names = new Map();
        const pairs = new Map([['qualified','unqualified'],['unqualified','qualified'],
            ['newsletter','cold outreach'],['cold outreach','newsletter']]);
        function render() {
            field.value = [...names.values()].join(', ');
            chips.replaceChildren();
            for (const [key,name] of names) {
                const chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'wb-tag';
                chip.dataset.tone = String(name.charCodeAt(0) % 6);
                chip.setAttribute('aria-label','Remove tag ' + name);
                chip.textContent = name + ' \u00d7';
                chip.onclick = () => { names.delete(key); render(); input.focus(); };
                chips.append(chip);
            }
        }
        function add(value) {
            for (const part of value.split(',')) {
                const name = part.trim();
                if (!name) continue;
                const key = name.toLowerCase();
                names.delete(pairs.get(key));
                names.set(key,name);
            }
            input.value = '';
            render();
        }
        add(field.value);
        input.onkeydown = event => {
            if (event.isComposing || !['Enter',','].includes(event.key)) return;
            event.preventDefault();
            add(input.value);
        };
        input.onchange = () => add(input.value);
        input.oninput = event => {
            if (event.inputType === 'insertReplacementText' || input.value.includes(',')) add(input.value);
        };
        field.form.addEventListener('submit', () => add(input.value));
    }
    function initEditors() {
        for (const root of document.querySelectorAll('[data-tag-editor]')) {
            if (root.querySelector('[name=labels][type=text]')) initTags(root);
        }
    }
    initEditors();
    document.addEventListener('workspace:records-updated', initEditors);
    document.querySelectorAll('[data-people]').forEach(init);
})();
