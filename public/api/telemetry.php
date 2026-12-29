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

$deviceId = $_GET['device_id'] ?? '';
$range    = $_GET['range'] ?? '-1h';

$allowedRanges = ['-15m', '-1h', '-6h', '-24h'];
if (!in_array($range, $allowedRanges, true)) {
    $range = '-1h';
}

$pdo = getDbConnection($config);
$stmt = $pdo->prepare('SELECT device_uid, name, location, status, last_seen FROM devices WHERE device_uid = ? LIMIT 1');
$stmt->execute([$deviceId]);
$device = $stmt->fetch();

if (!$device) {
    http_response_code(404);
    echo json_encode(['error' => 'Device not found']);
    exit;
}

$history = queryInfluxHistory($config, $deviceId, $range);
$latest  = !empty($history) ? end($history) : null;

$logStmt = $pdo->prepare('SELECT status, recorded_at FROM device_status_logs WHERE device_uid = ? ORDER BY recorded_at DESC LIMIT 15');
$logStmt->execute([$deviceId]);
$statusLogs = $logStmt->fetchAll();

echo json_encode([
    'device'      => $device,
    'latest'      => $latest,
    'history'     => $history,
    'status_logs' => $statusLogs,
]);
