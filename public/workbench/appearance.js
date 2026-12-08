/* Loaded in the document head so saved appearance is applied before paint. */
(function () {
    'use strict';

    if (window.WorkbenchAppearance) return;

    const key = 'sendportal:appearance';
    const palettes = Object.freeze([
        { id: 'cyan', light: '#0891b2', dark: '#22d3ee' },
        { id: 'pink', light: '#e6007e', dark: '#f02c94' },
        { id: 'blue', light: '#0c66e4', dark: '#579dff' },
        { id: 'violet', light: '#6d28d9', dark: '#b794f6' },
        { id: 'teal', light: '#0f766e', dark: '#4fd1c5' },
        { id: 'graphite', light: '#475569', dark: '#b8c4d5' },
    ].map(Object.freeze));
    const surfaces = {
        light: { shell: '#f7f7fa', surface: '#ffffff', raised: '#f0edf3', text: '#27222f', muted: '#645b6d', line: '#e4dfe8', danger: '#b4233a', success: '#167348' },
        dark: { shell: '#0e0c12', surface: '#19161f', raised: '#25212e', text: '#f0edf4', muted: '#b9afc5', line: '#3e3548', danger: '#ffb0b7', success: '#53d895' },
    };
    const root = document.documentElement;
    const rgb = color => color.slice(1).match(/../g).map(value => parseInt(value, 16));
    const mix = (a, b, fraction) => '#' + rgb(a).map((value, i) => Math.round(value + (rgb(b)[i] - value) * fraction).toString(16).padStart(2, '0')).join('');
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
        try { return normalize(JSON.parse(localStorage.getItem(key))); }
        catch (_) { return normalize(null); }
    }
    let current = read();
    const listeners = new Set();

    function resolvedMode() { return current.mode === 'system' ? systemMode() : current.mode; }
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
        return mode;
    }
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
        const colors = zone.querySelector('.workbench-appearance__colors');
        const colorsButton = zone.querySelector('[data-appearance-colors]');
        const custom = zone.querySelector('[data-appearance-custom]');
        const notice = zone.querySelector('.workbench-appearance__notice');
        let open = false;
        let colorOpen = false;

        function setColors(value) {
            colorOpen = value;
            colors.hidden = !value;
            colorsButton.setAttribute('aria-expanded', String(value));
        }
        function setOpen(value) {
            open = value;
            zone.dataset.open = String(value);
            trigger.setAttribute('aria-expanded', String(value));
            toolbar.setAttribute('aria-hidden', String(!value));
            toolbar.inert = !value;
            if (!value) setColors(false);
        }
        function render() {
            const snapshot = api.getSnapshot();
            const mode = api.getResolvedMode();
            zone.querySelectorAll('[data-appearance-mode]').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.appearanceMode === mode)));
            zone.querySelectorAll('[data-appearance-palette]').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.appearancePalette === snapshot.palette)));
            zone.querySelectorAll('[data-appearance-palette]:not([data-appearance-palette="custom"])').forEach(button => {
                const palette = palettes.find(item => item.id === button.dataset.appearancePalette);
                button.querySelector('.workbench-appearance__dot').style.background = palette[mode];
            });
            custom.value = snapshot.custom;
            zone.querySelector('.workbench-appearance__custom-ball').style.background = snapshot.custom;
            zone.querySelector('[data-appearance-custom-row]').dataset.selected = String(snapshot.palette === 'custom');
        }
        function change(patch) {
            if (!api.set(patch)) {
                notice.textContent = 'Applied for this visit. This browser blocks saved preferences.';
                notice.hidden = false;
            } else {
                notice.hidden = true;
            }
        }
        trigger.addEventListener('click', () => setOpen(true));
        zone.addEventListener('pointerenter', event => { if (event.pointerType === 'mouse') setOpen(true); });
        zone.addEventListener('pointerleave', () => { if (!colorOpen && !zone.contains(document.activeElement)) setOpen(false); });
        zone.addEventListener('focusin', () => setOpen(true));
        zone.addEventListener('focusout', event => {
            if (event.relatedTarget && !zone.contains(event.relatedTarget)) setOpen(false);
        });
        zone.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return;
            event.preventDefault();
            event.stopPropagation();
            if (colorOpen) { setColors(false); colorsButton.focus(); }
            else { trigger.focus(); setOpen(false); }
        });
        document.addEventListener('pointerdown', event => { if (open && !zone.contains(event.target)) setOpen(false); });
        colorsButton.addEventListener('click', () => setColors(!colorOpen));
        zone.querySelectorAll('[data-appearance-mode]').forEach(button => button.addEventListener('click', () => change({ mode: button.dataset.appearanceMode })));
        zone.querySelectorAll('[data-appearance-palette]').forEach(button => button.addEventListener('click', () => change({ palette: button.dataset.appearancePalette })));
        custom.addEventListener('click', () => change({ palette: 'custom' }));
        custom.addEventListener('input', () => change({ palette: 'custom', custom: custom.value }));
        custom.addEventListener('change', () => change({ palette: 'custom', custom: custom.value }));
        api.subscribe(render);
        render();
    }
    function mountAll() { document.querySelectorAll('[data-workbench-appearance]').forEach(mount); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mountAll, { once: true });
    else mountAll();
})();
