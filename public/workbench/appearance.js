/* Loaded in the document head so saved appearance is applied before paint. */
(function () {
    'use strict';

    if (window.WorkbenchAppearance) return;

    const key = 'sendportal:appearance';
    const palettes = Object.freeze([
        { id: 'cyan', light: '#22d3ee', dark: '#22d3ee' },
        { id: 'savtech', light: '#7535f9', dark: '#b19bff' },
        { id: 'orange', light: '#f97316', dark: '#fb923c' },
        { id: 'pink', light: '#e6007e', dark: '#eb0d83' },
        { id: 'blue', light: '#1d4ed8', dark: '#82b1ff' },
        { id: 'violet', light: '#6d28d9', dark: '#b19bff' },
        { id: 'teal', light: '#0f766e', dark: '#56d3bf' },
        { id: 'amber', light: '#b45309', dark: '#f5bd62' },
        { id: 'slate', light: '#475569', dark: '#b7c5d9' },
        { id: 'graphite', light: '#475569', dark: '#b8c4d5' },
    ].map(Object.freeze));
    const surfaces = {
        light: { shell: '#f7f7fa', surface: '#ffffff', raised: '#f0edf3', text: '#27222f', muted: '#645b6d', line: '#e4dfe8', danger: '#b4233a', success: '#167348' },
        dark: { shell: '#0e0c12', surface: '#19161f', raised: '#25212e', text: '#f0edf4', muted: '#b9afc5', line: '#3e3548', danger: '#ffb0b7', success: '#53d895' },
    };
    const root = document.documentElement;
    document.addEventListener('pointerdown', () => { root.dataset.focusSource = 'pointer'; }, true);
    document.addEventListener('keydown', event => {
        if (event.key === 'Tab') root.dataset.focusSource = 'keyboard';
    }, true);
    try { root.dataset.nav = localStorage.getItem('sendportal:sidebar') === 'compact' ? 'compact' : 'expanded'; } catch {}
    const rgb = color => color.slice(1).match(/../g).map(value => parseInt(value, 16));
    const mix = (a, b, fraction) => '#' + rgb(a).map((value, i) => Math.round(value + (rgb(b)[i] - value) * fraction).toString(16).padStart(2, '0')).join('');
    function hexToHsv(value) {
        const [r, g, b] = rgb(value).map(channel => channel / 255);
        const max = Math.max(r, g, b), min = Math.min(r, g, b), delta = max - min;
        let h = 0;
        if (delta) h = ((max === r ? (g - b) / delta % 6 : max === g ? (b - r) / delta + 2 : (r - g) / delta + 4) * 60 + 360) % 360;
        return { h, s: max ? delta / max : 0, v: max };
    }
    function hsvToHex({ h, s, v }) {
        const a = v * s, x = a * (1 - Math.abs(h / 60 % 2 - 1));
        const channels = h < 60 ? [a, x, 0] : h < 120 ? [x, a, 0] : h < 180 ? [0, a, x] : h < 240 ? [0, x, a] : h < 300 ? [x, 0, a] : [a, 0, x];
        return '#' + channels.map(channel => Math.round((channel + v - a) * 255).toString(16).padStart(2, '0')).join('');
    }
    const luminance = color => rgb(color).map(value => value / 255).map(value => value <= .04045 ? value / 12.92 : ((value + .055) / 1.055) ** 2.4).reduce((sum, value, i) => sum + value * [.2126, .7152, .0722][i], 0);
    const contrast = (a, b) => { const x = luminance(a), y = luminance(b); return (Math.max(x, y) + .05) / (Math.min(x, y) + .05); };
    const systemMode = () => window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';

    function normalize(value) {
        const data = value && typeof value === 'object' ? value : {};
        return Object.freeze({
            mode: data.mode === 'light' || data.mode === 'dark' ? data.mode : 'system',
            palette: data.palette === 'custom' || palettes.some(palette => palette.id === data.palette) ? data.palette : 'pink',
            custom: typeof data.custom === 'string' && /^#[0-9a-f]{6}$/i.test(data.custom) ? data.custom.toLowerCase() : '#e6007e',
        });
    }
    function read() {
        try {
            const saved = JSON.parse(localStorage.getItem(key));
            root.toggleAttribute('data-saved-appearance', Boolean(saved?.palette));
            return normalize(saved);
        }
        catch (_) { return normalize(null); }
    }
    let current = read();
    const listeners = new Set();

    function resolvedMode() { return current.mode === 'system' ? systemMode() : current.mode; }
    // The static icon covers the default palette and pages without the icon font.
    // Reuse the already loaded brand glyph for custom palettes.
    let iconTimer;
    function updateTabIcon(accent, ink) {
        clearTimeout(iconTimer);
        const link = document.querySelector('link[data-brand-icon]');
        if (!link || window.top !== window) return;
        iconTimer = setTimeout(() => {
            if (!document.querySelector('.wb-brandmark .fa-paper-plane')) return;
            link.dataset.original ??= link.href;
            if (accent === '#e6007e') {
                if (link.href !== link.dataset.original) link.href = link.dataset.original;
                return;
            }
            const font = '900 36px "Font Awesome 5 Free"';
            if (!document.fonts.check(font, '\uf1d8')) return;
            const canvas = document.createElement('canvas');
            canvas.width = canvas.height = 64;
            const ctx = canvas.getContext('2d');
            if (!ctx?.roundRect) return;
            ctx.fillStyle = accent;
            ctx.roundRect(0, 0, 64, 64, 19);
            ctx.fill();
            ctx.fillStyle = ink;
            ctx.font = font;
            const plane = '\uf1d8';
            const box = ctx.measureText(plane);
            ctx.fillText(plane, 32 - box.width / 2, 32 + (box.actualBoundingBoxAscent - box.actualBoundingBoxDescent) / 2);
            link.href = canvas.toDataURL();
        }, 120);
    }

    function apply() {
        const mode = resolvedMode();
        const base = surfaces[mode];
        const accent = current.palette === 'custom' ? current.custom : palettes.find(palette => palette.id === current.palette)[mode];
        const soft = mix(base.surface, accent, mode === 'dark' ? .14 : .08);
        const backgrounds = [base.surface, base.raised, base.shell, soft];
        let ink = accent;
        for (let step = 1; step <= 100 && backgrounds.some(background => contrast(ink, background) < 4.5); step++) {
            ink = mix(accent, mode === 'dark' ? '#ffffff' : '#000000', step / 100);
        }
        const onAccent = contrast(accent, '#ffffff') >= 4.5 ? '#ffffff' : '#000000';
        const tokens = { ...base, accent, soft, ink, 'on-accent': onAccent };
        for (const [name, value] of Object.entries(tokens)) root.style.setProperty('--ui-' + name, value);
        root.dataset.theme = mode;
        root.dataset.palette = current.palette;
        root.style.colorScheme = mode;
        if (document.readyState === 'complete') updateTabIcon(accent, onAccent);
        return mode;
    }
    window.addEventListener('load', () => {
        if (root.style.getPropertyValue('--ui-accent') !== '#e6007e') {
            updateTabIcon(root.style.getPropertyValue('--ui-accent'), root.style.getPropertyValue('--ui-on-accent'));
        }
    }, { once: true });
    function announce() {
        const mode = apply();
        const detail = Object.freeze({ ...current, resolvedMode: mode });
        listeners.forEach(listener => listener(detail));
        document.dispatchEvent(new CustomEvent('workspace:appearance', { detail }));
    }
    function update(next) {
        if (next.mode === current.mode && next.palette === current.palette && next.custom === current.custom) return;
        current = next;
        announce();
    }
    const api = Object.freeze({
        palettes,
        getSnapshot: () => current,
        getResolvedMode: resolvedMode,
        subscribe(listener) { listeners.add(listener); return () => listeners.delete(listener); },
        set(patch) {
            root.toggleAttribute('data-saved-appearance', true);
            update(normalize({ ...current, ...patch }));
            try { localStorage.setItem(key, JSON.stringify(current)); return true; }
            catch (_) { return false; }
        },
    });
    window.WorkbenchAppearance = api;
    apply();
    window.addEventListener('storage', event => { if (event.key === key || event.key === null) update(read()); });
    if (window.matchMedia) {
        const preference = window.matchMedia('(prefers-color-scheme: dark)');
        const refreshSystem = () => { if (current.mode === 'system') announce(); };
        if (preference.addEventListener) preference.addEventListener('change', refreshSystem);
        else if (preference.addListener) preference.addListener(refreshSystem);
    }

    function mount(zone) {
        const trigger = zone.querySelector('.workbench-appearance__trigger');
        const toolbar = zone.querySelector('.workbench-appearance__toolbar');
        const modes = zone.querySelector('.workbench-appearance__modes');
        const modesButton = zone.querySelector('[data-appearance-modes]');
        const colors = zone.querySelector('.workbench-appearance__colors');
        const colorsButton = zone.querySelector('[data-appearance-colors]');
        const custom = zone.querySelector('[data-appearance-custom]');
        const colorMap = zone.querySelector('[data-appearance-map]');
        const marker = colorMap.querySelector('.workbench-appearance__marker');
        const hue = zone.querySelector('[data-appearance-hue]');
        const notice = zone.querySelector('.workbench-appearance__notice');
        let open = false;
        let colorOpen = false;
        let modeOpen = false;
        let pinned = false;
        let hsv = hexToHsv(api.getSnapshot().custom);

        function setModes(value) {
            modeOpen = value;
            modes.hidden = !value;
            modesButton.setAttribute('aria-expanded', String(value));
            if (value) setColors(false);
        }

        function setColors(value) {
            colorOpen = value;
            colors.hidden = !value;
            colorsButton.setAttribute('aria-expanded', String(value));
            if (value) setModes(false);
        }
        function setOpen(value) {
            open = value;
            zone.dataset.open = String(value);
            trigger.setAttribute('aria-expanded', String(value));
            toolbar.setAttribute('aria-hidden', String(!value));
            toolbar.inert = !value;
            if (!value) { setColors(false); setModes(false); pinned = false; }
        }
        function syncPicker(value, decode = true) {
            if (decode) hsv = hexToHsv(value);
            hue.value = String(Math.round(hsv.h));
            colorMap.style.setProperty('--hue', String(hsv.h));
            marker.style.left = `${hsv.s * 100}%`;
            marker.style.top = `${(1 - hsv.v) * 100}%`;
            colorMap.setAttribute('aria-valuenow', String(Math.round(hsv.v * 100)));
            colorMap.setAttribute('aria-valuetext', value);
            if (document.activeElement !== custom) custom.value = value;
            custom.setAttribute('aria-invalid', 'false');
        }
        function render() {
            const snapshot = api.getSnapshot();
            const mode = api.getResolvedMode();
            zone.querySelectorAll('[data-appearance-mode]').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.appearanceMode === snapshot.mode)));
            zone.querySelectorAll('[data-appearance-palette]').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.appearancePalette === snapshot.palette)));
            zone.querySelectorAll('[data-appearance-palette]:not([data-appearance-palette="custom"])').forEach(button => {
                const palette = palettes.find(item => item.id === button.dataset.appearancePalette);
                button.querySelector('.workbench-appearance__dot').style.background = palette[mode];
            });
            syncPicker(snapshot.palette === 'custom' ? snapshot.custom : palettes.find(item => item.id === snapshot.palette)[mode]);
        }
        function change(patch) {
            if (!api.set(patch)) {
                notice.textContent = 'Applied for this visit. This browser blocks saved preferences.';
                notice.hidden = false;
            } else {
                notice.hidden = true;
            }
        }
        trigger.addEventListener('click', () => { pinned = !pinned; setOpen(pinned); });
        zone.addEventListener('pointerenter', event => { if (event.pointerType === 'mouse') setOpen(true); });
        zone.addEventListener('pointerleave', () => { if (!pinned && !colorOpen && !modeOpen && !zone.contains(document.activeElement)) setOpen(false); });
        zone.addEventListener('focusin', () => setOpen(true));
        zone.addEventListener('focusout', event => {
            if (event.relatedTarget && !zone.contains(event.relatedTarget)) setOpen(false);
        });
        zone.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return;
            event.preventDefault();
            event.stopPropagation();
            if (colorOpen) { setColors(false); colorsButton.focus(); }
            else if (modeOpen) { setModes(false); modesButton.focus(); }
            else { trigger.focus(); setOpen(false); }
        });
        document.addEventListener('pointerdown', event => { if (open && !zone.contains(event.target)) setOpen(false); });
        modesButton.addEventListener('click', () => setModes(!modeOpen));
        colorsButton.addEventListener('click', () => setColors(!colorOpen));
        zone.querySelectorAll('[data-appearance-mode]').forEach(button => button.addEventListener('click', () => change({ mode: button.dataset.appearanceMode })));
        zone.querySelectorAll('[data-appearance-palette]').forEach(button => button.addEventListener('click', () => change({ palette: button.dataset.appearancePalette })));
        custom.addEventListener('input', () => {
            const value = custom.value.toLowerCase();
            const valid = /^#[0-9a-f]{6}$/.test(value);
            custom.setAttribute('aria-invalid', String(!valid));
            if (valid) change({ palette: 'custom', custom: value });
        });
        function chooseHsv() { change({ palette: 'custom', custom: hsvToHex(hsv) }); }
        function pickAt(x, y) {
            const bounds = colorMap.getBoundingClientRect();
            hsv.s = Math.max(0, Math.min(1, (x - bounds.left) / bounds.width));
            hsv.v = 1 - Math.max(0, Math.min(1, (y - bounds.top) / bounds.height));
            chooseHsv();
        }
        colorMap.addEventListener('pointerdown', event => { colorMap.setPointerCapture(event.pointerId); pickAt(event.clientX, event.clientY); });
        colorMap.addEventListener('pointermove', event => { if (colorMap.hasPointerCapture(event.pointerId)) pickAt(event.clientX, event.clientY); });
        colorMap.addEventListener('keydown', event => {
            if (!['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(event.key)) return;
            event.preventDefault();
            if (event.key === 'ArrowLeft') hsv.s = Math.max(0, hsv.s - .02);
            if (event.key === 'ArrowRight') hsv.s = Math.min(1, hsv.s + .02);
            if (event.key === 'ArrowUp') hsv.v = Math.min(1, hsv.v + .02);
            if (event.key === 'ArrowDown') hsv.v = Math.max(0, hsv.v - .02);
            chooseHsv();
        });
        hue.addEventListener('input', () => { hsv.h = Number(hue.value); chooseHsv(); });
        api.subscribe(render);
        render();
    }
    function mountAll() { document.querySelectorAll('[data-workbench-appearance]').forEach(mount); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mountAll, { once: true });
    else mountAll();
})();
