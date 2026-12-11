(() => {
    'use strict';
    const main = document.querySelector('#workspace-main');
    if (!main) return;

    const visibleRows = 5;
    const observed = new Map();
    const gridSettings = new Map();
    let lastOpenAction = null;

    function prepareGrid(table, index) {
        const headers = table.tHead?.rows[0];
        if (!headers || !table.tBodies.length || table.closest('form, [aria-hidden=true], .sr-only')) return;
        if ([...headers.cells].some(cell => cell.colSpan !== 1 || cell.rowSpan !== 1)) return;
        const key = location.pathname + ':' + index + ':' + headers.textContent.trim();
        let filters = table.tHead.querySelector('.wb-column-filters');
        if (!gridSettings.has(key)) gridSettings.set(key, { columns: [], search: '', hidden: new Set() });
        const state = gridSettings.get(key);
        const values = state.columns;
        const panel = table.parentElement;
        let toolbar = panel.previousElementSibling;
        if (!toolbar?.classList.contains('wb-grid-tools')) {
            toolbar = document.createElement('div');
            toolbar.className = 'wb-grid-tools';
            toolbar.innerHTML = '<label class="wb-grid-search"><i class="fas fa-search" aria-hidden="true"></i><input type="search" aria-label="Search rows on this page" placeholder="Search this page"></label>';
            panel.before(toolbar);
            const search = toolbar.querySelector('input');
            search.value = state.search;
            search.addEventListener('input', () => {
                state.search = search.value;
                apply();
            });
            const view = document.createElement('details');
            view.className = 'wb-view';
            view.innerHTML = '<summary><i class="fas fa-columns" aria-hidden="true"></i> View</summary><div class="wb-view-options"></div>';
            const options = view.lastElementChild;
            [...headers.cells].forEach((header, i) => {
                const name = header.textContent.trim();
                if (i === 0 || !name || /^(actions?|select)$/i.test(name) || header.querySelector('input, button')) return;
                const label = document.createElement('label');
                const input = document.createElement('input');
                input.type = 'checkbox';
                input.checked = !state.hidden.has(i);
                input.addEventListener('change', () => {
                    if (input.checked) state.hidden.delete(i);
                    else state.hidden.add(i);
                    apply();
                });
                label.append(input, name);
                options.append(label);
            });
            if (options.childElementCount) toolbar.append(view);
        }
        function apply() {
            const query = state.search.trim().toLocaleLowerCase();
            for (const row of table.rows) {
                for (const cell of row.cells) {
                    cell.classList.toggle('wb-column-hidden', cell.colSpan === 1 && state.hidden.has(cell.cellIndex));
                }
            }
            for (const body of table.tBodies) {
                body.querySelector('[data-column-empty]')?.remove();
                const rows = [...body.rows];
                for (const row of rows) {
                    row.classList.toggle('wb-row-filtered', (query && ![...row.cells].some(cell => cell.textContent.toLocaleLowerCase().includes(query))) || values.some((text, i) =>
                        text && !(row.cells[i]?.textContent || '').toLocaleLowerCase().includes(text)));
                }
                if ((query || values.some(Boolean)) && rows.every(row => row.classList.contains('wb-row-filtered'))) {
                    const empty = body.insertRow();
                    empty.dataset.columnEmpty = '';
                    const cell = empty.insertCell();
                    cell.colSpan = headers.cells.length;
                    cell.textContent = 'No matching rows on this page. ';
                    const clear = document.createElement('button');
                    clear.type = 'button';
                    clear.className = 'btn btn-sm btn-light';
                    clear.textContent = query ? 'Clear search and filters' : 'Clear column filters';
                    clear.onclick = event => {
                        event.stopPropagation();
                        values.length = 0;
                        state.search = '';
                        toolbar.querySelector('input[type=search]').value = '';
                        for (const input of filters.querySelectorAll('input')) input.value = '';
                        apply();
                    };
                    cell.append(clear);
                }
            }
        }
        if (!filters) {
            filters = table.tHead.insertRow();
            filters.className = 'wb-column-filters';
            [...headers.cells].forEach((header, i) => {
                const cell = document.createElement('td');
                filters.append(cell);
                const label = header.textContent.trim();
                if (!label || /^(actions?|select)$/i.test(label) || header.querySelector('input,button')) return;
                const input = document.createElement('input');
                input.type = 'search';
                input.setAttribute('aria-label', 'Filter ' + label + ' on this page');
                input.title = input.getAttribute('aria-label');
                input.value = values[i] || '';
                input.addEventListener('input', () => {
                    values[i] = input.value.trim().toLocaleLowerCase();
                    apply();
                });
                cell.append(input);
            });
        }
        apply();
    }

    function positionRowMenu(menu) {
        const button = menu.previousElementSibling;
        const rect = button.getBoundingClientRect();
        const panel = button.closest('.wb-records').getBoundingClientRect();
        if (menu.matches(':popover-open') && (rect.bottom <= Math.max(0, panel.top) ||
            rect.top >= Math.min(window.innerHeight, panel.bottom) || rect.right <= panel.left || rect.left >= panel.right)) {
            menu.hidePopover();
            return;
        }
        const below = window.innerHeight - rect.bottom;
        menu.style.right = Math.max(8, Math.min(window.innerWidth - 180, window.innerWidth - rect.right)) + 'px';
        menu.style.top = below >= rect.top ? rect.bottom + 4 + 'px' : 'auto';
        menu.style.bottom = below < rect.top ? window.innerHeight - rect.top + 4 + 'px' : 'auto';
        menu.style.maxHeight = Math.max(60, Math.max(rect.top, below) - 12) + 'px';
    }

    function prepareRowMenus(table) {
        if (!HTMLElement.prototype.showPopover) return;
        for (const trigger of table.querySelectorAll('td .dropdown > [data-toggle="dropdown"]')) {
            const menu = trigger.parentElement.querySelector(':scope > .dropdown-menu');
            if (!menu) continue;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'wb-row-actions';
            button.id = trigger.id;
            const identity = trigger.closest('tr').querySelector('.campaign-name-link, th[scope=row], td a, td');
            button.setAttribute('aria-label', trigger.getAttribute('aria-label') || 'Actions for ' + (identity?.textContent.trim() || 'record'));
            button.setAttribute('aria-expanded', 'false');
            button.innerHTML = '<i class="fas fa-ellipsis-h" aria-hidden="true"></i>';
            trigger.replaceWith(button);
            menu.popover = 'auto';
            button.popoverTargetElement = menu;
            menu.addEventListener('beforetoggle', event => {
                const open = event.newState === 'open';
                button.setAttribute('aria-expanded', String(open));
                if (open) {
                    lastOpenAction = button.id || null;
                    positionRowMenu(menu);
                } else if (button.isConnected && lastOpenAction === button.id) {
                    lastOpenAction = null;
                }
            });
            if (button.id && lastOpenAction === button.id) menu.showPopover();
        }
    }

    function prepareTable(table) {
        const panel = table.parentElement;
        panel.classList.add('wb-records');
        if (!panel.hasAttribute('aria-label') && !panel.hasAttribute('aria-labelledby')) {
            const title = panel.closest('.card')?.querySelector('.card-header')?.textContent.trim()
                || document.querySelector('.wb-header h1')?.textContent.trim();
            panel.setAttribute('aria-label', title || 'Records');
        }
        for (const empty of table.querySelectorAll('.empty-table-text')) {
            if (empty.querySelector('a, button, .sr-only')) continue;
            const message = document.createElement('span');
            message.className = 'sr-only';
            message.textContent = empty.textContent.trim();
            const dash = document.createElement('span');
            dash.setAttribute('aria-hidden', 'true');
            dash.textContent = '—';
            empty.replaceChildren(dash, message);
        }
        for (const cell of table.querySelectorAll('tbody td')) {
            if (!cell.children.length && !cell.textContent.trim()) {
                cell.textContent = '—';
                cell.setAttribute('aria-label', 'Not available');
            }
        }
    }

    function watch(panel) {
        panel.setAttribute('role', 'region');
        panel.tabIndex = 0;
        if (panel.classList.contains('wb-records-gallery') || observed.has(panel)) return;

        const table = panel.querySelector(':scope > table');
        const rows = table?.tBodies[0]?.rows || panel.children;
        function fitRows() {
            if (!panel.isConnected) return;
            const last = Array.from(rows).filter(row => !row.classList.contains('wb-row-filtered'))[visibleRows - 1];
            const start = table || rows[0];
            if (!start?.getClientRects().length) return;
            if (last) {
                const panelStyle = getComputedStyle(panel);
                const borders = parseFloat(panelStyle.borderTopWidth) + parseFloat(panelStyle.borderBottomWidth);
                const height = Math.ceil(last.getBoundingClientRect().bottom - start.getBoundingClientRect().top + borders);
                panel.style.setProperty('--wb-record-limit', height + 'px');
            } else {
                panel.style.setProperty('--wb-record-limit', '60svh');
            }
            if (table?.tHead) panel.style.setProperty('--wb-header-height', table.tHead.offsetHeight + 'px');
        }
        fitRows();
        const observer = window.ResizeObserver ? new ResizeObserver(fitRows) : null;
        if (table) observer?.observe(table);
        else for (const row of Array.from(rows).slice(0, visibleRows)) observer?.observe(row);
        observed.set(panel, observer);
    }

    function refresh() {
        for (const [panel, observer] of observed) {
            if (panel.isConnected) continue;
            observer?.disconnect();
            observed.delete(panel);
        }
        // SendPortal supplies several record lists from its installed Blade package.
        // Detail tables (one entity, no column headings) keep their normal layout.
        for (const table of main.querySelectorAll('.card-table > table:has(> thead)')) prepareTable(table);
        const tables = [...main.querySelectorAll('table:has(> thead)')].filter(table =>
            !table.closest('.sr-only, [aria-hidden=true], [data-dashboard], #analytics-content, form, [data-form-frame]') && table.getClientRects().length);
        for (const [index, table] of tables.entries()) {
            if (!table.parentElement.classList.contains('wb-records')) {
                const panel = document.createElement('div');
                panel.className = 'wb-records';
                table.before(panel);
                panel.append(table);
            }
            prepareGrid(table, index);
            prepareRowMenus(table);
        }
        if (tables.length && !main.querySelector('.wb-filter-menu')) {
            const toggle = document.createElement('details');
            toggle.className = 'wb-filter-menu wb-grid-toggle';
            toggle.innerHTML = '<summary><i class="fas fa-filter" aria-hidden="true"></i> Filters</summary>';
            const panel = tables[0].parentElement;
            const toolbar = panel.previousElementSibling;
            (toolbar?.classList.contains('wb-grid-tools') ? toolbar : panel).before(toggle);
        }
        if (lastOpenAction && !document.getElementById(lastOpenAction)) lastOpenAction = null;
        for (const panel of main.querySelectorAll('.wb-records')) watch(panel);
    }

    function positionOpenMenus() {
        for (const menu of main.querySelectorAll('.dropdown-menu[popover]')) {
            if (menu.matches(':popover-open')) positionRowMenu(menu);
        }
    }
    document.addEventListener('scroll', positionOpenMenus, true);
    window.addEventListener('resize', positionOpenMenus);

    document.addEventListener('click', event => {
        for (const view of main.querySelectorAll('.wb-view[open]')) {
            if (!view.contains(event.target)) view.open = false;
        }
    });
    main.addEventListener('keydown', event => {
        const view = event.target.closest('.wb-view[open]');
        if (event.key === 'Escape' && view) {
            view.open = false;
            view.querySelector('summary').focus();
        }
    });

    refresh();
    document.addEventListener('workspace:overview-updated', () => queueMicrotask(refresh));
    document.addEventListener('workspace:records-updated', refresh);
})();
