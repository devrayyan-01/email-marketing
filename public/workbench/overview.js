(function () {
    'use strict';

    var dataElement = document.getElementById('overview-chart-data');
    var overview = document.querySelector('.workbench-overview');
    if (!dataElement || !overview || typeof Chart === 'undefined') return;

    var data;
    try { data = JSON.parse(dataElement.textContent); } catch (error) { return; }
    var charts = {};
    var source = new WeakMap();
    function sourceMarkup(node) {
        var copy = node.cloneNode(true);
        var records = copy.matches('.wb-records') ? [copy] : copy.querySelectorAll('.wb-records');
        Array.prototype.forEach.call(records, function (panel) {
            panel.removeAttribute('role');
            panel.removeAttribute('tabindex');
            panel.removeAttribute('style');
        });
        var canvases = copy.matches('canvas') ? [copy] : copy.querySelectorAll('canvas');
        Array.prototype.forEach.call(canvases, function (canvas) {
            canvas.removeAttribute('width');
            canvas.removeAttribute('height');
            canvas.removeAttribute('style');
        });
        return copy.outerHTML;
    }
    Array.prototype.forEach.call(overview.children, function (section) {
        if (!section.classList.contains('overview-intro')) source.set(section, sourceMarkup(section));
        if (section.classList.contains('overview-chart-grid')) {
            Array.prototype.forEach.call(section.children, function (panel) { source.set(panel, sourceMarkup(panel)); });
        }
    });

    function chartSeries(id, value) {
        return JSON.stringify(id === 'growthChart'
            ? [value.growthLabels, value.growthValues]
            : [value.campaignLabels, value.sent, value.opened, value.clicked]);
    }

    function focusKey(node) {
        if (!node || !overview.contains(node)) return null;
        var link = node.closest('a[href]');
        if (link) return { href: link.getAttribute('href'), label: link.getAttribute('aria-label') };
        var records = node.closest('.wb-records');
        if (records) return { records: records.getAttribute('aria-label') };
        return null;
    }

    function restoreFocus(section, key) {
        if (!key) return;
        var target;
        if (key.href) {
            target = Array.prototype.find.call(section.querySelectorAll('a[href]'), function (link) {
                return link.getAttribute('href') === key.href && link.getAttribute('aria-label') === key.label;
            });
            if (!target) target = Array.prototype.find.call(section.querySelectorAll('a[href]'), function (link) {
                return link.getAttribute('href') === key.href;
            });
        } else if (key.records) {
            target = Array.prototype.find.call(section.querySelectorAll('.wb-records'), function (records) {
                return records.getAttribute('aria-label') === key.records;
            });
        }
        if (target) target.focus({ preventScroll: true });
    }

    function reconcile(fragment) {
        if (!fragment || typeof fragment.querySelector !== 'function') return;
        var incoming = fragment.querySelector('.workbench-overview');
        var nextDataElement = fragment.querySelector('#overview-chart-data');
        if (!incoming || !nextDataElement) return;
        var nextData;
        try { nextData = JSON.parse(nextDataElement.textContent); } catch (error) { return; }
        var currentSections = Array.prototype.filter.call(overview.children, function (section) {
            return !section.classList.contains('overview-intro');
        });
        var nextSections = Array.prototype.filter.call(incoming.children, function (section) {
            return !section.classList.contains('overview-intro');
        });
        if (currentSections.length !== nextSections.length || currentSections.some(function (section, index) {
            return section.className !== nextSections[index].className;
        })) return;

        var changedCharts = {};
        var pageScroll = { left: window.scrollX, top: window.scrollY };
        var restoredPanels = [];
        var replaced = false;
        function replaceChanged(section, next) {
            var markup = sourceMarkup(next);
            if (source.get(section) === markup) return;
            replaced = true;
            var active = document.activeElement;
            var key = section.contains(active) ? focusKey(active) : null;
            var scroll = Array.prototype.map.call(section.querySelectorAll('.wb-records'), function (panel) {
                return { top: panel.scrollTop, left: panel.scrollLeft };
            });
            ['growthChart', 'campaignComparisonChart'].forEach(function (id) {
                if (section.querySelector('#' + id)) {
                    if (charts[id]) { charts[id].destroy(); delete charts[id]; }
                    changedCharts[id] = true;
                }
                if (next.querySelector('#' + id)) changedCharts[id] = true;
            });
            var replacement = document.importNode(next, true);
            section.replaceWith(replacement);
            source.set(replacement, markup);
            if (replacement.classList.contains('overview-chart-grid')) {
                Array.prototype.forEach.call(replacement.children, function (panel) { source.set(panel, sourceMarkup(panel)); });
            }
            Array.prototype.forEach.call(replacement.querySelectorAll('.wb-records'), function (panel, position) {
                if (scroll[position]) {
                    restoredPanels.push({ panel: panel, top: scroll[position].top, left: scroll[position].left });
                }
            });
            restoreFocus(replacement, key);
        }
        currentSections.forEach(function (section, index) {
            var next = nextSections[index];
            if (section.classList.contains('overview-chart-grid') &&
                section.children.length === next.children.length) {
                Array.prototype.forEach.call(section.children, function (panel, position) {
                    replaceChanged(panel, next.children[position]);
                });
            } else {
                replaceChanged(section, next);
            }
        });
        ['growthChart', 'campaignComparisonChart'].forEach(function (id) {
            if (chartSeries(id, data) !== chartSeries(id, nextData)) changedCharts[id] = true;
        });
        data = nextData;
        dataElement.textContent = nextDataElement.textContent;
        Object.keys(changedCharts).forEach(renderChart);
        if (replaced) queueMicrotask(function () {
            restoredPanels.forEach(function (item) {
                item.panel.scrollTop = item.top;
                item.panel.scrollLeft = item.left;
            });
            window.scrollTo(pageScroll.left, pageScroll.top);
        });
    }

    function themeColor(name, fallback) {
        return getComputedStyle(overview).getPropertyValue(name).trim() || fallback;
    }

    function palette() {
        return {
            accent: themeColor('--ui-accent', '#e6007e'),
            ink: themeColor('--ui-text', '#191727'),
            muted: themeColor('--ui-muted', '#6a6878'),
            line: themeColor('--ui-line', '#e8e4ed'),
            surface: themeColor('--ui-surface', '#ffffff')
        };
    }

    function rgb(value) {
        var match = value.match(/^#([0-9a-f]{6})$/i);
        if (match) return [0, 2, 4].map(function (index) { return parseInt(match[1].slice(index, index + 2), 16); });
        match = value.match(/^rgba?\(\s*(\d+)[,\s]+(\d+)[,\s]+(\d+)/i);
        return match ? match.slice(1, 4).map(Number) : [230, 0, 126];
    }

    function blend(first, second, ratio) {
        var a = rgb(first), b = rgb(second);
        return 'rgb(' + a.map(function (channel, index) { return Math.round(channel * (1 - ratio) + b[index] * ratio); }).join(',') + ')';
    }

    function gradient(context, top, bottom) {
        var fill = context.createLinearGradient(0, 0, 0, context.canvas.clientHeight || 288);
        fill.addColorStop(0, top);
        fill.addColorStop(1, bottom);
        return fill;
    }

    function chartOptions(colors) {
        return {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 240 },
            legend: { labels: { fontColor: colors.muted, boxWidth: 10, padding: 18, fontSize: 11 } },
            tooltips: { mode: 'index', intersect: false, backgroundColor: colors.ink, titleFontColor: colors.surface, bodyFontColor: colors.surface },
            scales: {
                xAxes: [{ gridLines: { display: false }, ticks: { fontColor: colors.muted, fontSize: 11, maxRotation: 0, autoSkip: true, maxTicksLimit: 6 } }],
                yAxes: [{ gridLines: { color: colors.line, drawBorder: false, zeroLineColor: colors.line }, ticks: { beginAtZero: true, precision: 0, fontColor: colors.muted, fontSize: 11 } }]
            }
        };
    }

    function renderChart(id) {
        if (charts[id]) { charts[id].destroy(); delete charts[id]; }
        var colors = palette();
        var growth = id === 'growthChart' && document.getElementById('growthChart');
        if (growth) {
            var growthOptions = chartOptions(colors);
            growthOptions.legend.display = false;
            growthOptions.tooltips.callbacks = { label: function (item) { return 'Subscribers: ' + Number(item.yLabel).toLocaleString(); } };
            charts.growthChart = new Chart(growth, {
                type: 'line',
                data: { labels: data.growthLabels, datasets: [{
                    label: 'Subscribers', data: data.growthValues, borderColor: colors.accent,
                    backgroundColor: gradient(growth.getContext('2d'), blend(colors.accent, colors.surface, .72), blend(colors.accent, colors.surface, .96)),
                    borderWidth: 2.5, pointRadius: 0, pointHoverRadius: 5, pointBackgroundColor: colors.accent,
                    pointHoverBackgroundColor: colors.surface, pointHoverBorderColor: colors.accent, pointHoverBorderWidth: 2,
                    lineTension: .28, fill: true
                }] },
                options: growthOptions
            });
        }
        var comparison = id === 'campaignComparisonChart' && document.getElementById('campaignComparisonChart');
        if (comparison) {
            var comparisonOptions = chartOptions(colors);
            comparisonOptions.scales.xAxes[0].ticks.maxTicksLimit = 6;
            comparisonOptions.scales.xAxes[0].barPercentage = .78;
            comparisonOptions.scales.xAxes[0].categoryPercentage = .7;
            comparisonOptions.scales.xAxes[0].ticks.callback = function (label) { return label.length > 16 ? label.slice(0, 15) + '…' : label; };
            comparisonOptions.tooltips.callbacks = { title: function (items) { return data.campaignLabels[items[0].index]; } };
            var context = comparison.getContext('2d');
            var second = blend(colors.accent, colors.ink, .35);
            var third = blend(colors.accent, colors.surface, .45);
            charts.campaignComparisonChart = new Chart(comparison, {
                type: 'bar',
                data: { labels: data.campaignLabels, datasets: [
                    { label: 'Sent', data: data.sent, backgroundColor: gradient(context, blend(colors.accent, colors.surface, .18), blend(colors.accent, colors.ink, .12)), borderWidth: 0 },
                    { label: 'Opened', data: data.opened, backgroundColor: gradient(context, blend(second, colors.surface, .18), second), borderWidth: 0 },
                    { label: 'Clicked', data: data.clicked, backgroundColor: gradient(context, blend(third, colors.surface, .1), third), borderWidth: 0 }
                ] },
                options: comparisonOptions
            });
        }
    }

    function render() {
        renderChart('growthChart');
        renderChart('campaignComparisonChart');
    }

    render();
    document.addEventListener('workspace:appearance', render);
    document.addEventListener('workspace:overview-updated', function (event) {
        reconcile(event.detail && event.detail.fragment);
    });
})();
