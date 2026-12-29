<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/db.php';

$config = require __DIR__ . '/../src/config.php';

use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;

echo "[Worker] Starting MQTT Worker...\n";

// Wait for MySQL to be ready (especially on first-time container init)
$pdo = null;
while ($pdo === null) {
    try {
        $pdo = getDbConnection($config);
    } catch (PDOException $e) {
        echo "[Worker] Waiting for MySQL... (" . $e->getMessage() . ")\n";
        sleep(3);
    }
}

// Schema migrations for existing DB volumes
$pdo->exec("CREATE TABLE IF NOT EXISTS device_status_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    device_uid VARCHAR(64) NOT NULL,
    status ENUM('online', 'offline') NOT NULL,
    recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_device_time (device_uid, recorded_at)
)");

$hasGatewayCol = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'devices' AND COLUMN_NAME = 'gateway_id'")->fetchColumn();
if (!$hasGatewayCol) {
    $pdo->exec("ALTER TABLE devices ADD COLUMN gateway_id VARCHAR(64) DEFAULT NULL AFTER device_uid, ADD INDEX idx_gateway (gateway_id)");
    echo "[Worker] Added devices.gateway_id column\n";
}

/**
 * Set device status and log only on real transitions,
 * so retained messages and reconnect replays don't spam the history.
 */
function setDeviceStatus(PDO $pdo, string $deviceId, string $status): void
{
    $stmt = $pdo->prepare("SELECT status FROM devices WHERE device_uid = ?");
    $stmt->execute([$deviceId]);
    $current = $stmt->fetchColumn();
    if ($current === false || $current === $status) {
        return;
    }

    $pdo->prepare("UPDATE devices SET status = ? WHERE device_uid = ?")->execute([$status, $deviceId]);
    $pdo->prepare("INSERT INTO device_status_logs (device_uid, status, recorded_at) VALUES (?, ?, NOW())")
        ->execute([$deviceId, $status]);
    echo "[Worker] Device {$deviceId} -> {$status}\n";
}

$mqtt = new MqttClient($config['mqtt']['host'], $config['mqtt']['port'], 'suhu-php-worker');
$settings = (new ConnectionSettings())->setKeepAliveInterval(60);

$mqtt->connect($settings, true);
echo "[Worker] Connected to Mosquitto at {$config['mqtt']['host']}:{$config['mqtt']['port']}\n";

// Telemetry: devices/{device_id}/telemetry
$mqtt->subscribe('devices/+/telemetry', function (string $topic, string $message) use ($config, $pdo) {
    $deviceId = explode('/', $topic)[1] ?? null;
    if (!$deviceId) return;

    $data = json_decode($message, true);
    if (!isset($data['temperature'], $data['humidity'])) {
        return;
    }

    $ok = writeInfluxPoint($config, $deviceId, (float) $data['temperature'], (float) $data['humidity']);
    if (!$ok) return;

    $gatewayId = isset($data['gateway_id']) ? preg_replace('/[^a-zA-Z0-9_-]/', '', $data['gateway_id']) : null;
    $pdo->prepare("UPDATE devices SET last_seen = NOW(), gateway_id = COALESCE(?, gateway_id) WHERE device_uid = ?")
        ->execute([$gatewayId, $deviceId]);

    // Telemetry arriving means the sensor is alive
    setDeviceStatus($pdo, $deviceId, 'online');
}, 0);

// Legacy per-device LWT: devices/{device_id}/status
$mqtt->subscribe('devices/+/status', function (string $topic, string $message) use ($pdo) {
    $deviceId = explode('/', $topic)[1] ?? null;
    if (!$deviceId) return;
    setDeviceStatus($pdo, $deviceId, trim($message) === 'online' ? 'online' : 'offline');
}, 1);

// Gateway LWT: gateways/{gateway_id}/status
$mqtt->subscribe('gateways/+/status', function (string $topic, string $message) use ($pdo) {
    $gatewayId = explode('/', $topic)[1] ?? null;
    if (!$gatewayId) return;

    $status = trim($message) === 'online' ? 'online' : 'offline';
    echo "[Worker] Gateway {$gatewayId} is {$status}\n";

    // Gateway online is not proof each sensor works; only telemetry marks a sensor online.
    if ($status !== 'offline') return;

    $stmt = $pdo->prepare("SELECT device_uid FROM devices WHERE gateway_id = ?");
    $stmt->execute([$gatewayId]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $deviceId) {
        setDeviceStatus($pdo, $deviceId, 'offline');
    }
}, 1);

$mqtt->loop(true);
