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

$deviceId = $_GET['device_id'] ?? '';
$range    = $_GET['range'] ?? '-24h';
$allowedRanges = ['-1h', '-6h', '-24h', '-7d', '-30d'];
if (!in_array($range, $allowedRanges, true)) {
    $range = '-24h';
}

if ($deviceId === '') {
    http_response_code(400);
    echo json_encode(['error' => 'device_id is required']);
    exit;
}

$history = queryInfluxHistory($config, $deviceId, $range);

echo json_encode([
    'device_id' => $deviceId,
    'range'     => $range,
    'count'     => count($history),
    'data'      => $history,
]);
