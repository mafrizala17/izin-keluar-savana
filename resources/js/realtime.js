const realtimeTables = new Set();
let chartRefreshTimer = null;

/**
 * Daftarkan instance DataTables untuk pembaruan otomatis berkala (polling 8 detik).
 */
export function registerRealtimeTable(table, intervalMs = 8000) {
    if (!table) {
        return;
    }

    realtimeTables.add(table);

    if (realtimeTables.size === 1) {
        window.setInterval(() => {
            if (document.hidden) {
                return;
            }

            realtimeTables.forEach((dt) => {
                dt.ajax?.reload(null, false);
            });
        }, intervalMs);
    }
}

/**
 * Daftarkan pembaruan berkala grafik dashboard (polling 10 detik).
 */
export function registerRealtimeCharts(url, intervalMs = 10000) {
    if (!url || chartRefreshTimer !== null) {
        return;
    }

    chartRefreshTimer = window.setInterval(() => {
        if (document.hidden) {
            return;
        }

        window.loadDashboardCharts?.(url);
    }, intervalMs);
}

window.registerRealtimeTable = registerRealtimeTable;
window.registerRealtimeCharts = registerRealtimeCharts;
