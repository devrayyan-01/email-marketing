(function () {
    'use strict';

    var dataElement = document.getElementById('overview-chart-data');
    if (!dataElement || typeof Chart === 'undefined') return;

    var data;
    try { data = JSON.parse(dataElement.textContent); } catch (error) { return; }
    var charts = [];

    function themeColor(name, fallback) {
        var value = getComputedStyle(document.querySelector('.workbench-overview')).getPropertyValue(name).trim();
        return value || fallback;
    }

    function palette() {
        return {
            accent: themeColor('--ui-accent', '#e70085'),
            soft: themeColor('--ui-soft', '#fceaf3'),
            ink: themeColor('--ui-text', '#191727'),
            muted: themeColor('--ui-muted', '#6a6878'),
            line: themeColor('--ui-line', '#e8e4ed'),
            surface: themeColor('--ui-surface', '#ffffff')
        };
    }

    function chartOptions(colors) {
        return {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 240 },
            legend: { labels: { fontColor: colors.muted, boxWidth: 10, padding: 18 } },
            tooltips: { mode: 'index', intersect: false, backgroundColor: colors.ink, titleFontColor: colors.surface, bodyFontColor: colors.surface },
            scales: {
                xAxes: [{ gridLines: { display: false }, ticks: { fontColor: colors.muted, maxRotation: 0, autoSkip: true, maxTicksLimit: 6 } }],
                yAxes: [{ gridLines: { color: colors.line, drawBorder: false }, ticks: { beginAtZero: true, precision: 0, fontColor: colors.muted } }]
            }
        };
    }

    function render() {
        charts.forEach(function (chart) { chart.destroy(); });
        charts = [];
        var colors = palette();
        var growth = document.getElementById('growthChart');
        if (growth) {
            var growthOptions = chartOptions(colors);
            growthOptions.legend.display = false;
            growthOptions.tooltips.callbacks = { label: function (item) { return 'Subscribers: ' + Number(item.yLabel).toLocaleString(); } };
            charts.push(new Chart(growth, {
                type: 'line',
                data: { labels: data.growthLabels, datasets: [{ label: 'Subscribers', data: data.growthValues, borderColor: colors.accent, backgroundColor: colors.soft, borderWidth: 2.5, pointRadius: 0, pointHoverRadius: 5, pointBackgroundColor: colors.accent, lineTension: 0.28, fill: true }] },
                options: growthOptions
            }));
        }
        var comparison = document.getElementById('campaignComparisonChart');
        if (comparison) {
            var comparisonOptions = chartOptions(colors);
            comparisonOptions.scales.xAxes[0].ticks.maxTicksLimit = 6;
            comparisonOptions.scales.xAxes[0].ticks.callback = function (label) { return label.length > 16 ? label.slice(0, 15) + '…' : label; };
            comparisonOptions.tooltips.callbacks = { title: function (items) { return data.campaignLabels[items[0].index]; } };
            charts.push(new Chart(comparison, {
                type: 'bar',
                data: { labels: data.campaignLabels, datasets: [
                    { label: 'Sent', data: data.sent, backgroundColor: colors.accent, borderWidth: 0 },
                    { label: 'Opened', data: data.opened, backgroundColor: '#9e7ad6', borderWidth: 0 },
                    { label: 'Clicked', data: data.clicked, backgroundColor: '#e5bdd9', borderWidth: 0 }
                ] },
                options: comparisonOptions
            }));
        }
    }

    render();
    document.addEventListener('workspace:appearance', render);
})();
