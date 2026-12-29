<?php
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require __DIR__ . '/../../src/db.php';
$config = require __DIR__ . '/../../src/config.php';

$range = $_GET['range'] ?? '-1h';
$allowedRanges = ['-15m', '-1h', '-6h', '-24h'];
if (!in_array($range, $allowedRanges, true)) {
    $range = '-1h';
}

$pdo = getDbConnection($config);
$devices = $pdo->query('SELECT device_uid, name, location, status, last_seen FROM devices ORDER BY id ASC')->fetchAll();
$latestMap = queryInfluxLatestAll($config);
$seriesMap = queryInfluxCompareAll($config, $range);

$onlineCount = 0;
$offlineCount = 0;

foreach ($devices as &$d) {
    if ($d['status'] === 'online') {
        $onlineCount++;
    } else {
        $offlineCount++;
    }
    $uid = $d['device_uid'];
    $d['temperature'] = $latestMap[$uid]['temperature'] ?? null;
    $d['humidity']    = $latestMap[$uid]['humidity'] ?? null;
}

$recentEvents = $pdo->query('SELECT device_uid, status, recorded_at FROM device_status_logs ORDER BY recorded_at DESC LIMIT 8')->fetchAll();
$fwFile = __DIR__ . '/../../firmware/version.txt';
$fwVersion = file_exists($fwFile) ? trim(file_get_contents($fwFile)) : '1.1.2';

echo json_encode([
    'summary' => [
        'total'   => count($devices),
        'online'  => $onlineCount,
        'offline' => $offlineCount,
    ],
    'firmware_version' => $fwVersion,
    'devices'          => $devices,
    'series'           => $seriesMap,
    'recent_events'    => $recentEvents,
]);
