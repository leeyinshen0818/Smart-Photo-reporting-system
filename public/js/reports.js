/**
 * Reports Page Logic
 * Handles charts and data filtering
 */

document.addEventListener('DOMContentLoaded', function () {
    // Initialize Daily Filter if present
    const dayFilter = document.getElementById('dayFilter');
    if (dayFilter) {
        const selectedValue = dayFilter.value;
        filterDailySales(selectedValue);
    }

    // Initialize Charts if data is available
    if (window.reportData) {
        initializeCharts(window.reportData);
    }
});

function toggleDailyBreakdown() {
    const content = document.getElementById('dailyBreakdownContent');
    const icon = document.getElementById('toggleIcon');

    if (content.style.display === 'none') {
        content.style.display = 'block';
        icon.textContent = '▼';
    } else {
        content.style.display = 'none';
        icon.textContent = '▶';
    }
}

function filterDailySales(selectedDate) {
    const rows = document.querySelectorAll('.sale-row, .daily-subtotal');
    let currentDate = '';
    let dailyTotal = 0;
    let filteredTotal = 0;  // Track total for filtered rows
    let lastSubtotalRow = null;

    rows.forEach(row => {
        if (selectedDate === 'all' || row.dataset.date === selectedDate) {
            row.style.display = '';

            if (row.classList.contains('sale-row')) {
                const amount = parseFloat(row.querySelector('td:last-child').textContent.replace(/,/g, ''));
                filteredTotal += amount;  // Add to filtered total

                if (currentDate !== row.dataset.date) {
                    if (lastSubtotalRow) {
                        lastSubtotalRow.querySelector('td:last-child').textContent =
                            dailyTotal.toFixed(2);
                    }
                    currentDate = row.dataset.date;
                    dailyTotal = amount;
                } else {
                    dailyTotal += amount;
                }
            } else if (row.classList.contains('daily-subtotal')) {
                lastSubtotalRow = row;
                // Hide subtotals if filtering by specific day (except the relevant one, but logic below handles cleaner)
                if (selectedDate !== 'all') {
                    row.style.display = 'none'; // Hide all subtotals when filtering specific day
                }
            }
        } else {
            row.style.display = 'none';
        }
    });

    // Update the last day's total (only if showing all)
    if (lastSubtotalRow && selectedDate === 'all') {
        lastSubtotalRow.querySelector('td:last-child').textContent =
            dailyTotal.toFixed(2);
    }

    // Update the monthly/filtered total row
    const monthlyTotalRow = document.querySelector('.daily-total');
    if (monthlyTotalRow) {
        const totalLabel = monthlyTotalRow.querySelector('td:first-child');
        const totalAmount = monthlyTotalRow.querySelector('td:last-child');

        if (selectedDate === 'all') {
            totalLabel.innerHTML = '<strong>Monthly Total</strong>';
            // Use the original monthly total
            if (totalAmount.hasAttribute('data-original-total')) {
                totalAmount.innerHTML = '<strong>' + totalAmount.getAttribute('data-original-total') + '</strong>';
            }
        } else {
            totalLabel.innerHTML = '<strong>Daily Total</strong>';
            totalAmount.innerHTML = '<strong>' + filteredTotal.toFixed(2) + '</strong>';
        }
    }
}

// Chart Configuration and Initialization
function initializeCharts(data) {
    // 1. Sales Trend Chart (Line)
    if (document.getElementById('salesTrendChart')) {
        const ctxTrend = document.getElementById('salesTrendChart').getContext('2d');
        new Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: data.trend.labels,
                datasets: [{
                    label: 'Total Sales (RM)',
                    data: data.trend.data,
                    borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79, 70, 229, 0.1)',
                    borderWidth: 2,
                    tension: 0.3,
                    fill: true,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#4f46e5',
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function (context) {
                                return 'Sales: RM ' + context.parsed.y.toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            borderDash: [2, 4],
                            color: '#f3f4f6'
                        },
                        ticks: {
                            callback: function (value) {
                                return 'RM ' + value;
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                }
            }
        });
    }

    // 2. Category Distribution (Doughnut)
    if (document.getElementById('categoryChart')) {
        const ctxCat = document.getElementById('categoryChart').getContext('2d');
        new Chart(ctxCat, {
            type: 'doughnut',
            data: {
                labels: data.categories.labels,
                datasets: [{
                    data: data.categories.data,
                    backgroundColor: [
                        '#4f46e5', '#10b981', '#f59e0b', '#ef4444',
                        '#8b5cf6', '#ec4899', '#6366f1', '#14b8a6'
                    ],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            padding: 15,
                            font: {
                                size: 11
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                let value = context.parsed;
                                let total = context.dataset.data.reduce((a, b) => a + b, 0);
                                let percentage = ((value / total) * 100).toFixed(1) + '%';
                                return label + 'RM ' + value.toFixed(2) + ' (' + percentage + ')';
                            }
                        }
                    }
                },
                layout: {
                    padding: 10
                }
            }
        });
    }

    // 3. Payment Method (Pie)
    if (document.getElementById('paymentChart')) {
        const ctxPay = document.getElementById('paymentChart').getContext('2d');
        new Chart(ctxPay, {
            type: 'pie',
            data: {
                labels: ['Cash', 'QR'],
                datasets: [{
                    data: [data.payment.cash, data.payment.qr],
                    backgroundColor: ['#10b981', '#3b82f6'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            padding: 15
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                let value = context.parsed;
                                let total = context.dataset.data.reduce((a, b) => a + b, 0);
                                let percentage = ((value / total) * 100).toFixed(1) + '%';
                                return label + 'RM ' + value.toFixed(2) + ' (' + percentage + ')';
                            }
                        }
                    }
                }
            }
        });
    }
}
