(() => {
    'use strict';
    const main = document.querySelector('#workspace-main');
    if (!main) return;

    const observed = new Map();
    const gridSettings = new Map();
    const toolbarTables = new WeakMap();
    let campaignFilterMenu;
    let editingFilter;
    let editingSearch;
    let lastOpenAction = null;
    let openRowMenu;
    let menuFrame;

    function cellText(cell) {
        if (!cell) return '';
        if (cell.firstElementChild?.matches('form')) {
            return cell.querySelector('select option:checked')?.textContent ?? cell.textContent;
        }
        return cell.textContent;
    }

    function prepareGrid(table, index, pageMenu) {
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
        if (toolbar?.classList.contains('wb-grid-tools') && toolbarTables.get(toolbar) !== table) {
            // A live snapshot can restore markup without its input listeners.
            toolbar.remove();
            toolbar = null;
            filters?.remove();
            filters = null;
        }
        if (!toolbar?.classList.contains('wb-grid-tools')) {
            toolbar = document.createElement('div');
            toolbar.className = 'wb-grid-tools';
            toolbar.innerHTML = '<label class="wb-grid-search"><i class="fas fa-search" aria-hidden="true"></i><input type="search" aria-label="Search rows on this page" placeholder="Search this page"></label>';
            panel.before(toolbar);
            toolbarTables.set(toolbar, table);
            const search = toolbar.querySelector('input');
            const original = pageMenu?.querySelector('form input:is([name=q],[name=search],[name=name]):not([type=hidden])');
            const searchForm = original?.form;
            if (original) {
                const group = original.closest('.campaign-search-control,.mr-3,.form-group,.input-group');
                if (group && group !== searchForm && !group.querySelector('select')) group.hidden = true;
                original.hidden = true;
                for (const label of original.labels || []) label.hidden = true;
                search.placeholder = original.placeholder || 'Search ' + (original.labels?.[0]?.textContent.trim().toLowerCase() || 'records');
                const submitted = new URL(location.href).searchParams.get(original.name);
                if (state.submitted !== submitted) state.search = original.value;
                state.submitted = submitted;
                original.value = state.search;
            }
            search.value = state.search;
            const suggestions = document.createElement('datalist');
            suggestions.id = 'wb-grid-suggestions-' + index;
            toolbar.append(suggestions);
            search.setAttribute('list',suggestions.id);
            let request;
            let delay;
            function suggest(rows, term) {
                const matches = new Set();
                for (const row of rows) {
                    if (row.cells.length < 2) continue;
                    for (const cell of row.cells) {
                        const heading = headers.cells[cell.cellIndex]?.textContent.trim() || '';
                        if (/actions?|select/i.test(heading) || !heading) continue;
                        if (original?.id === 'records-search' && cell.cellIndex !== 0) continue;
                        const identity = cell.querySelector('.wb-row-identity span:last-child,.campaign-name-link');
                        const value = cellText(identity || cell).trim().replace(/\s+/g,' ');
                        if (value && value !== '—' && value.toLowerCase().includes(term)) matches.add(value);
                    }
                }
                suggestions.replaceChildren(...Array.from(matches,value => new Option(value,value)));
            }
            search.addEventListener('input', () => {
                state.search = search.value;
                if (original) original.value = search.value;
                apply();
                clearTimeout(delay);
                request?.abort();
                const term = search.value.trim().toLowerCase();
                if (!term) { suggestions.replaceChildren(); return; }
                suggest(table.tBodies[0].rows,term);
                if (searchForm) delay = setTimeout(async () => {
                    const url = new URL(searchForm.action);
                    url.search = new URLSearchParams(new FormData(searchForm));
                    url.searchParams.set('per_page','100');
                    request = new AbortController();
                    try {
                        const result = await fetch(url,{headers:{Accept:'text/html'},signal:request.signal});
                        if (!result.ok || !search.isConnected || search.value.trim().toLowerCase() !== term) return;
                        const doc = new DOMParser().parseFromString(await result.text(),'text/html');
                        const remote = [...doc.querySelectorAll('main table')].find(t=>t.tHead?.rows[0].textContent.trim()===headers.textContent.trim());
                        if (remote?.tBodies.length && search.value.trim().toLowerCase()===term) suggest(remote.tBodies[0].rows,term);
                    } catch { /* Local matches remain available when the request is interrupted. */ }
                },220);
            });
            if (searchForm) {
                const commit = () => {original.value = search.value; searchForm.requestSubmit();};
                search.addEventListener('keydown',event => {
                    if (event.key === 'Enter' && !event.isComposing) {event.preventDefault();commit();}
                });
                search.addEventListener('change',() => {
                    if ([...suggestions.options].some(option => option.value === search.value) || !search.value && new URL(location.href).searchParams.has(original.name)) commit();
                });
            }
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
                    updateColumns();
                    fitLocalRows(table, state);
                });
                label.append(input, name);
                options.append(label);
            });
            if (options.childElementCount) toolbar.append(view);
        }
        function updateColumns() {
            for (const row of table.rows) {
                for (const cell of row.cells) {
                    cell.classList.toggle('wb-column-hidden', cell.colSpan === 1 && state.hidden.has(cell.cellIndex));
                }
            }
        }
        function apply() {
            const query = state.search.trim().toLocaleLowerCase();
            for (const body of table.tBodies) {
                const previousEmpty = body.querySelector('[data-column-empty]');
                const rows = [...body.rows].filter(row => row !== previousEmpty);
                for (const row of rows) {
                    if (row.cells.length === 1 && row.cells[0].colSpan > 1) continue;
                    row.classList.toggle('wb-row-filtered', (query && ![...row.cells].some(cell => cellText(cell).toLocaleLowerCase().includes(query))) || values.some((text, i) =>
                        text && !cellText(row.cells[i]).toLocaleLowerCase().includes(text)));
                }
                if ((query || values.some(Boolean)) && rows.every(row => row.classList.contains('wb-row-filtered'))) {
                    const label = query ? 'Clear search and filters' : 'Clear column filters';
                    if (previousEmpty?.querySelector('button')?.textContent === label && previousEmpty.querySelector('button').onclick) continue;
                    previousEmpty?.remove();
                    const empty = body.insertRow();
                    empty.dataset.columnEmpty = '';
                    const cell = empty.insertCell();
                    cell.colSpan = headers.cells.length;
                    cell.textContent = 'No matching rows on this page. ';
                    const clear = document.createElement('button');
                    clear.type = 'button';
                    clear.className = 'btn btn-sm btn-light';
                    clear.textContent = label;
                    clear.onclick = event => {
                        event.stopPropagation();
                        values.length = 0;
                        state.search = '';
                        toolbar.querySelector('input[type=search]').value = '';
                        const source = pageMenu?.querySelector('form input[hidden]:is([name=q],[name=name],[name=search])');
                        if (source) {
                            source.value = '';
                            if (new URL(location.href).searchParams.has(source.name)) {
                                source.form.requestSubmit();
                                return;
                            }
                        }
                        for (const input of filters?.querySelectorAll('input') || []) input.value = '';
                        apply();
                    };
                    cell.append(clear);
                } else {
                    previousEmpty?.remove();
                }
            }
            fitLocalRows(table, state);
        }
        if (!filters && !pageMenu) {
            filters = table.tHead.insertRow();
            filters.className = 'wb-column-filters';
            [...headers.cells].forEach((header, i) => {
                const cell = document.createElement('td');
                filters.append(cell);
                const label = header.textContent.trim();
                if (!label || /^(actions?|select)$/i.test(label) || header.querySelector('input,button')) return;
                const input = document.createElement('input');
                input.type = 'text';
                input.placeholder = 'Filter ' + label.toLowerCase();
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
        if (state.hidden.size || table.querySelector('.wb-column-hidden')) updateColumns();
        apply();
    }

    function fitLocalRows(table, state) {
        const panel = table.parentElement;
        const server = main.querySelector('.wb-record-pages');
        if (server && serverTable(server) === table) return;
        const body = table.tBodies[0];
        if (!body || table.tBodies.length !== 1) return;
        const records = [...body.rows].filter(row => !row.matches('.wb-row-filtered,[data-column-empty]'));
        for (const row of body.rows) row.classList.remove('wb-page-hidden');
        const size = pageCapacity(table);
        let pager = panel.nextElementSibling;
        if (!pager?.matches('.wb-local-pages')) pager = null;
        if (!size || records.length <= size) {
            pager?.remove();
            state.page = 1;
            return;
        }
        const total = Math.ceil(records.length / size);
        state.page = Math.min(state.page || 1, total);
        const first = (state.page - 1) * size;
        records.forEach((row, i) => row.classList.toggle('wb-page-hidden', i < first || i >= first + size));
        if (!pager) {
            pager = document.createElement('nav');
            pager.className = 'wb-local-pages';
            pager.setAttribute('aria-label', (panel.getAttribute('aria-label') || 'Table') + ' pages');
            panel.after(pager);
        }
        pager.replaceChildren();
        const numbers = [...new Set([1, state.page - 1, state.page, state.page + 1, total])].filter(n => n > 0 && n <= total).sort((a,b) => a-b);
        function pageButton(number, direction) {
            const button = document.createElement('button');
            button.type = 'button';
            if (direction) {
                button.className = 'wb-page-step wb-page-' + direction;
                button.setAttribute('aria-label', direction === 'prev' ? 'Previous page' : 'Next page');
                button.disabled = number < 1 || number > total;
            } else {
                button.textContent = number;
                button.setAttribute('aria-label', 'Page ' + number);
                if (number === state.page) button.setAttribute('aria-current', 'page');
            }
            button.onclick = () => {
                state.page = number;
                fitLocalRows(table, state);
                pager.querySelector('[aria-current]').focus({preventScroll:true});
            };
            pager.append(button);
        }
        pageButton(state.page - 1, 'prev');
        numbers.forEach((number, i) => {
            if (i && number > numbers[i-1] + 1) pager.append('\u2026');
            pageButton(number);
        });
        pageButton(state.page + 1, 'next');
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
                    openRowMenu = menu;
                    lastOpenAction = button.id || null;
                    positionRowMenu(menu);
                } else {
                    if (openRowMenu === menu) openRowMenu = null;
                    if (button.isConnected && lastOpenAction === button.id) lastOpenAction = null;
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
        if (!table) return;
        function fitWidth() {
            panel.toggleAttribute('data-fits-width', table.getBoundingClientRect().width <= panel.clientWidth + 1);
        }
        fitWidth();
        const observer = new ResizeObserver(fitWidth);
        observer.observe(panel);
        observer.observe(table);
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
        const tables = [...main.querySelectorAll('table:not([data-detail-summary]):has(> thead)')].filter(table =>
            !table.closest('.sr-only, [aria-hidden=true], [data-dashboard], #analytics-content, form, [data-form-frame]') && table.getClientRects().length);
        // Campaign snapshots replace the list. Keep the form with its navigation listener.
        campaignFilterMenu ??= main.querySelector('.campaign-filters')?.closest('.wb-filter-menu');
        const renderedMenu = main.querySelector('.wb-filter-menu:has(form[data-auto-filter], nav.wb-filters)');
        const pageMenu = campaignFilterMenu || editingFilter?.menu || renderedMenu;
        if (renderedMenu && renderedMenu !== pageMenu) renderedMenu.remove();
        for (const [index, table] of tables.entries()) {
            if (!table.parentElement.classList.contains('wb-records')) {
                const panel = document.createElement('div');
                panel.className = 'wb-records';
                table.before(panel);
                panel.append(table);
            }
            prepareGrid(table, index, index === 0 ? pageMenu : null);
            prepareRowMenus(table);
            const toolbar = table.parentElement.previousElementSibling;
            if (!toolbar?.classList.contains('wb-grid-tools')) continue;
            const search = toolbar.querySelector('.wb-grid-search');
            let menu = toolbar.querySelector('.wb-filter-menu');
            if (index === 0 && pageMenu && pageMenu !== menu) {
                menu?.remove();
                menu = pageMenu;
            }
            if (!menu) {
                menu = document.createElement('details');
                menu.className = 'wb-filter-menu wb-grid-toggle';
                menu.innerHTML = '<summary><i class="fas fa-filter" aria-hidden="true"></i> Filters</summary>';
            }
            if (search.nextElementSibling !== menu) search.after(menu);
        }
        for (const orphan of main.querySelectorAll('.wb-grid-toggle')) {
            if (!orphan.parentElement.classList.contains('wb-grid-tools')) orphan.remove();
        }
        if (editingFilter) {
            if (editingFilter.focus?.isConnected) editingFilter.focus.focus({preventScroll:true});
            editingFilter = null;
        }
        if (lastOpenAction && !document.getElementById(lastOpenAction)) lastOpenAction = null;
        for (const panel of main.querySelectorAll('.wb-records')) watch(panel);
    }

    function positionOpenMenus() {
        if (!openRowMenu?.isConnected || menuFrame) return;
        menuFrame = requestAnimationFrame(() => {
            menuFrame = null;
            if (openRowMenu?.matches(':popover-open')) positionRowMenu(openRowMenu);
        });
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

    function pageCapacity(table) {
        const first = table.tBodies[0]?.querySelector('tr:not(.wb-row-filtered):not([data-column-empty])');
        if (!first || first.cells.length < 2) return 0;
        const rowHeight = first.getBoundingClientRect().height;
        if (!rowHeight) return 0;
        const top = table.getBoundingClientRect().top + window.scrollY + table.tHead.offsetHeight;
        // A table below charts fills a screen once the reader scrolls down to it.
        const header = top > innerHeight * .65 ? 150 : top;
        return Math.max(1, Math.min(100, Math.floor((innerHeight - header - 60) / rowHeight)));
    }

    function serverTable(pager) {
        const tables = [...pager.closest('main').querySelectorAll('table:has(thead)')];
        return tables.filter(table => table.compareDocumentPosition(pager) & Node.DOCUMENT_POSITION_FOLLOWING).pop();
    }

    let sizingRequest;
    async function fitPage() {
        const pager = main.querySelector('.wb-record-pages');
        const table = pager && serverTable(pager);
        if (!table) return;
        const size = pageCapacity(table);
        const previous = Number(pager.dataset.pageSize);
        const total = Number(pager.dataset.total);
        if (!size || size === previous || total <= Math.min(previous, size)) {
            sizingRequest?.controller.abort();
            pager.dataset.fitted = 'true';
            return;
        }
        const url = new URL(location.href);
        url.searchParams.set('per_page', size);
        const first = Math.min(total - 1, (Number(pager.dataset.page) - 1) * previous);
        const page = Math.floor(first / size) + 1;
        if (page > 1) url.searchParams.set('page', page);
        else url.searchParams.delete('page');
        if (sizingRequest?.url === url.href) return;
        sizingRequest?.controller.abort();
        const controller = new AbortController();
        const initialUrl = location.href;
        sizingRequest = {url: url.href, controller};
        try {
            const response = await fetch(url, {signal: controller.signal, cache: 'no-store', headers: {Accept:'text/html'}});
            if (!response.ok || response.redirected) return;
            const next = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextPager = next.querySelector('main .wb-record-pages');
            const nextTable = nextPager && serverTable(nextPager);
            if (!nextTable || controller.signal.aborted || location.href !== initialUrl || !pager.isConnected ||
                main.dataset.liveWorkspace !== next.querySelector('main')?.dataset.liveWorkspace ||
                Number(nextPager.dataset.pageSize) !== size) return;
            table.tBodies[0].replaceChildren(...Array.from(nextTable.tBodies[0].rows));
            pager.replaceWith(nextPager);
            nextPager.dataset.fitted = 'true';
            history.replaceState(history.state, '', url);
            for (const owner of main.querySelectorAll('#campaigns-live, #replies-live')) {
                if (!owner.dataset.snapshot) continue;
                const target = new URL(owner.dataset.snapshot);
                target.searchParams.set('per_page', size);
                target.searchParams.set('page', page);
                owner.dataset.snapshot = target.href;
            }
            refresh();
        } catch (error) {
            if (error.name !== 'AbortError') pager.dataset.fitted = 'fallback';
        } finally {
            if (sizingRequest?.controller === controller) sizingRequest = null;
            // A live update can replace the original table while a resize is in flight.
            if (!pager.isConnected && !main.querySelector('.wb-record-pages[data-fitted]')) fitPage();
        }
    }

    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => { refresh(); fitPage(); }, 180);
    });
    refresh();
    document.fonts.ready.then(() => { refresh(); fitPage(); });
    document.addEventListener('workspace:overview-updated', () => queueMicrotask(() => { refresh(); fitPage(); }));
    document.addEventListener('workspace:prepare-snapshot', () => {
        const search = document.activeElement;
        if (search.matches('.wb-grid-search input') && main.contains(search)) {
            editingSearch = { list: search.getAttribute('list'), start: search.selectionStart, end: search.selectionEnd };
        }
        const menu = main.querySelector('.wb-grid-tools > .wb-filter-menu[open]:has(form[data-auto-filter])');
        if (menu) {
            editingFilter = {menu, focus:menu.contains(document.activeElement) ? document.activeElement : null};
            menu.remove();
        }
    });
    document.addEventListener('workspace:records-updated', () => {
        refresh();
        if (editingSearch) {
            const input = main.querySelector(`.wb-grid-search input[list="${editingSearch.list}"]`);
            input?.focus({preventScroll:true});
            input?.setSelectionRange(editingSearch.start, editingSearch.end);
            editingSearch = null;
        }
        if (document.fonts.status === 'loaded') fitPage();
    });
})();
