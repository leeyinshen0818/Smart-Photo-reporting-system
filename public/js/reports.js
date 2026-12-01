/**
 * Reports page: View / Year selects and the sales trend bar chart.
 * Display only: no value shown here is computed differently from the server figures.
 */

document.addEventListener('DOMContentLoaded', function () {
    initFilters();
    if (window.reportData && typeof Chart !== 'undefined' && document.getElementById('salesTrendChart')) {
        // Wait for the web font so Chart.js measures axis labels with the real font (no clipped labels).
        const ready = (document.fonts && document.fonts.ready) ? document.fonts.ready : Promise.resolve();
        ready.then(function () { initializeCharts(window.reportData); });
    }
});

/* ---------- Filter bar: View select and the Month view's Year select ---------- */
function initFilters() {
    const view = document.getElementById('reportView');
    if (view) {
        view.addEventListener('change', function () {
            const href = view.options[view.selectedIndex].dataset.href;
            if (href) {
                window.location.href = href;
            }
        });
    }

    // Changing the year keeps the month when that month has sales in the new year,
    // otherwise picks the nearest month that does, so the server never has to reject it.
    const year = document.getElementById('reportYear');
    const month = document.getElementById('reportMonth');
    if (year && month) {
        year.addEventListener('change', function () {
            const valid = (JSON.parse(year.dataset.months || '{}')[year.value]) || [];
            const wanted = parseInt(month.value, 10);
            let best = valid[0];
            valid.forEach(function (m) {
                if (Math.abs(m - wanted) < Math.abs(best - wanted)) {
                    best = m;
                }
            });
            if (best) {
                month.replaceChildren(new Option(String(best).padStart(2, '0'), String(best).padStart(2, '0'), true, true));
            }
            year.form.submit();
        });
    }
}

/* ---------- Money formatting (RM, 2 decimals) ---------- */
function formatRM(value) {
    const n = Number(value) || 0;
    return 'RM ' + n.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function cssVar(name, fallback) {
    const v = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    return v || fallback;
}

/* ---------- Charts ---------- */
function showChartEmpty(canvas) {
    canvas.hidden = true;
    const msg = canvas.parentElement.querySelector('.chart-empty');
    if (msg) {
        msg.hidden = false;
    }
}

function numbers(list) {
    return (list || []).map(function (v) { return Number(v) || 0; });
}

function initializeCharts(data) {
    const fontFamily = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.family = fontFamily;
    Chart.defaults.color = cssVar('--color-text-muted', '#475569');

    // 1. Sales trend: bars (one bar per hour / day / month).
    const trendCanvas = document.getElementById('salesTrendChart');
    if (trendCanvas) {
        const labels = (data.trend && data.trend.labels) || [];
        const values = numbers(data.trend && data.trend.data);
        if (!labels.length || values.every(function (v) { return v === 0; })) {
            showChartEmpty(trendCanvas);
        } else {
            new Chart(trendCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Sales',
                        data: values,
                        backgroundColor: cssVar('--color-chart-bar', '#4f46e5'),
                        hoverBackgroundColor: cssVar('--color-chart-bar-hover', '#4338ca'),
                        borderRadius: 4,
                        maxBarThickness: 56
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (context) { return 'Sales: ' + formatRM(context.parsed.y); }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: cssVar('--color-border', '#e2e8f0') },
                            ticks: { callback: function (value) { return formatRM(value); } }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { autoSkip: true, maxRotation: 0 }
                        }
                    }
                }
            });
        }
    }
}
