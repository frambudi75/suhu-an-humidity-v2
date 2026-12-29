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

$pdo = getDbConnection($config);
$devices = $pdo->query('SELECT device_uid, name, location, status, last_seen FROM devices ORDER BY id ASC')->fetchAll();
$latestMap = queryInfluxLatestAll($config);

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

echo json_encode([
    'summary' => [
        'total'   => count($devices),
        'online'  => $onlineCount,
        'offline' => $offlineCount,
    ],
    'devices' => $devices,
]);
