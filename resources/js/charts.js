import Chart from 'chart.js/auto';

/**
 * Render grafik Chart.js pada elemen canvas tertentu.
 */
export function renderChart(canvasId, { type = 'bar', labels = [], data = [], label = 'Jumlah', colors = ['#2563EB'] } = {}) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) {
        return null;
    }

    Chart.getChart(canvas)?.destroy();

    return new Chart(canvas, {
        type,
        data: {
            labels,
            datasets: [
                {
                    label,
                    data,
                    backgroundColor: colors,
                    borderColor: type === 'line' ? '#2563EB' : colors,
                    borderWidth: type === 'line' ? 2 : 0,
                    borderRadius: type === 'bar' ? 8 : 0,
                    tension: 0.3,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: type === 'doughnut',
                    position: 'bottom',
                },
            },
            scales: type === 'doughnut' ? {} : {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 },
                },
            },
        },
    });
}

/**
 * Muat data grafik dashboard dari endpoint JSON dan render sesuai canvas yang tersedia.
 */
export async function loadDashboardCharts(url) {
    const response = await fetch(url, {
        headers: { Accept: 'application/json' },
    });

    if (!response.ok) {
        return;
    }

    const payload = await response.json();

    if (payload.monthly_trend) {
        renderChart('chart-monthly-trend', {
            type: 'line',
            labels: payload.monthly_trend.labels,
            data: payload.monthly_trend.data,
            label: 'Jumlah Izin',
            colors: ['rgba(37, 99, 235, 0.14)'],
        });
    }

    if (payload.type_split) {
        renderChart('chart-type-split', {
            type: 'doughnut',
            labels: payload.type_split.labels,
            data: payload.type_split.data,
            colors: ['#2563EB', '#F59E0B'],
        });
    }

    if (payload.by_division) {
        renderChart('chart-by-division', {
            type: 'bar',
            labels: payload.by_division.labels,
            data: payload.by_division.data,
            label: 'Izin Bulan Ini',
            colors: ['#2563EB'],
        });
    }

    if (payload.member_comparison) {
        renderChart('chart-member-comparison', {
            type: 'bar',
            labels: payload.member_comparison.labels,
            data: payload.member_comparison.data,
            label: 'Izin Bulan Ini',
            colors: ['#314FAF'],
        });
    }

    if (payload.users_by_division) {
        renderChart('chart-users-by-division', {
            type: 'bar',
            labels: payload.users_by_division.labels,
            data: payload.users_by_division.data,
            label: 'Pengguna Aktif',
            colors: ['#2563EB'],
        });
    }

    if (payload.account_status) {
        renderChart('chart-account-status', {
            type: 'doughnut',
            labels: payload.account_status.labels,
            data: payload.account_status.data,
            colors: ['#059669', '#6B7280'],
        });
    }
}

window.Chart = Chart;
window.renderChart = renderChart;
window.loadDashboardCharts = loadDashboardCharts;
