export function displayGeography(region, code, zoom = 1) {
    const select = region.querySelector('[data-geo-country]');
    select.value = code;
    if (select.selectedIndex < 0) select.selectedIndex = 0;
    const option = select.selectedOptions[0];
    const {x, y, span, leads, sent, delivered} = option.dataset;
    const width = Math.max(4, Math.min(360, Number(span) / zoom));
    const height = width / 2;
    const left = Math.max(0, Math.min(360 - width, Number(x) - width / 2));
    const top = Math.max(0, Math.min(180 - height, Number(y) - height / 2));
    region.dataset.geoZoom = String(Number(span) / width);
    const map = region.querySelector('[data-geo-map]');
    map.setAttribute('viewBox', [left, top, width, height].join(' '));
    map.setAttribute('aria-label', 'Lead locations: ' + option.textContent.trim());
    const pattern = map.querySelector('pattern');
    pattern.setAttribute('patternTransform', 'scale(' + width / 360 + ')');
    for (const pin of map.querySelectorAll('[data-country-pin]')) {
        pin.setAttribute('r', 2.5 * width / 360);
        pin.classList.toggle('is-selected', pin.dataset.countryPin === select.value);
    }
    const rates = {share:[Number(leads), Number(region.dataset.allLeads)], delivery:[Number(delivered), Number(sent)]};
    for (const stat of region.querySelectorAll('[data-geo-stat]')) {
        const [count, total] = rates[stat.dataset.geoStat];
        const rate = total ? Math.round(count * 100 / total) : null;
        stat.querySelector('[data-geo-value]').textContent = rate === null ? '\u2014' : rate + '%';
        const arc = stat.querySelector('.geo-gauge-fill');
        arc.setAttribute('stroke-dasharray', (rate || 0) + ' 100');
        arc.setAttribute('opacity', rate ? '1' : '0');
    }
    region.querySelector('[data-geo-leads]').textContent = Number(leads).toLocaleString();
    region.querySelector('[data-geo-sent]').textContent = Number(sent).toLocaleString();
    region.querySelector('[data-zoom=".5"]').disabled = width >= 360;
    region.querySelector('[data-zoom="2"]').disabled = width <= 4;
}

document.addEventListener('change', event => {
    if (event.target.matches('[data-geo-country]')) {
        displayGeography(event.target.closest('.dashboard-geography'), event.target.value);
    }
});
document.addEventListener('click', event => {
    const target = event.target.closest('[data-zoom],[data-country-pin]');
    const region = target?.closest('.dashboard-geography');
    if (!region) return;
    if (target.hasAttribute('data-country-pin')) {
        displayGeography(region, target.dataset.countryPin);
    } else {
        const zoom = Number(region.dataset.geoZoom || 1) * Number(target.dataset.zoom);
        displayGeography(region, region.querySelector('select').value, zoom);
    }
});
