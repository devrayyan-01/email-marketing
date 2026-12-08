(() => {
    'use strict';
    const main = document.querySelector('#workspace-main');
    if (!main) return;

    const visibleRows = 5;
    const observed = new Map();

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
            const last = rows[visibleRows - 1];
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
        for (const panel of main.querySelectorAll('.wb-records')) watch(panel);
    }

    refresh();
    document.addEventListener('workspace:overview-updated', () => queueMicrotask(refresh));
    document.addEventListener('workspace:records-updated', refresh);
})();
