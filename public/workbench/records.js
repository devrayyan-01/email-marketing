(() => {
    'use strict';
    const main = document.querySelector('#workspace-main');
    if (!main) return;

    const visibleRows = 5;
    const observed = new Map();
    const columnValues = new Map();

    function prepareGrid(table, index) {
        const headers = table.tHead?.rows[0];
        if (!headers || !table.tBodies.length || table.closest('form, [aria-hidden=true], .sr-only')) return;
        if ([...headers.cells].some(cell => cell.colSpan !== 1 || cell.rowSpan !== 1)) return;
        const key = location.pathname + ':' + index + ':' + headers.textContent.trim();
        let filters = table.tHead.querySelector('.wb-column-filters');
        const values = columnValues.get(key) || [];
        function apply() {
            for (const body of table.tBodies) {
                body.querySelector('[data-column-empty]')?.remove();
                const rows = [...body.rows];
                for (const row of rows) {
                    row.classList.toggle('wb-row-filtered', values.some((text, i) =>
                        text && !(row.cells[i]?.textContent || '').toLocaleLowerCase().includes(text)));
                }
                if (values.some(Boolean) && rows.every(row => row.classList.contains('wb-row-filtered'))) {
                    const empty = body.insertRow();
                    empty.dataset.columnEmpty = '';
                    const cell = empty.insertCell();
                    cell.colSpan = headers.cells.length;
                    cell.textContent = 'No matching rows on this page. ';
                    const clear = document.createElement('button');
                    clear.type = 'button';
                    clear.className = 'btn btn-sm btn-light';
                    clear.textContent = 'Clear column filters';
                    clear.onclick = event => {
                        event.stopPropagation();
                        values.length = 0;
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
                    columnValues.set(key, values);
                    apply();
                });
                cell.append(input);
            });
        }
        apply();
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
        }
        if (tables.length && !main.querySelector('.wb-filter-menu')) {
            const toggle = document.createElement('details');
            toggle.className = 'wb-filter-menu wb-grid-toggle';
            toggle.innerHTML = '<summary><i class="fas fa-filter" aria-hidden="true"></i> Filters</summary>';
            tables[0].parentElement.before(toggle);
        }
        for (const panel of main.querySelectorAll('.wb-records')) watch(panel);
    }

    refresh();
    document.addEventListener('workspace:overview-updated', () => queueMicrotask(refresh));
    document.addEventListener('workspace:records-updated', refresh);
})();
