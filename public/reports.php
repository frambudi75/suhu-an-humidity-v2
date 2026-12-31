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

$devices = $pdo->query('SELECT device_uid, name, location FROM devices ORDER BY id ASC')->fetchAll();
$selectedDevice = $_GET['device'] ?? ($devices[0]['device_uid'] ?? 'esp32-thing-01');
$selectedRange  = $_GET['range'] ?? '-24h';
$allowedRanges  = ['-24h' => '24 Jam Terakhir', '-7d' => '7 Hari Terakhir', '-30d' => '30 Hari Terakhir'];
if (!array_key_exists($selectedRange, $allowedRanges)) {
    $selectedRange = '-24h';
}

$history = queryInfluxHistory($config, $selectedDevice, $selectedRange);

// Handle CSV Download
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_' . $selectedDevice . '_' . ltrim($selectedRange, '-') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Waktu (UTC)', 'Device ID', 'Suhu (C)', 'Kelembaban (%)']);
    foreach ($history as $row) {
        fputcsv($out, [$row['time'], $selectedDevice, $row['temperature'], $row['humidity']]);
    }
    fclose($out);
    exit;
}

$temps = array_column($history, 'temperature');
$hums  = array_column($history, 'humidity');
$count = count($history);

$tMin = $count ? number_format(min($temps), 1) : '--';
$tMax = $count ? number_format(max($temps), 1) : '--';
$tAvg = $count ? number_format(array_sum($temps) / $count, 1) : '--';

$hMin = $count ? number_format(min($hums), 1) : '--';
$hMax = $count ? number_format(max($hums), 1) : '--';
$hAvg = $count ? number_format(array_sum($hums) / $count, 1) : '--';

$days = $selectedRange === '-30d' ? 30 : ($selectedRange === '-7d' ? 7 : 1);
$offStmt = $pdo->prepare("SELECT COUNT(*) FROM device_status_logs WHERE device_uid = ? AND status = 'offline' AND recorded_at >= NOW() - INTERVAL ? DAY");
$offStmt->execute([$selectedDevice, $days]);
$offlineCount = (int) $offStmt->fetchColumn();

renderLayoutStart('Laporan Ruang Server', 'reports');
?>
    <!-- Filter & Export Bar -->
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-4 flex flex-wrap items-center justify-between gap-4 print:hidden">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <select name="device" onchange="this.form.submit()" class="px-3 py-1.5 text-sm border border-slate-300 dark:border-slate-700 rounded-md bg-white dark:bg-slate-800 focus:outline-none">
                <?php foreach ($devices as $d): ?>
                    <option value="<?= htmlspecialchars($d['device_uid']) ?>" <?= $d['device_uid'] === $selectedDevice ? 'selected' : '' ?>>
                        <?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['device_uid']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="range" onchange="this.form.submit()" class="px-3 py-1.5 text-xs font-mono border border-slate-300 dark:border-slate-700 rounded-md bg-white dark:bg-slate-800 focus:outline-none">
                <?php foreach ($allowedRanges as $val => $label): ?>
                    <option value="<?= $val ?>" <?= $val === $selectedRange ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <div class="flex items-center gap-2">
            <a href="?device=<?= urlencode($selectedDevice) ?>&range=<?= urlencode($selectedRange) ?>&export=csv"
               class="px-3 py-1.5 text-xs font-mono bg-emerald-600 hover:bg-emerald-500 text-white rounded-md transition-colors">
                Download CSV
            </a>
            <button type="button" onclick="window.print()"
               class="px-3 py-1.5 text-xs font-mono border border-slate-300 dark:border-slate-700 rounded-md hover:bg-slate-100 dark:hover:bg-slate-800">
                Print / PDF
            </button>
        </div>
    </section>

    <!-- Report Summary Cards -->
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-rose-500 rounded-lg p-4">
            <p class="text-[11px] font-mono uppercase text-slate-400">Suhu (Avg)</p>
            <p class="text-2xl font-mono font-semibold mt-1 tabular-nums"><?= $tAvg ?>°C</p>
            <p class="text-[11px] font-mono text-slate-400 mt-1">Min: <?= $tMin ?>°C · Max: <?= $tMax ?>°C</p>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-sky-500 rounded-lg p-4">
            <p class="text-[11px] font-mono uppercase text-slate-400">Kelembaban (Avg)</p>
            <p class="text-2xl font-mono font-semibold mt-1 tabular-nums"><?= $hAvg ?>%</p>
            <p class="text-[11px] font-mono text-slate-400 mt-1">Min: <?= $hMin ?>% · Max: <?= $hMax ?>%</p>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-4">
            <p class="text-[11px] font-mono uppercase text-slate-400">Total Sampel</p>
            <p class="text-2xl font-mono font-semibold mt-1 tabular-nums"><?= number_format($count) ?></p>
            <p class="text-[11px] font-mono text-slate-400 mt-1"><?= $allowedRanges[$selectedRange] ?></p>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-amber-500 rounded-lg p-4">
            <p class="text-[11px] font-mono uppercase text-slate-400">Kejadian Offline</p>
            <p class="text-2xl font-mono font-semibold mt-1 tabular-nums"><?= $offlineCount ?>x</p>
            <p class="text-[11px] font-mono text-slate-400 mt-1">Dalam <?= $days ?> hari</p>
        </div>
    </section>

    <!-- External API Integration Guide -->
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-5 space-y-3 print:hidden">
        <h2 class="text-xs font-mono font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Integrasi REST API (Sistem Eksternal)</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400">Gunakan header <code class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono">X-API-Key: <?= htmlspecialchars($config['api_key']) ?></code> atau parameter <code class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono">?api_key=...</code></p>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs font-mono">
            <div class="p-3 rounded bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 overflow-x-auto">
                <p class="text-slate-400 mb-1"># Status &amp; nilai terbaru semua sensor</p>
                <code>GET /api/v1/status.php?api_key=<?= htmlspecialchars($config['api_key']) ?></code>
            </div>
            <div class="p-3 rounded bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 overflow-x-auto">
                <p class="text-slate-400 mb-1"># Histori sensor (JSON)</p>
                <code>GET /api/v1/history.php?device_id=<?= urlencode($selectedDevice) ?>&amp;range=-24h&amp;api_key=<?= htmlspecialchars($config['api_key']) ?></code>
            </div>
        </div>
    </section>
<?php renderLayoutEnd(); ?>
