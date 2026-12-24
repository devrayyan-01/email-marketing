/* Compact scroll handles for the authenticated mail workbench. Native scrolling remains in charge. */
(function () {
    'use strict';

    function start() {
        if (!document.body.classList.contains('mail-workbench') || !window.PointerEvent) return;

        const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
        const forcedColors = window.matchMedia('(forced-colors: active)');
        const root = document.scrollingElement || document.documentElement;
        const handles = { x: makeHandle('x'), y: makeHandle('y') };
        const targets = { x: null, y: null };
        const observer = window.ResizeObserver ? new ResizeObserver(schedule) : null;
        let frame = 0;
        let sequence = 0;
        let touch = false;
        let drag = null;
        const panels = '.wb-records, .table-responsive, .card-table, .campaign-list-scroll';

        function nearBottom(rect, x, y) {
            return rect.bottom > rect.top && x >= rect.left && x <= rect.right &&
                y >= rect.bottom - 18 && y <= rect.bottom + 8;
        }

        function enabled() {
            return finePointer.matches && !forcedColors.matches && !touch;
        }

        function makeHandle(axis) {
            const handle = document.createElement('button');
            handle.type = 'button';
            handle.className = 'mail-scroll-handle';
            handle.setAttribute('role', 'scrollbar');
            handle.setAttribute('aria-label', axis === 'y' ? 'Scroll vertically' : 'Scroll horizontally');
            handle.setAttribute('aria-orientation', axis === 'y' ? 'vertical' : 'horizontal');
            handle.hidden = true;
            handle.dataset.axis = axis;
            handle.addEventListener('pointerdown', beginDrag);
            handle.addEventListener('keydown', onKeyDown);
            document.body.appendChild(handle);
            return handle;
        }

        function bounds(node) {
            if (node === root) return { left: 0, top: 0, right: innerWidth, bottom: innerHeight };
            const rect = node.getBoundingClientRect();
            const visible = {
                left: Math.max(0, rect.left), top: Math.max(0, rect.top),
                right: Math.min(innerWidth, rect.right), bottom: Math.min(innerHeight, rect.bottom)
            };
            // The viewport clips the document. A fixed-height body can scroll above it.
            for (let parent = node.parentElement; parent && parent !== document.body && parent !== root; parent = parent.parentElement) {
                const style = getComputedStyle(parent);
                if (style.display === 'contents' || !/auto|scroll|hidden|clip/.test(style.overflowX + ' ' + style.overflowY)) continue;
                const clip = parent.getBoundingClientRect();
                visible.left = Math.max(visible.left, clip.left);
                visible.top = Math.max(visible.top, clip.top);
                visible.right = Math.min(visible.right, clip.right);
                visible.bottom = Math.min(visible.bottom, clip.bottom);
            }
            return visible;
        }

        function geometry(target) {
            const { node, axis, table } = target;
            const rect = bounds(node);
            const vertical = axis === 'y';
            const view = Math.max(0, vertical ? rect.bottom - rect.top : rect.right - rect.left);
            const maximum = Math.max(0, (vertical ? node.scrollHeight - node.clientHeight : node.scrollWidth - node.clientWidth));
            const thumb = table ? Math.max(64, Math.min(view * .6, view * node.clientWidth / node.scrollWidth)) : 44;
            const size = Math.min(thumb, Math.max(0, view - 8));
            const travel = Math.max(0, view - size - 8);
            const offset = vertical ? node.scrollTop : node.scrollLeft;
            const start = 4 + (maximum ? Math.max(0, Math.min(maximum, offset)) / maximum * travel : 0);
            return {
                rect, vertical, view, maximum, size, travel, offset,
                left: vertical ? rect.right - 9 : rect.left + start,
                top: vertical ? rect.top + start : rect.bottom - 9
            };
        }

        function scrollable(node, axis, style = getComputedStyle(node)) {
            return (node === root || /auto|scroll/.test(axis === 'y' ? style.overflowY : style.overflowX)) &&
                (axis === 'y' ? node.scrollHeight > node.clientHeight + 1 : node.scrollWidth > node.clientWidth + 1);
        }

        function ensureId(node) {
            if (node.id) return;
            do { node.id = 'mail-scroll-region-' + (++sequence); } while (document.querySelectorAll('[id="' + node.id + '"]').length > 1);
        }

        function setTargets(next) {
            if (!next.x && !next.y && !targets.x && !targets.y) return;
            for (const axis of ['x', 'y']) {
                const prior = targets[axis];
                const current = next[axis] || null;
                if (prior && prior.node !== current?.node) observer?.unobserve(prior.node);
                if (current && prior?.node !== current.node) observer?.observe(current.node);
                targets[axis] = current;
                if (current) ensureId(current.node);
            }
            schedule();
        }

        function inspect(element, x, y) {
            if (!enabled() || drag || element?.closest?.('.mail-scroll-handle')) return;
            const next = { x: null, y: null };
            if (element?.closest?.('.mail-sidebar')) {
                setTargets(next);
                return;
            }
            let node = element instanceof HTMLElement ? element : element?.parentElement;
            while (node) {
                // The browser scrolls the viewport through scrollingElement even
                // when the body supplies its overflow style.
                if (node === document.body) node = root;
                // Only walk clipping ancestors for actual scroll containers.
                const style = getComputedStyle(node);
                const canY = !next.y && scrollable(node, 'y', style);
                const canX = !next.x && scrollable(node, 'x', style);
                if (!canY && !canX) {
                    node = node.parentElement;
                    continue;
                }
                const rect = bounds(node);
                if (canY && rect.bottom > rect.top &&
                    (x === undefined || (x >= rect.right - 18 && x <= rect.right && y >= rect.top && y <= rect.bottom))) {
                    next.y = { node, axis: 'y' };
                }
                if (canX && rect.right > rect.left &&
                    (y === undefined ? element.matches(':focus-visible') : nearBottom(rect, x, y))) {
                    next.x = { node, axis: 'x', table: node.matches(panels), x, y };
                }
                node = node.parentElement;
            }
            // The gap above pagination belongs to the page, outside the scroll container.
            if (!next.x && y !== undefined && !element?.closest?.(panels)) {
                const panel = document.elementsFromPoint(x, y - 9)
                    .find(el => !el.classList.contains('mail-scroll-handle'))?.closest(panels);
                if (panel && panel.scrollWidth > panel.clientWidth + 1 &&
                    nearBottom(bounds(panel), x, y) && scrollable(panel, 'x')) {
                    next.x = { node: panel, axis: 'x', table: true, x, y };
                }
            }
            setTargets(next);
        }

        function render() {
            frame = 0;
            for (const axis of ['x', 'y']) {
                const handle = handles[axis];
                const target = targets[axis];
                if (!enabled() || !target?.node.isConnected || !scrollable(target.node, axis)) {
                    handle.hidden = true;
                    continue;
                }
                const info = geometry(target);
                if (info.view < 24 || info.size < 8 || (target.table && !drag &&
                    target.y !== undefined && !nearBottom(info.rect, target.x, target.y))) {
                    handle.hidden = true;
                    continue;
                }
                handle.toggleAttribute('data-table', !!target.table);
                handle.hidden = false;
                handle.style.left = info.left + 'px';
                handle.style.top = info.top + 'px';
                handle.style.width = (info.vertical ? 4 : info.size) + 'px';
                handle.style.height = (info.vertical ? info.size : (target.table ? 6 : 4)) + 'px';
                handle.setAttribute('aria-controls', target.node.id);
                handle.setAttribute('aria-valuemin', '0');
                handle.setAttribute('aria-valuemax', String(Math.ceil(info.maximum)));
                handle.setAttribute('aria-valuenow', String(Math.max(0, Math.min(Math.ceil(info.maximum), Math.round(info.offset)))));
            }
        }

        function schedule() {
            if (!frame) frame = requestAnimationFrame(render);
        }

        function stopDrag() {
            if (!drag) return;
            delete drag.handle.dataset.dragging;
            if (drag.handle.hasPointerCapture(drag.pointerId)) drag.handle.releasePointerCapture(drag.pointerId);
            drag = null;
        }

        function beginDrag(event) {
            if (event.button !== 0 || event.pointerType === 'touch' || !enabled()) return;
            const handle = event.currentTarget;
            const target = targets[handle.dataset.axis];
            if (!target) return;
            event.preventDefault();
            event.stopPropagation();
            const info = geometry(target);
            handle.setPointerCapture(event.pointerId);
            handle.dataset.dragging = 'true';
            drag = { target, handle, pointerId: event.pointerId,
                startPointer: info.vertical ? event.clientY : event.clientX, startOffset: info.offset };
        }

        function move(event) {
            if (event.pointerType === 'touch') { touch = true; mode(); return; }
            if (touch && event.pointerType === 'mouse') { touch = false; mode(); }
            if (drag) {
                if (event.pointerId !== drag.pointerId) return;
                const info = geometry(drag.target);
                const pointer = info.vertical ? event.clientY : event.clientX;
                const value = Math.max(0, Math.min(info.maximum, drag.startOffset +
                    (info.travel ? (pointer - drag.startPointer) / info.travel * info.maximum : 0)));
                if (info.vertical) drag.target.node.scrollTop = value;
                else drag.target.node.scrollLeft = value;
                schedule();
                return;
            }
            inspect(event.target, event.clientX, event.clientY);
        }

        function onKeyDown(event) {
            const target = targets[event.currentTarget.dataset.axis];
            if (!target) return;
            const info = geometry(target);
            let value = info.offset;
            switch (event.key) {
                case 'Home': value = 0; break;
                case 'End': value = info.maximum; break;
                case 'PageDown': value += target.axis === 'y' ? target.node.clientHeight : target.node.clientWidth; break;
                case 'PageUp': value -= target.axis === 'y' ? target.node.clientHeight : target.node.clientWidth; break;
                case 'ArrowDown': if (target.axis !== 'y') return; value += 40; break;
                case 'ArrowUp': if (target.axis !== 'y') return; value -= 40; break;
                case 'ArrowRight': if (target.axis !== 'x') return; value += 40; break;
                case 'ArrowLeft': if (target.axis !== 'x') return; value -= 40; break;
                default: return;
            }
            event.preventDefault();
            if (target.axis === 'y') target.node.scrollTop = value;
            else target.node.scrollLeft = value;
            schedule();
        }

        function mode() {
            const active = enabled();
            document.documentElement.classList.toggle('mail-custom-scrollbars', active);
            if (!active) { stopDrag(); setTargets({ x: null, y: null }); }
            else schedule();
        }

        document.addEventListener('pointermove', move, { passive: true });
        document.addEventListener('pointerdown', move, { passive: true });
        document.addEventListener('pointerup', event => {
            if (drag?.pointerId !== event.pointerId) return;
            stopDrag();
            inspect(document.elementFromPoint(event.clientX, event.clientY), event.clientX, event.clientY);
        });
        document.addEventListener('pointercancel', event => {
            if (drag?.pointerId !== event.pointerId) return;
            stopDrag();
            setTargets({});
        });
        document.addEventListener('pointerleave', () => {
            if (!drag) setTargets({});
        });
        document.addEventListener('focusin', event => inspect(event.target));
        document.addEventListener('scroll', () => {
            if (targets.x || targets.y) schedule();
        }, {capture:true, passive:true});
        window.addEventListener('resize', schedule);
        window.addEventListener('blur', () => { stopDrag(); setTargets({ x: null, y: null }); });
        finePointer.addEventListener('change', mode);
        forcedColors.addEventListener('change', mode);
        mode();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
    else start();
})();
