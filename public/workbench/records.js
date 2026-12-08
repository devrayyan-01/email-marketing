(() => {
    'use strict';
    const main = document.querySelector('#workspace-main');
    if (!main) return;

    // SendPortal supplies several record lists from its installed Blade package.
    // Detail tables (one entity, no column headings) keep their normal layout.
    for (const table of main.querySelectorAll('.card-table > table:has(> thead)')) {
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

    const visibleRows = 5;
    for (const panel of main.querySelectorAll('.wb-records')) {
        panel.setAttribute('role', 'region');
        panel.tabIndex = 0;
        const table = panel.querySelector(':scope > table');
        const rows = table?.tBodies[0]?.rows || panel.children;
        if (panel.classList.contains('wb-records-gallery')) continue;

        function fitRows() {
            const last = rows[visibleRows - 1];
            const start = table || rows[0];
            if (!start?.getClientRects().length) return;
            if (last) {
                const height = Math.ceil(last.getBoundingClientRect().bottom - start.getBoundingClientRect().top);
                panel.style.setProperty('--wb-record-limit', height + 'px');
            } else {
                panel.style.setProperty('--wb-record-limit', '60svh');
            }
            if (table?.tHead) panel.style.setProperty('--wb-header-height', table.tHead.offsetHeight + 'px');
        }
        fitRows();
        if (window.ResizeObserver) {
            const observer = new ResizeObserver(fitRows);
            if (table) observer.observe(table);
            else for (const row of Array.from(rows).slice(0, visibleRows)) observer.observe(row);
        }
    }
})();
