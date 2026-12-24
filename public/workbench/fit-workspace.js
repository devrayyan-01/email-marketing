// Keep scrollable work areas below the real header and controls at any zoom level.
(() => {
    const panel = document.querySelector('[data-fit-workspace]');
    if (!panel) return;
    const main = panel.closest('main');
    const resize = () => {
        const top = panel.getBoundingClientRect().top + window.scrollY;
        panel.style.setProperty('--available-height', Math.floor(window.innerHeight - top - Math.max(16,parseFloat(getComputedStyle(main).paddingBottom)) - 2) + 'px');
    };
    const observer = new ResizeObserver(resize);
    for (let item = panel; item && item.id !== 'workspace-main'; item = item.parentElement) {
        for (let sibling = item.previousElementSibling; sibling; sibling = sibling.previousElementSibling) {
            observer.observe(sibling);
        }
    }
    const header = document.querySelector('.wb-header');
    if (header) observer.observe(header);
    document.addEventListener('workspace:page-updated',resize);
    window.addEventListener('resize', resize);
    window.addEventListener('pageshow', resize);
    document.fonts.ready.then(resize);
    resize();
})();
