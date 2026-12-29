<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

require __DIR__ . '/../src/db.php';
$config = require __DIR__ . '/../src/config.php';
$pdo = getDbConnection($config);

$devices = $pdo->query('SELECT device_uid, name, location, status, last_seen FROM devices ORDER BY id ASC')->fetchAll();
$activeDevice = $_GET['device'] ?? ($devices[0]['device_uid'] ?? 'esp32-thing-01');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Telemetry Monitor — Suhu & Kelembaban</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class' };</script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-stone-100 dark:bg-stone-950 text-stone-900 dark:text-stone-100 min-h-screen font-sans antialiased transition-colors">
    <!-- Top Bar -->
    <header class="bg-stone-900 text-white border-b border-stone-800">
        <div class="max-w-6xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="font-mono text-xs uppercase tracking-widest px-2 py-1 bg-amber-500 text-stone-950 font-semibold rounded">ESP32</span>
                <h1 class="text-base font-semibold tracking-tight">Suhu &amp; Kelembaban Monitor</h1>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <button id="themeToggle" type="button" class="px-2.5 py-1 text-xs font-mono border border-stone-700 rounded text-stone-300 hover:text-white hover:border-stone-500">
                    Dark Mode
                </button>
                <a href="/overview.php" class="text-stone-300 hover:text-white underline text-xs font-medium">Overview</a>
                <a href="/devices.php" class="text-stone-300 hover:text-white underline text-xs font-medium">Kelola Perangkat</a>
                <span class="text-stone-400 font-mono text-xs hidden sm:inline">User: <?= htmlspecialchars($_SESSION['username']) ?></span>
                <a href="/logout.php" class="text-stone-300 hover:text-white underline text-xs font-medium">Keluar</a>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-6 space-y-5">
        <!-- Quick Device Switcher Grid -->
        <?php if (count($devices) > 1): ?>
        <section class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-2.5">
            <?php foreach ($devices as $d): ?>
                <button type="button" onclick="selectDevice('<?= htmlspecialchars($d['device_uid']) ?>')"
                    class="text-left p-3 rounded-md border border-stone-300 dark:border-stone-800 bg-white dark:bg-stone-900 hover:border-stone-500 transition-colors">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold truncate"><?= htmlspecialchars($d['name']) ?></span>
                        <span class="w-2 h-2 rounded-full shrink-0 <?= $d['status'] === 'online' ? 'bg-emerald-500' : 'bg-red-500' ?>"></span>
                    </div>
                    <p class="text-[11px] font-mono text-stone-500 dark:text-stone-400 truncate mt-1"><?= htmlspecialchars($d['location'] ?: $d['device_uid']) ?></p>
                </button>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>

        <!-- Control Bar -->
        <section class="bg-white dark:bg-stone-900 border border-stone-300 dark:border-stone-800 rounded-md p-4 flex flex-wrap items-center justify-between gap-4 shadow-sm">
            <div class="flex flex-wrap items-center gap-3">
                <label for="deviceSelect" class="text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Perangkat</label>
                <select id="deviceSelect" class="px-3 py-1.5 text-sm border border-stone-300 dark:border-stone-700 rounded bg-white dark:bg-stone-800 focus:outline-none focus:border-stone-800">
                    <?php foreach ($devices as $d): ?>
                        <option value="<?= htmlspecialchars($d['device_uid']) ?>" <?= $d['device_uid'] === $activeDevice ? 'selected' : '' ?>>
                            <?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['device_uid']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <span id="statusBadge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-xs font-mono uppercase bg-stone-200 dark:bg-stone-800 text-stone-700 dark:text-stone-300">
                    <span id="statusDot" class="w-2 h-2 rounded-full bg-stone-500"></span>
                    <span id="statusText">Checking...</span>
                </span>
            </div>

            <div class="flex items-center gap-2">
                <label for="rangeSelect" class="text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Rentang</label>
                <select id="rangeSelect" class="px-3 py-1.5 text-sm border border-stone-300 dark:border-stone-700 rounded bg-white dark:bg-stone-800 focus:outline-none focus:border-stone-800">
                    <option value="-15m">15 Menit</option>
                    <option value="-1h" selected>1 Jam</option>
                    <option value="-6h">6 Jam</option>
                    <option value="-24h">24 Jam</option>
                </select>
            </div>
        </section>

        <!-- Primary Readouts -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white dark:bg-stone-900 border border-stone-300 dark:border-stone-800 border-l-4 border-l-red-600 rounded-md p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-mono uppercase tracking-wider text-stone-500 dark:text-stone-400">Suhu Saat Ini</p>
                    <span id="tempAlertBadge" class="hidden px-2 py-0.5 rounded text-[11px] font-mono uppercase font-semibold"></span>
                </div>
                <div class="mt-2 flex items-baseline gap-1">
                    <span id="tempValue" class="text-4xl font-semibold font-mono tracking-tight">--.-</span>
                    <span class="text-lg text-stone-500 dark:text-stone-400 font-mono">°C</span>
                    <span id="heatIndexValue" class="ml-2 text-xs font-mono text-stone-500 dark:text-stone-400"></span>
                </div>
                <p id="tempStats" class="mt-3 text-xs font-mono text-stone-500 dark:text-stone-400">Min: -- | Max: -- | Avg: --</p>
            </div>

            <div class="bg-white dark:bg-stone-900 border border-stone-300 dark:border-stone-800 border-l-4 border-l-sky-600 rounded-md p-5 shadow-sm">
                <p class="text-xs font-mono uppercase tracking-wider text-stone-500 dark:text-stone-400">Kelembaban</p>
                <div class="mt-2 flex items-baseline gap-1">
                    <span id="humValue" class="text-4xl font-semibold font-mono tracking-tight">--.-</span>
                    <span class="text-lg text-stone-500 dark:text-stone-400 font-mono">%</span>
                </div>
                <p id="humStats" class="mt-3 text-xs font-mono text-stone-500 dark:text-stone-400">Min: -- | Max: -- | Avg: --</p>
            </div>

            <div class="bg-white dark:bg-stone-900 border border-stone-300 dark:border-stone-800 border-l-4 border-l-stone-700 rounded-md p-5 shadow-sm">
                <p class="text-xs font-mono uppercase tracking-wider text-stone-500 dark:text-stone-400">Terakhir Diterima</p>
                <div class="mt-2">
                    <span id="lastSeenValue" class="text-lg font-mono font-medium text-stone-800 dark:text-stone-200">-</span>
                    <p id="locationValue" class="text-xs text-stone-500 dark:text-stone-400 mt-1">-</p>
                </div>
                <p id="outdoorWeather" class="mt-3 text-xs font-mono text-stone-600 dark:text-stone-300">Cuaca Luar: memuat...</p>
            </div>
        </section>

        <!-- Dual Time-Series Charts -->
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="bg-white dark:bg-stone-900 border border-stone-300 dark:border-stone-800 rounded-md p-5 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-xs font-mono font-semibold uppercase tracking-wider text-stone-700 dark:text-stone-300">Grafik Suhu (°C)</h2>
                    <span class="w-2.5 h-2.5 rounded-sm bg-red-600"></span>
                </div>
                <div class="h-64">
                    <canvas id="tempChart"></canvas>
                </div>
            </div>

            <div class="bg-white dark:bg-stone-900 border border-stone-300 dark:border-stone-800 rounded-md p-5 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-xs font-mono font-semibold uppercase tracking-wider text-stone-700 dark:text-stone-300">Grafik Kelembaban (%)</h2>
                    <span class="w-2.5 h-2.5 rounded-sm bg-sky-600"></span>
                </div>
                <div class="h-64">
                    <canvas id="humChart"></canvas>
                </div>
            </div>
        </section>

        <!-- Offline / Online Status History -->
        <section class="bg-white dark:bg-stone-900 border border-stone-300 dark:border-stone-800 rounded-md p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-xs font-mono font-semibold uppercase tracking-wider text-stone-700 dark:text-stone-300">Riwayat Status (Online / Offline)</h2>
                <span class="text-xs font-mono text-stone-400">15 kejadian terakhir</span>
            </div>
            <div class="overflow-x-auto max-h-56 overflow-y-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 dark:border-stone-800 text-xs font-mono uppercase text-stone-500 dark:text-stone-400">
                            <th class="py-2 pr-4">Waktu (WIB)</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2">Durasi</th>
                        </tr>
                    </thead>
                    <tbody id="statusLogBody" class="divide-y divide-stone-100 dark:divide-stone-800 font-mono text-xs">
                        <tr>
                            <td colspan="3" class="py-3 text-stone-400">Memuat riwayat status...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script>
        const htmlEl        = document.documentElement;
        const themeToggle   = document.getElementById('themeToggle');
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

        function applyTheme(dark) {
            htmlEl.classList.toggle('dark', dark);
            themeToggle.textContent = dark ? 'Light Mode' : 'Dark Mode';
            localStorage.setItem('theme', dark ? 'dark' : 'light');
        }
        applyTheme(localStorage.getItem('theme') === 'dark');
        themeToggle.addEventListener('click', () => applyTheme(!htmlEl.classList.contains('dark')));

        function selectDevice(uid) {
            deviceSelect.value = uid;
            fetchTelemetry();
        }

        function createChart(canvasId, label, color, bgColor) {
            const ctx = document.getElementById(canvasId).getContext('2d');
            return new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label,
                        data: [],
                        borderColor: color,
                        backgroundColor: bgColor,
                        borderWidth: 2,
                        fill: true,
                        pointRadius: 0,
                        pointHoverRadius: 4,
                        tension: 0.25
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    plugins: { legend: { display: false } },
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { maxTicksLimit: 6, font: { family: 'monospace', size: 10 } }
                        },
                        y: {
                            grid: { color: 'rgba(120, 113, 108, 0.12)' },
                            border: { display: false },
                            ticks: { font: { family: 'monospace', size: 11 } }
                        }
                    }
                }
            });
        }

        const tempChart = createChart('tempChart', 'Suhu (°C)', '#dc2626', 'rgba(220, 38, 38, 0.08)');
        const humChart  = createChart('humChart', 'Kelembaban (%)', '#0284c7', 'rgba(2, 132, 199, 0.08)');

        const TEMP_LIMIT = 32;
        tempChart.data.datasets.push({
            label: `Batas ${TEMP_LIMIT}°C`,
            data: [],
            borderColor: '#78716c',
            borderDash: [6, 4],
            borderWidth: 1,
            pointRadius: 0,
            pointHoverRadius: 0,
            fill: false
        });

        function formatDuration(sec) {
            if (sec < 60) return `${sec} detik`;
            const m = Math.floor(sec / 60);
            if (m < 60) return `${m} menit`;
            const h = Math.floor(m / 60);
            if (h < 24) return `${h} jam ${m % 60} menit`;
            return `${Math.floor(h / 24)} hari ${h % 24} jam`;
        }

        function parseWib(str) {
            return new Date(str.replace(' ', 'T') + '+07:00').getTime();
        }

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
                    ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-xs font-mono uppercase bg-emerald-100 text-emerald-800 border border-emerald-300'
                    : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-xs font-mono uppercase bg-red-100 text-red-800 border border-red-300';
                statusDot.className = isOnline ? 'w-2 h-2 rounded-full bg-emerald-600' : 'w-2 h-2 rounded-full bg-red-600';
                statusText.textContent = isOnline ? 'ONLINE' : 'OFFLINE';

                if (data.device.last_seen) {
                    const diffSec = Math.max(0, Math.floor((Date.now() - new Date(data.device.last_seen.replace(' ', 'T')).getTime()) / 1000));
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
                        tempAlert.className = 'px-2 py-0.5 rounded text-[11px] font-mono uppercase font-semibold bg-red-100 text-red-800';
                    } else if (t >= 28) {
                        tempAlert.textContent = 'HANGAT';
                        tempAlert.className = 'px-2 py-0.5 rounded text-[11px] font-mono uppercase font-semibold bg-amber-100 text-amber-800';
                    } else {
                        tempAlert.textContent = 'NORMAL';
                        tempAlert.className = 'px-2 py-0.5 rounded text-[11px] font-mono uppercase font-semibold bg-emerald-100 text-emerald-800';
                    }
                } else {
                    tempValue.textContent = '--.-';
                    humValue.textContent  = '--.-';
                    heatIndexVal.textContent = '';
                    tempAlert.classList.add('hidden');
                }

                const labels = data.history.map(p => new Date(p.time).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }));
                const temps  = data.history.map(p => p.temperature);
                const hums   = data.history.map(p => p.humidity);

                tempStats.textContent = calcStats(temps);
                humStats.textContent  = calcStats(hums);

                tempChart.data.labels = labels;
                tempChart.data.datasets[0].data = temps;
                tempChart.data.datasets[1].data = labels.map(() => TEMP_LIMIT);
                tempChart.update();

                humChart.data.labels = labels;
                humChart.data.datasets[0].data = hums;
                humChart.update();

                if (data.status_logs && data.status_logs.length > 0) {
                    const logs = data.status_logs;
                    statusLogBody.innerHTML = logs.map((log, i) => {
                        const badge = log.status === 'online'
                            ? '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">ONLINE</span>'
                            : '<span class="px-2 py-0.5 rounded bg-red-100 text-red-800">OFFLINE</span>';
                        // Logs are newest first: a state lasts until the next newer log (or now)
                        const start = parseWib(log.recorded_at);
                        const end = i === 0 ? Date.now() : parseWib(logs[i - 1].recorded_at);
                        const sec = Math.max(0, Math.floor((end - start) / 1000));
                        const dur = i === 0 ? `${formatDuration(sec)} (berlangsung)` : formatDuration(sec);
                        return `<tr><td class="py-2 pr-4">${log.recorded_at}</td><td class="py-2 pr-4">${badge}</td><td class="py-2 text-stone-500 dark:text-stone-400">${dur}</td></tr>`;
                    }).join('');
                } else {
                    statusLogBody.innerHTML = '<tr><td colspan="3" class="py-3 text-stone-400">Belum ada riwayat perubahan status.</td></tr>';
                }
            } catch (err) {
                console.error('Gagal mengambil data:', err);
            }
        }

        deviceSelect.addEventListener('change', fetchTelemetry);
        rangeSelect.addEventListener('change', fetchTelemetry);
        fetchTelemetry();
        setInterval(fetchTelemetry, 5000);

        // Cuaca luar ruangan via Open-Meteo (default: Jakarta; ubah lat/lon sesuai lokasi)
        async function fetchOutdoorWeather() {
            const lat = -6.2088;
            const lon = 106.8456;
            try {
                const res = await fetch(`https://api.open-meteo.com/v1/forecast?latitude=${lat}&longitude=${lon}&current=temperature_2m,relative_humidity_2m`);
                if (!res.ok) return;
                const data = await res.json();
                if (data.current) {
                    const t = Number(data.current.temperature_2m).toFixed(1);
                    const h = Number(data.current.relative_humidity_2m).toFixed(0);
                    outdoorEl.textContent = `Cuaca Luar: ${t}°C | ${h}%`;
                }
            } catch (err) {
                outdoorEl.textContent = 'Cuaca Luar: tidak tersedia';
            }
        }
        fetchOutdoorWeather();
        setInterval(fetchOutdoorWeather, 900000);
    </script>
</body>
</html>
