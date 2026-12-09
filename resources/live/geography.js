const namespace = 'http://www.w3.org/2000/svg';
const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
const longitude = value => ((value % 360) + 360) % 360;
const nearestX = (value, center) => center + longitude(value - center + 180) - 180;
const maps = new WeakMap();

// The schematic positions represent countries. Only the authenticated detail request contains names.
class LeadMap {
    constructor(region) {
        this.region = region;
        this.surface = region.querySelector('.dashboard-map');
        this.svg = this.surface.querySelector('[data-geo-map]');
        this.markers = this.surface.querySelector('.geo-markers');
        this.people = this.surface.querySelector('.geo-individuals');
        this.x = 180;
        this.y = 90;
        this.width = 360;
        this.code = '';
        this.page = 1;
        this.refresh();
        this.bind();
        this.observer = new ResizeObserver(() => this.draw());
        this.observer.observe(this.svg);
        this.loadOutlines();
    }

    async loadOutlines() {
        try {
            const response = await fetch(this.surface.dataset.outlines);
            if (!response.ok) return;
            const shapes = await response.json();
            const fragment = document.createDocumentFragment();
            for (const [code, outline] of Object.entries(shapes)) {
                const path = document.createElementNS(namespace, 'path');
                path.dataset.country = code;
                path.setAttribute('d', outline);
                fragment.append(path);
            }
            this.svg.querySelector('[data-geo-outlines]').replaceChildren(fragment);
            this.highlight();
        } catch { /* The dropdown and lead markers also work without the outline layer. */ }
    }

    refresh() {
        this.select = this.region.querySelector('[data-geo-country]');
        this.select.value = this.code;
        this.places = [...this.select.options].filter(o => o.value && Number(o.dataset.leads));
        this.detailsKey = '';
        this.updateStats();
        this.draw();
    }

    choose(code, width) {
        this.select.value = code;
        const option = this.select.selectedOptions[0];
        if (!option) return;
        this.code = code;
        this.x = Number(option.dataset.x);
        this.y = Number(option.dataset.y);
        this.width = width ?? Number(option.dataset.span);
        this.page = 1;
        this.highlight();
        this.updateStats();
        this.draw();
    }

    highlight() {
        for (const path of this.svg.querySelectorAll('[data-country]')) {
            path.classList.toggle('is-chosen', path.dataset.country === this.code);
        }
    }

    updateStats() {
        const option = this.select.selectedOptions[0];
        this.svg.setAttribute('aria-label', 'Lead locations: ' + option.text);
        const {leads, sent, delivered} = option.dataset;
        const rates = {share: [Number(leads), Number(this.region.dataset.allLeads)], delivery: [Number(delivered), Number(sent)]};
        for (const stat of this.region.querySelectorAll('[data-geo-stat]')) {
            const [count, total] = rates[stat.dataset.geoStat];
            const rate = total ? Math.round(count * 100 / total) : null;
            stat.querySelector('[data-geo-value]').textContent = rate === null ? '\u2014' : rate + '%';
            const arc = stat.querySelector('.geo-gauge-fill');
            arc.setAttribute('stroke-dasharray', (rate || 0) + ' 100');
            arc.setAttribute('opacity', rate ? '1' : '0');
        }
        this.region.querySelector('[data-geo-leads]').textContent = Number(leads).toLocaleString();
        this.region.querySelector('[data-geo-sent]').textContent = Number(sent).toLocaleString();
    }

    zoom(factor) {
        this.width = clamp(this.width / factor, 2, 360);
        this.draw();
    }

    draw() {
        const height = this.width / 2;
        this.x = longitude(this.x);
        this.y = clamp(this.y, height / 2, 180 - height / 2);
        this.svg.setAttribute('viewBox', [this.x - this.width / 2, this.y - height / 2, this.width, height].join(' '));
        this.svg.querySelector('pattern').setAttribute('patternTransform', 'scale(' + this.width / 360 + ')');
        this.surface.querySelector('[data-zoom=".5"]').disabled = this.width >= 360;
        this.surface.querySelector('[data-zoom="2"]').disabled = this.width <= 2;
        const matrix = this.svg.getScreenCTM();
        const bounds = this.svg.getBoundingClientRect();
        if (!matrix || !bounds.width) return;
        const groups = [];
        for (const option of this.places) {
            const x = nearestX(Number(option.dataset.x), this.x);
            const y = Number(option.dataset.y);
            const screen = new DOMPoint(x, y).matrixTransform(matrix);
            const left = screen.x - bounds.left, top = screen.y - bounds.top;
            if (left < 0 || top < 0 || left > bounds.width || top > bounds.height) continue;
            const group = groups.find(g => Math.hypot(g.left - left, g.top - top) < 34);
            if (group) {
                group.options.push(option);
                group.count += Number(option.dataset.leads);
            } else {
                groups.push({left, top, x, y, count: Number(option.dataset.leads), options: [option]});
            }
        }
        const nearest = groups.filter(g => g.options.length === 1).sort((a,b) =>
            Math.hypot(a.left - bounds.width/2, a.top - bounds.height/2) - Math.hypot(b.left - bounds.width/2, b.top - bounds.height/2));
        const expanded = this.width <= 12 && (nearest.find(g => g.options[0].value === this.code) || nearest[0]);
        const pins = document.createDocumentFragment();
        for (const group of groups) {
            if (group === expanded) {
                const anchor = document.createElement('span');
                anchor.className = 'geo-origin';
                anchor.style.left = group.left + 'px';
                anchor.style.top = group.top + 'px';
                pins.append(anchor);
                this.people.style.left = group.left < bounds.width / 2 ? (group.left + 8) + 'px' : 'auto';
                this.people.style.right = group.left < bounds.width / 2 ? 'auto' : (bounds.width - group.left + 8) + 'px';
                this.people.style.maxWidth = Math.max(100, bounds.width / 2 - 14) + 'px';
                continue;
            }
            const label = group.options.map(o => o.text).join(', ');
            const pin = document.createElement('button');
            pin.type = 'button';
            pin.className = 'geo-cluster';
            pin.textContent = String(group.count);
            pin.setAttribute('aria-label', label + ': ' + group.count + (group.count === 1 ? ' lead' : ' leads'));
            pin.style.left = clamp(group.left, 16, bounds.width - 16) + 'px';
            pin.style.top = clamp(group.top, 16, bounds.height - 16) + 'px';
            pin.onclick = () => {
                if (group.options.length === 1) this.choose(group.options[0].value, Math.min(12, this.width / 2));
                else {
                    this.x = group.x;
                    this.y = group.y;
                    this.zoom(2);
                    if (this.width === 2) this.choose(group.options[0].value, 2);
                }
            };
            pins.append(pin);
        }
        this.markers.replaceChildren(pins);
        this.showPeople(expanded ? expanded.options[0] : null);
    }

