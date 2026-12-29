<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/layout.php';
$config = require __DIR__ . '/../src/config.php';
$pdo = getDbConnection($config);

$devices = $pdo->query('SELECT device_uid, name, location, status, last_seen FROM devices ORDER BY id ASC')->fetchAll();
$activeDevice = $_GET['device'] ?? ($devices[0]['device_uid'] ?? 'esp32-thing-01');

$headerBadge = '<span id="statusBadge" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-mono uppercase bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
    <span id="statusDot" class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
    <span id="statusText">Checking...</span>
</span>';

renderLayoutStart('Detail Telemetry', 'detail', $headerBadge);
?>
    <!-- Control Bar -->
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-4 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <label for="deviceSelect" class="text-xs font-mono uppercase text-slate-500 dark:text-slate-400">Perangkat</label>
            <select id="deviceSelect" class="px-3 py-1.5 text-sm border border-slate-300 dark:border-slate-700 rounded-md bg-white dark:bg-slate-800 focus:outline-none">
                <?php foreach ($devices as $d): ?>
                    <option value="<?= htmlspecialchars($d['device_uid']) ?>" <?= $d['device_uid'] === $activeDevice ? 'selected' : '' ?>>
                        <?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['device_uid']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="rangeSelect" class="text-xs font-mono uppercase text-slate-500 dark:text-slate-400">Rentang</label>
            <select id="rangeSelect" class="px-3 py-1.5 text-xs font-mono border border-slate-300 dark:border-slate-700 rounded-md bg-white dark:bg-slate-800 focus:outline-none">
                <option value="-15m">15 Menit</option>
                <option value="-1h" selected>1 Jam</option>
                <option value="-6h">6 Jam</option>
                <option value="-24h">24 Jam</option>
            </select>
        </div>
    </section>

    <!-- Primary Readouts -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-rose-500 rounded-lg p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-mono uppercase tracking-wider text-slate-500 dark:text-slate-400">Suhu Saat Ini</p>
                <span id="tempAlertBadge" class="hidden px-2 py-0.5 rounded text-[11px] font-mono uppercase font-semibold"></span>
            </div>
            <div class="mt-2 flex items-baseline gap-1">
                <span id="tempValue" class="text-4xl font-semibold font-mono tracking-tight">--.-</span>
                <span class="text-lg text-slate-400 font-mono">°C</span>
                <span id="heatIndexValue" class="ml-2 text-xs font-mono text-slate-400"></span>
            </div>
            <p id="tempStats" class="mt-3 text-xs font-mono text-slate-500 dark:text-slate-400">Min: -- | Max: -- | Avg: --</p>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-sky-500 rounded-lg p-5">
            <p class="text-xs font-mono uppercase tracking-wider text-slate-500 dark:text-slate-400">Kelembaban</p>
            <div class="mt-2 flex items-baseline gap-1">
                <span id="humValue" class="text-4xl font-semibold font-mono tracking-tight">--.-</span>
                <span class="text-lg text-slate-400 font-mono">%</span>
            </div>
            <p id="humStats" class="mt-3 text-xs font-mono text-slate-500 dark:text-slate-400">Min: -- | Max: -- | Avg: --</p>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-slate-500 rounded-lg p-5">
            <p class="text-xs font-mono uppercase tracking-wider text-slate-500 dark:text-slate-400">Terakhir Diterima</p>
            <div class="mt-2">
                <span id="lastSeenValue" class="text-base font-mono font-medium">-</span>
                <p id="locationValue" class="text-xs text-slate-500 dark:text-slate-400 mt-1 capitalize">-</p>
            </div>
            <p id="outdoorWeather" class="mt-3 text-xs font-mono text-slate-500 dark:text-slate-400">Cuaca Luar: memuat...</p>
        </div>
    </section>

    <!-- Dual ApexCharts -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-5">
            <h2 class="text-xs font-mono font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">Grafik Suhu (°C)</h2>
            <div id="tempChart" class="h-72"></div>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-5">
            <h2 class="text-xs font-mono font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">Grafik Kelembaban (%)</h2>
            <div id="humChart" class="h-72"></div>
        </div>
    </section>

    <!-- Offline / Online Status History -->
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-xs font-mono font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">Riwayat Status (Online / Offline)</h2>
            <span class="text-xs font-mono text-slate-400">15 kejadian terakhir</span>
        </div>
        <div class="overflow-x-auto max-h-56 overflow-y-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-800 text-xs font-mono uppercase text-slate-500 dark:text-slate-400">
                        <th class="py-2 pr-4">Waktu (WIB)</th>
                        <th class="py-2 pr-4">Status</th>
                        <th class="py-2">Durasi</th>
                    </tr>
                </thead>
                <tbody id="statusLogBody" class="divide-y divide-slate-100 dark:divide-slate-800 font-mono text-xs">
                    <tr><td colspan="3" class="py-3 text-slate-400">Memuat riwayat status...</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <script>
        const deviceSelect  = document.getElementById('deviceSelect');
        const rangeSelect   = document.getElementById('rangeSelect');
        const statusBadge   = document.getElementById('statusBadge');
        const statusDot     = document.getElementById('statusDot');
        const statusText    = document.getElementById('statusText');
        const tempValue     = document.getElementById('tempValue');
        const heatIndexVal  = document.getElementById('heatIndexValue');
        const humValue      = document.getElementById('humValue');
        const tempAlert     = document.getElementById('tempAlertBadge');
        const tempStats     = document.getElementById('tempStats');
        const humStats      = document.getElementById('humStats');
        const lastSeenVal   = document.getElementById('lastSeenValue');
        const locationVal   = document.getElementById('locationValue');
        const outdoorEl     = document.getElementById('outdoorWeather');
        const statusLogBody = document.getElementById('statusLogBody');

        function createApexChart(elId, color, unit) {
            const chart = new ApexCharts(document.getElementById(elId), {
                chart: { type: 'area', height: 280, background: 'transparent', animations: { enabled: false }, toolbar: { show: true, tools: { download: false } } },
                theme: { mode: 'dark' },
                colors: [color],
                stroke: { curve: 'smooth', width: 2.5 },
                fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.3, opacityTo: 0.02 } },
                dataLabels: { enabled: false },
                grid: { borderColor: 'rgba(148, 163, 184, 0.12)', strokeDashArray: 3 },
                xaxis: { type: 'datetime', labels: { datetimeUTC: false, style: { colors: '#64748b', fontFamily: 'monospace', fontSize: '10px' } } },
                yaxis: { labels: { style: { colors: '#64748b', fontFamily: 'monospace', fontSize: '11px' }, formatter: v => v !== null ? `${v.toFixed(1)}${unit}` : '' } },
                markers: { size: 0, hover: { size: 5 } },
                tooltip: { theme: 'dark', shared: true, intersect: false, x: { format: 'dd MMM HH:mm:ss' } },
                series: []
            });
            chart.render();
            return chart;
        }

        const tempChart = createApexChart('tempChart', '#f43f5e', '°C');
        const humChart  = createApexChart('humChart', '#38bdf8', '%');

        window.addEventListener('themechange', (e) => {
            const mode = e.detail.dark ? 'dark' : 'light';
            tempChart.updateOptions({ theme: { mode }, tooltip: { theme: mode } });
            humChart.updateOptions({ theme: { mode }, tooltip: { theme: mode } });
        });

        function formatDuration(sec) {
            if (sec < 60) return `${sec} detik`;
            const m = Math.floor(sec / 60);
            if (m < 60) return `${m} menit`;
            const h = Math.floor(m / 60);
            if (h < 24) return `${h} jam ${m % 60} menit`;
            return `${Math.floor(h / 24)} hari ${h % 24} jam`;
        }

        function parseWib(str) { return new Date(str.replace(' ', 'T') + '+07:00').getTime(); }

        function calcHeatIndex(tC, rh) {
            if (tC < 27 || rh < 40) return tC;
            const tF = (tC * 9 / 5) + 32;
            const hiF = -42.379 + 2.04901523 * tF + 10.14333127 * rh
                - 0.22475541 * tF * rh - 0.00683783 * tF * tF
                - 0.05481717 * rh * rh + 0.00122874 * tF * tF * rh
                + 0.00085282 * tF * rh * rh - 0.00000199 * tF * tF * rh * rh;
            return (hiF - 32) * 5 / 9;
        }

        function calcStats(values) {
            if (!values.length) return 'Min: -- | Max: -- | Avg: --';
            const min = Math.min(...values).toFixed(1);
            const max = Math.max(...values).toFixed(1);
            const avg = (values.reduce((a, b) => a + b, 0) / values.length).toFixed(1);
            return `Min: ${min} | Max: ${max} | Avg: ${avg}`;
        }

        async function fetchTelemetry() {
            const deviceId = deviceSelect.value;
            const range = rangeSelect.value;
            try {
                const res = await fetch(`/api/telemetry.php?device_id=${encodeURIComponent(deviceId)}&range=${encodeURIComponent(range)}`);
                if (!res.ok) return;
                const data = await res.json();

                const isOnline = data.device.status === 'online';
                statusBadge.className = isOnline
                    ? 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-mono uppercase bg-emerald-500/10 text-emerald-500 border border-emerald-500/20'
                    : 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-mono uppercase bg-red-500/10 text-red-500 border border-red-500/20';
                statusDot.className = isOnline ? 'w-1.5 h-1.5 rounded-full bg-emerald-500' : 'w-1.5 h-1.5 rounded-full bg-red-500';
                statusText.textContent = isOnline ? 'ONLINE' : 'OFFLINE';

                if (data.device.last_seen) {
                    const diffSec = Math.max(0, Math.floor((Date.now() - parseWib(data.device.last_seen)) / 1000));
                    const ago = diffSec < 10 ? 'baru saja' : (diffSec < 60 ? `${diffSec}d lalu` : `${Math.floor(diffSec / 60)}m lalu`);
                    lastSeenVal.textContent = `${data.device.last_seen} (${ago})`;
                } else {
                    lastSeenVal.textContent = '-';
                }
                locationVal.textContent = data.device.location ? `Lokasi: ${data.device.location}` : '';

                if (data.latest) {
                    const t = Number(data.latest.temperature);
                    const h = Number(data.latest.humidity);
                    tempValue.textContent = t.toFixed(1);
                    humValue.textContent  = h.toFixed(1);
                    heatIndexVal.textContent = `(Terasa ${calcHeatIndex(t, h).toFixed(1)}°C)`;

                    tempAlert.classList.remove('hidden');
                    if (t >= 32) {
                        tempAlert.textContent = 'PANAS';
                        tempAlert.className = 'px-2 py-0.5 rounded text-[11px] font-mono uppercase font-semibold bg-red-500/10 text-red-500 border border-red-500/20';
                    } else if (t >= 28) {
                        tempAlert.textContent = 'HANGAT';
                        tempAlert.className = 'px-2 py-0.5 rounded text-[11px] font-mono uppercase font-semibold bg-amber-500/10 text-amber-500 border border-amber-500/20';
                    } else {
                        tempAlert.textContent = 'NORMAL';
                        tempAlert.className = 'px-2 py-0.5 rounded text-[11px] font-mono uppercase font-semibold bg-emerald-500/10 text-emerald-500 border border-emerald-500/20';
                    }
                } else {
                    tempValue.textContent = '--.-';
                    humValue.textContent  = '--.-';
                    heatIndexVal.textContent = '';
                    tempAlert.classList.add('hidden');
                }

                const temps = data.history.map(p => p.temperature);
                const hums  = data.history.map(p => p.humidity);
                tempStats.textContent = calcStats(temps);
                humStats.textContent  = calcStats(hums);

                tempChart.updateSeries([{ name: 'Suhu', data: data.history.map(p => [new Date(p.time).getTime(), p.temperature]) }]);
                humChart.updateSeries([{ name: 'Kelembaban', data: data.history.map(p => [new Date(p.time).getTime(), p.humidity]) }]);

                if (data.status_logs && data.status_logs.length > 0) {
                    const logs = data.status_logs;
                    statusLogBody.innerHTML = logs.map((log, i) => {
                        const badge = log.status === 'online'
                            ? '<span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">ONLINE</span>'
                            : '<span class="px-2 py-0.5 rounded bg-red-500/10 text-red-500 border border-red-500/20">OFFLINE</span>';
                        const start = parseWib(log.recorded_at);
                        const end = i === 0 ? Date.now() : parseWib(logs[i - 1].recorded_at);
                        const sec = Math.max(0, Math.floor((end - start) / 1000));
                        const dur = i === 0 ? `${formatDuration(sec)} (berlangsung)` : formatDuration(sec);
                        return `<tr><td class="py-2 pr-4">${log.recorded_at}</td><td class="py-2 pr-4">${badge}</td><td class="py-2 text-slate-400">${dur}</td></tr>`;
                    }).join('');
                } else {
                    statusLogBody.innerHTML = '<tr><td colspan="3" class="py-3 text-slate-400">Belum ada riwayat perubahan status.</td></tr>';
                }
            } catch (err) {
                console.error('Gagal mengambil data:', err);
            }
        }

        deviceSelect.addEventListener('change', fetchTelemetry);
        rangeSelect.addEventListener('change', fetchTelemetry);
        fetchTelemetry();
        setInterval(fetchTelemetry, 5000);

        async function fetchOutdoorWeather() {
            const lat = -6.2088, lon = 106.8456;
            try {
                const res = await fetch(`https://api.open-meteo.com/v1/forecast?latitude=${lat}&longitude=${lon}&current=temperature_2m,relative_humidity_2m`);
                if (!res.ok) return;
                const data = await res.json();
                if (data.current) {
                    outdoorEl.textContent = `Cuaca Luar: ${Number(data.current.temperature_2m).toFixed(1)}°C | ${Number(data.current.relative_humidity_2m).toFixed(0)}%`;
                }
            } catch (err) {
                outdoorEl.textContent = 'Cuaca Luar: tidak tersedia';
            }
        }
        fetchOutdoorWeather();
        setInterval(fetchOutdoorWeather, 900000);
    </script>
<?php renderLayoutEnd(); ?>
