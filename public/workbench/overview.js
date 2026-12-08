(function () {
    'use strict';

    var dataElement = document.getElementById('overview-chart-data');
    var overview = document.querySelector('.workbench-overview');
    if (!dataElement || !overview || typeof Chart === 'undefined') return;

    var data;
    try { data = JSON.parse(dataElement.textContent); } catch (error) { return; }
    var charts = [];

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
                data: { labels: data.growthLabels, datasets: [{
                    label: 'Subscribers', data: data.growthValues, borderColor: colors.accent,
                    backgroundColor: gradient(growth.getContext('2d'), blend(colors.accent, colors.surface, .72), blend(colors.accent, colors.surface, .96)),
                    borderWidth: 2.5, pointRadius: 0, pointHoverRadius: 5, pointBackgroundColor: colors.accent,
                    pointHoverBackgroundColor: colors.surface, pointHoverBorderColor: colors.accent, pointHoverBorderWidth: 2,
                    lineTension: .28, fill: true
                }] },
                options: growthOptions
            }));
        }
        var comparison = document.getElementById('campaignComparisonChart');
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
            charts.push(new Chart(comparison, {
                type: 'bar',
                data: { labels: data.campaignLabels, datasets: [
                    { label: 'Sent', data: data.sent, backgroundColor: gradient(context, blend(colors.accent, colors.surface, .18), blend(colors.accent, colors.ink, .12)), borderWidth: 0 },
                    { label: 'Opened', data: data.opened, backgroundColor: gradient(context, blend(second, colors.surface, .18), second), borderWidth: 0 },
                    { label: 'Clicked', data: data.clicked, backgroundColor: gradient(context, blend(third, colors.surface, .1), third), borderWidth: 0 }
                ] },
                options: comparisonOptions
            }));
        }
    }

    render();
    document.addEventListener('workspace:appearance', render);
})();