    async showPeople(option) {
        const code = option?.value || '';
        if (this.detailCountry !== code) this.page = 1;
        this.detailCountry = code;
        const key = code + '/' + this.page;
        if (this.detailsKey === key) return;
        this.detailsKey = key;
        this.request?.abort();
        this.people.hidden = !code;
        this.people.replaceChildren();
        if (!code) return;
        const title = document.createElement('strong');
        title.textContent = option.text + ' · ' + Number(option.dataset.leads).toLocaleString() + (Number(option.dataset.leads) === 1 ? ' lead' : ' leads');
        this.people.append(title);
        const request = new AbortController();
        this.request = request;
        const url = new URL(this.surface.dataset.leadsUrl.replace(/ZZ$/, code));
        url.searchParams.set('page', this.page);
        try {
            const response = await fetch(url, {signal: request.signal, headers: {Accept: 'application/json'}, cache:'no-store'});
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (request.signal.aborted) return;
            if (!data.leads.length && this.page > 1) { this.page = 1; this.draw(); return; }
            for (const lead of data.leads) {
                const name = document.createElement('a');
                name.className = 'geo-lead';
                name.href = lead.url;
                name.textContent = lead.name;
                name.title = lead.name;
                this.people.append(name);
            }
            if (this.page > 1 || data.more) {
                const controls = document.createElement('div');
                controls.className = 'geo-lead-pages';
                for (const [label, delta, enabled] of [['Previous', -1, this.page > 1], ['Next', 1, data.more]]) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.textContent = label;
                    button.disabled = !enabled;
                    button.onclick = () => { this.page += delta; this.draw(); };
                    controls.append(button);
                }
                this.people.append(controls);
            }
        } catch {
            if (request.signal.aborted) return;
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.textContent = 'Retry loading leads';
            retry.onclick = () => { this.detailsKey = ''; this.draw(); };
            this.people.append(retry);
        }
    }

    bind() {
        this.region.addEventListener('change', event => {
            if (event.target.matches('[data-geo-country]')) this.choose(event.target.value);
        });
        this.surface.addEventListener('click', event => {
            const button = event.target.closest('[data-zoom]');
            if (button) this.zoom(Number(button.dataset.zoom));
        });
        let drag;
        this.svg.addEventListener('pointerdown', event => {
            if (!event.isPrimary || event.button !== 0) return;
            drag = {left:event.clientX, top:event.clientY, x:this.x, y:this.y, scale:this.svg.getScreenCTM().a, moved:false};
            this.svg.setPointerCapture(event.pointerId);
        });
        this.svg.addEventListener('pointermove', event => {
            if (!drag || !event.isPrimary) return;
            const dx = event.clientX - drag.left, dy = event.clientY - drag.top;
            if (!drag.moved && Math.hypot(dx, dy) < 4) return;
            drag.moved = true;
            this.x = drag.x - dx / drag.scale;
            this.y = drag.y - dy / drag.scale;
            this.draw();
        });
        this.svg.addEventListener('pointerup', event => {
            if (!drag || !event.isPrimary) return;
            const moved = drag.moved;
            drag = null;
            if (moved) return;
            const point = new DOMPoint(event.clientX, event.clientY).matrixTransform(this.svg.getScreenCTM().inverse());
            point.x = longitude(point.x);
            for (const shape of this.svg.querySelectorAll('[data-country]')) {
                if (shape.isPointInFill(point)) { this.choose(shape.dataset.country); break; }
            }
        });
        this.svg.addEventListener('lostpointercapture', () => { drag = null; });
        this.svg.addEventListener('keydown', event => {
            const directions = {ArrowLeft:[-1,0],ArrowRight:[1,0],ArrowUp:[0,-1],ArrowDown:[0,1]};
            const direction = directions[event.key];
            if (!direction) return;
            event.preventDefault();
            this.x += direction[0] * this.width / 8;
            this.y += direction[1] * this.width / 8;
            this.draw();
        });
    }
}

export function refreshGeography(region) {
    const current = maps.get(region);
    if (current) current.refresh();
    else maps.set(region, new LeadMap(region));
}
const geography = document.querySelector('.dashboard-geography');
if (geography) refreshGeography(geography);
