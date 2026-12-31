<?php
header('Content-Type: application/json');

require __DIR__ . '/../../../src/db.php';
$config = require __DIR__ . '/../../../src/config.php';

$providedKey = $_SERVER['HTTP_X_API_KEY'] ?? ($_GET['api_key'] ?? '');
if (!hash_equals($config['api_key'], $providedKey)) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid or missing API key']);
    exit;
}

$pdo = getDbConnection($config);
$devices = $pdo->query('SELECT device_uid, gateway_id, name, location, status, last_seen FROM devices ORDER BY id ASC')->fetchAll();
$latestMap = queryInfluxLatestAll($config);

foreach ($devices as &$d) {
    $uid = $d['device_uid'];
    $d['temperature'] = $latestMap[$uid]['temperature'] ?? null;
    $d['humidity']    = $latestMap[$uid]['humidity'] ?? null;
}

echo json_encode([
    'timestamp' => date('c'),
    'devices'   => $devices,
]);
