<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overview Semua Sensor — Telemetry Monitor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class' };</script>
</head>
<body class="bg-stone-100 dark:bg-stone-950 text-stone-900 dark:text-stone-100 min-h-screen font-sans antialiased transition-colors">
    <header class="bg-stone-900 text-white border-b border-stone-800">
        <div class="max-w-6xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="font-mono text-xs uppercase tracking-widest px-2 py-1 bg-amber-500 text-stone-950 font-semibold rounded">ESP32</span>
                <h1 class="text-base font-semibold tracking-tight">Overview Semua Ruangan</h1>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <button id="themeToggle" type="button" class="px-2.5 py-1 text-xs font-mono border border-stone-700 rounded text-stone-300 hover:text-white hover:border-stone-500">
                    Dark Mode
                </button>
                <a href="/index.php" class="text-stone-300 hover:text-white underline text-xs font-medium">Detail Grafik</a>
                <a href="/devices.php" class="text-stone-300 hover:text-white underline text-xs font-medium">Kelola Perangkat</a>
                <a href="/logout.php" class="text-stone-400 hover:text-white underline text-xs font-medium">Keluar</a>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-6 space-y-6">
        <!-- Summary Bar -->
        <section class="grid grid-cols-3 gap-4">
            <div class="bg-white dark:bg-stone-900 border border-stone-300 dark:border-stone-800 rounded-md p-4 shadow-sm">
                <p class="text-xs font-mono uppercase text-stone-500 dark:text-stone-400">Total Sensor</p>
                <p id="totalCount" class="text-2xl font-mono font-semibold mt-1">-</p>
            </div>
            <div class="bg-white dark:bg-stone-900 border border-stone-300 dark:border-stone-800 border-l-4 border-l-emerald-500 rounded-md p-4 shadow-sm">
                <p class="text-xs font-mono uppercase text-stone-500 dark:text-stone-400">Online</p>
                <p id="onlineCount" class="text-2xl font-mono font-semibold text-emerald-600 mt-1">-</p>
            </div>
            <div class="bg-white dark:bg-stone-900 border border-stone-300 dark:border-stone-800 border-l-4 border-l-red-500 rounded-md p-4 shadow-sm">
                <p class="text-xs font-mono uppercase text-stone-500 dark:text-stone-400">Offline</p>
                <p id="offlineCount" class="text-2xl font-mono font-semibold text-red-600 mt-1">-</p>
            </div>
        </section>

        <!-- Sensor Grid -->
        <section id="sensorGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <p class="text-sm font-mono text-stone-400">Memuat data sensor...</p>
        </section>
    </main>

    <script>
        const htmlEl       = document.documentElement;
        const themeToggle  = document.getElementById('themeToggle');
        const totalCount   = document.getElementById('totalCount');
        const onlineCount  = document.getElementById('onlineCount');
        const offlineCount = document.getElementById('offlineCount');
        const sensorGrid   = document.getElementById('sensorGrid');

        function applyTheme(dark) {
            htmlEl.classList.toggle('dark', dark);
            themeToggle.textContent = dark ? 'Light Mode' : 'Dark Mode';
            localStorage.setItem('theme', dark ? 'dark' : 'light');
        }
        applyTheme(localStorage.getItem('theme') === 'dark');
        themeToggle.addEventListener('click', () => applyTheme(!htmlEl.classList.contains('dark')));

        async function fetchOverview() {
            try {
                const res = await fetch('/api/overview.php');
                if (!res.ok) return;
                const data = await res.json();

                totalCount.textContent   = data.summary.total;
                onlineCount.textContent  = data.summary.online;
                offlineCount.textContent = data.summary.offline;

                if (!data.devices.length) {
                    sensorGrid.innerHTML = '<p class="text-sm text-stone-500">Belum ada perangkat terdaftar.</p>';
                    return;
                }

                sensorGrid.innerHTML = data.devices.map(d => {
                    const isOnline = d.status === 'online';
                    const badge = isOnline
                        ? '<span class="px-2 py-0.5 rounded text-[11px] font-mono bg-emerald-100 text-emerald-800">ONLINE</span>'
                        : '<span class="px-2 py-0.5 rounded text-[11px] font-mono bg-red-100 text-red-800">OFFLINE</span>';

                    const temp = d.temperature !== null ? Number(d.temperature).toFixed(1) : '--.-';
                    const hum  = d.humidity !== null ? Number(d.humidity).toFixed(1) : '--.-';

                    return `
                        <a href="/index.php?device=${encodeURIComponent(d.device_uid)}"
                           class="block bg-white dark:bg-stone-900 border border-stone-300 dark:border-stone-800 hover:border-stone-500 rounded-md p-5 shadow-sm transition-colors">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h2 class="font-semibold text-sm">${d.name}</h2>
                                    <p class="text-xs font-mono text-stone-500 dark:text-stone-400">${d.location || d.device_uid}</p>
                                </div>
                                ${badge}
                            </div>
                            <div class="mt-4 grid grid-cols-2 gap-3 pt-3 border-t border-stone-100 dark:border-stone-800">
                                <div>
                                    <p class="text-[11px] font-mono uppercase text-stone-400">Suhu</p>
                                    <p class="text-2xl font-mono font-semibold">${temp}<span class="text-sm text-stone-400">°C</span></p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-mono uppercase text-stone-400">Kelembaban</p>
                                    <p class="text-2xl font-mono font-semibold">${hum}<span class="text-sm text-stone-400">%</span></p>
                                </div>
                            </div>
                            <p class="mt-3 text-[11px] font-mono text-stone-400">Update: ${d.last_seen || '-'}</p>
                        </a>
                    `;
                }).join('');
            } catch (err) {
                console.error('Gagal memuat overview:', err);
            }
        }

        fetchOverview();
        setInterval(fetchOverview, 5000);
    </script>
</body>
</html>
