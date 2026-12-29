<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

require __DIR__ . '/../src/layout.php';

$headerBadge = '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-mono bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">
    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
    <span>MQTT Active</span>
</span>';

renderLayoutStart('System Overview', 'overview', $headerBadge);
?>
    <!-- Gateway & Sensor Cards -->
    <section class="grid grid-cols-1 lg:grid-cols-4 gap-4">
        <div class="bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 border-l-4 border-l-slate-500 rounded-lg p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-[11px] font-mono uppercase tracking-wider text-slate-400">Gateway</p>
                    <h2 class="text-base font-semibold mt-0.5">ESP32 Thing</h2>
                    <p class="text-xs font-mono text-slate-500 dark:text-slate-400 mt-1">esp32-gateway-01</p>
                </div>
                <span class="px-2 py-0.5 rounded text-[11px] font-mono bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">ONLINE</span>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs font-mono text-slate-500 dark:text-slate-400">
                <span>Wi-Fi · MQTT</span>
                <span id="summaryRatio">-/- Online</span>
            </div>
        </div>

        <div id="sensorGrid" class="lg:col-span-3 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
            <p class="text-sm font-mono text-slate-400">Memuat sensor...</p>
        </div>
    </section>

    <!-- Prominent Comparison Charts (ApexCharts) -->
    <section class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xs font-mono font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Telemetry Comparison</h2>
            <div class="flex items-center gap-2">
                <label for="rangeSelect" class="text-xs font-mono uppercase text-slate-500 dark:text-slate-400">Rentang</label>
                <select id="rangeSelect" class="px-3 py-1.5 text-xs font-mono border border-slate-300 dark:border-slate-700 rounded-md bg-white dark:bg-slate-900 focus:outline-none">
                    <option value="-15m">15 Menit</option>
                    <option value="-1h" selected>1 Jam</option>
                    <option value="-6h">6 Jam</option>
                    <option value="-24h">24 Jam</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-5">
                <h3 class="text-xs font-mono font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">Suhu Semua Sensor (°C)</h3>
                <div id="compareTempChart" class="h-80"></div>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-5">
                <h3 class="text-xs font-mono font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">Kelembaban Semua Sensor (%)</h3>
                <div id="compareHumChart" class="h-80"></div>
            </div>
        </div>
    </section>

    <!-- Telemetry Statistics & Recent Events -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-4">
                <p class="text-[11px] font-mono uppercase text-slate-400">Data Points</p>
                <p id="statPoints" class="text-2xl font-mono font-semibold mt-1">-</p>
                <p class="text-[11px] font-mono text-emerald-500 mt-1">InfluxDB</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-4">
                <p class="text-[11px] font-mono uppercase text-slate-400">Data Interval</p>
                <p class="text-2xl font-mono font-semibold mt-1">5s</p>
                <p class="text-[11px] font-mono text-slate-400 mt-1">Configured</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-4">
                <p class="text-[11px] font-mono uppercase text-slate-400">Online Sensors</p>
                <p id="statOnline" class="text-2xl font-mono font-semibold mt-1">-/-</p>
                <p class="text-[11px] font-mono text-slate-400 mt-1">Active nodes</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-4">
                <p class="text-[11px] font-mono uppercase text-slate-400">Firmware</p>
                <p id="statFirmware" class="text-2xl font-mono font-semibold mt-1">v-</p>
                <p class="text-[11px] font-mono text-sky-500 mt-1">GitHub OTA</p>
            </div>
        </div>

        <div class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-xs font-mono font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">Recent Events</h3>
                <span class="text-[11px] font-mono text-slate-400">8 kejadian terakhir</span>
            </div>
            <div id="recentEventsList" class="divide-y divide-slate-100 dark:divide-slate-800 text-xs font-mono">
                <p class="py-2 text-slate-400">Memuat event...</p>
            </div>
        </div>
    </section>

    <script>
        const rangeSelect      = document.getElementById('rangeSelect');
        const summaryRatio     = document.getElementById('summaryRatio');
        const sensorGrid       = document.getElementById('sensorGrid');
        const statPoints       = document.getElementById('statPoints');
        const statOnline       = document.getElementById('statOnline');
        const statFirmware     = document.getElementById('statFirmware');
        const recentEventsList = document.getElementById('recentEventsList');

        const PALETTE = ['#f43f5e', '#38bdf8', '#10b981', '#f59e0b', '#a855f7', '#ec4899'];

        function calcHeatIndex(tC, rh) {
            if (tC < 27 || rh < 40) return tC;
            const tF = (tC * 9 / 5) + 32;
            const hiF = -42.379 + 2.04901523 * tF + 10.14333127 * rh
                - 0.22475541 * tF * rh - 0.00683783 * tF * tF
                - 0.05481717 * rh * rh + 0.00122874 * tF * tF * rh
                + 0.00085282 * tF * rh * rh - 0.00000199 * tF * tF * rh * rh;
            return (hiF - 32) * 5 / 9;
        }

        function createApexChart(elId, unit) {
            const chart = new ApexCharts(document.getElementById(elId), {
                chart: {
                    type: 'area',
                    height: 310,
                    background: 'transparent',
                    animations: { enabled: false },
                    toolbar: { show: true, tools: { download: false, selection: true, zoom: true, zoomin: true, zoomout: true, pan: true, reset: true } }
                },
                theme: { mode: 'dark' },
                colors: PALETTE,
                stroke: { curve: 'smooth', width: 2.5 },
                fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.28, opacityTo: 0.02 } },
                dataLabels: { enabled: false },
                grid: { borderColor: 'rgba(148, 163, 184, 0.12)', strokeDashArray: 3 },
                xaxis: { type: 'datetime', labels: { datetimeUTC: false, style: { colors: '#64748b', fontFamily: 'monospace', fontSize: '10px' } } },
                yaxis: { labels: { style: { colors: '#64748b', fontFamily: 'monospace', fontSize: '11px' }, formatter: v => v !== null ? `${v.toFixed(1)}${unit}` : '' } },
                markers: { size: 0, hover: { size: 5 } },
                tooltip: { theme: 'dark', shared: true, intersect: false, x: { format: 'dd MMM HH:mm:ss' } },
                legend: { labels: { colors: '#94a3b8' }, fontFamily: 'monospace', fontSize: '11px' },
                series: []
            });
            chart.render();
            return chart;
        }

        const compareTempChart = createApexChart('compareTempChart', '°C');
        const compareHumChart  = createApexChart('compareHumChart', '%');

        window.addEventListener('themechange', (e) => {
            const mode = e.detail.dark ? 'dark' : 'light';
            compareTempChart.updateOptions({ theme: { mode }, tooltip: { theme: mode } });
            compareHumChart.updateOptions({ theme: { mode }, tooltip: { theme: mode } });
        });

        async function fetchOverview() {
            const range = rangeSelect.value;
            try {
                const res = await fetch(`/api/overview.php?range=${encodeURIComponent(range)}`);
                if (!res.ok) return;
                const data = await res.json();

                summaryRatio.textContent = `${data.summary.online}/${data.summary.total} Online`;

                if (!data.devices.length) {
                    sensorGrid.innerHTML = '<p class="text-sm text-slate-500">Belum ada perangkat terdaftar.</p>';
                    return;
                }

                sensorGrid.innerHTML = data.devices.map(d => {
                    const isOnline = d.status === 'online';
                    const badge = isOnline
                        ? '<span class="px-2 py-0.5 rounded text-[11px] font-mono bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">ONLINE</span>'
                        : '<span class="px-2 py-0.5 rounded text-[11px] font-mono bg-red-500/10 text-red-500 border border-red-500/20">OFFLINE</span>';

                    const tempNum = d.temperature !== null ? Number(d.temperature) : null;
                    const temp = tempNum !== null ? tempNum.toFixed(1) : '--.-';
                    const hum  = d.humidity !== null ? Number(d.humidity).toFixed(1) : '--.-';
                    const hi   = (tempNum !== null && d.humidity !== null)
                        ? `Terasa ${calcHeatIndex(tempNum, Number(d.humidity)).toFixed(1)}°C`
                        : '';
                    const pct = tempNum !== null ? Math.min(100, Math.max(0, (tempNum / 40) * 100)) : 0;
                    const barColor = tempNum === null ? 'bg-slate-600' : (tempNum >= 32 ? 'bg-rose-500' : (tempNum >= 28 ? 'bg-amber-500' : 'bg-emerald-500'));

                    return `
                        <a href="/index.php?device=${encodeURIComponent(d.device_uid)}"
                           class="block bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-slate-400 dark:hover:border-slate-600 rounded-lg p-5 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="font-semibold text-sm">${d.name}</h3>
                                    <p class="text-xs font-mono text-slate-500 dark:text-slate-400 capitalize">${d.location || d.device_uid}</p>
                                </div>
                                ${badge}
                            </div>
                            <div class="mt-4 flex items-baseline justify-between pt-3 border-t border-slate-100 dark:border-slate-800">
                                <div>
                                    <span class="text-2xl font-mono font-semibold tabular-nums">${temp}</span>
                                    <span class="text-xs font-mono text-slate-400">°C</span>
                                    ${hi ? `<p class="text-[11px] font-mono text-slate-400 mt-0.5 tabular-nums">${hi}</p>` : ''}
                                </div>
                                <div class="text-right">
                                    <span class="text-sm font-mono text-sky-500 tabular-nums">${hum}%</span>
                                    <p class="text-[10px] font-mono text-slate-400">Humidity</p>
                                </div>
                            </div>
                            <div class="mt-3 h-1 w-full bg-slate-200 dark:bg-slate-800 rounded-full overflow-hidden">
                                <div class="h-full ${barColor} transition-all duration-300" style="width: ${pct.toFixed(0)}%"></div>
                            </div>
                        </a>
                    `;
                }).join('');

                const series = data.series || {};
                const tempSeries = data.devices.map(d => ({
                    name: d.name,
                    data: (series[d.device_uid] || []).map(p => [new Date(p.time).getTime(), p.temperature])
                }));
                const humSeries = data.devices.map(d => ({
                    name: d.name,
                    data: (series[d.device_uid] || []).map(p => [new Date(p.time).getTime(), p.humidity])
                }));

                compareTempChart.updateSeries(tempSeries);
                compareHumChart.updateSeries(humSeries);

                const totalPts = Object.values(series).reduce((sum, arr) => sum + arr.length, 0);
                statPoints.textContent   = totalPts.toLocaleString('id-ID');
                statOnline.textContent   = `${data.summary.online}/${data.summary.total}`;
                statFirmware.textContent = `v${data.firmware_version || '1.1.2'}`;

                if (data.recent_events && data.recent_events.length) {
                    recentEventsList.innerHTML = data.recent_events.map(ev => {
                        const badge = ev.status === 'online'
                            ? '<span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">ONLINE</span>'
                            : '<span class="px-2 py-0.5 rounded bg-red-500/10 text-red-500 border border-red-500/20">OFFLINE</span>';
                        return `<div class="py-2 flex items-center justify-between gap-2">
                            <span>${ev.device_uid} <span class="text-slate-400">• ${ev.recorded_at}</span></span>
                            ${badge}
                        </div>`;
                    }).join('');
                } else {
                    recentEventsList.innerHTML = '<p class="py-2 text-slate-400">Belum ada event.</p>';
                }
            } catch (err) {
                console.error('Gagal memuat overview:', err);
            }
        }

        rangeSelect.addEventListener('change', fetchOverview);
        fetchOverview();
        setInterval(fetchOverview, 5000);
    </script>
<?php renderLayoutEnd(); ?>
