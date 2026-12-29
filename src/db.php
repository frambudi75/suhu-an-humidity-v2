<?php

function getDbConnection(array $config): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=utf8mb4',
        $config['db']['host'],
        $config['db']['name']
    );

    $pdo = new PDO($dsn, $config['db']['user'], $config['db']['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("SET time_zone = '+07:00'");

    return $pdo;
}

function writeInfluxPoint(array $config, string $deviceId, float $temperature, float $humidity): bool
{
    $url = sprintf(
        '%s/api/v2/write?org=%s&bucket=%s&precision=s',
        $config['influx']['url'],
        urlencode($config['influx']['org']),
        urlencode($config['influx']['bucket'])
    );

    // InfluxDB Line Protocol
    $line = sprintf(
        'sensor_data,device_id=%s temperature=%.2f,humidity=%.2f %d',
        preg_replace('/[^a-zA-Z0-9_-]/', '_', $deviceId),
        $temperature,
        $humidity,
        time()
    );

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $line,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Token ' . $config['influx']['token'],
            'Content-Type: text/plain; charset=utf-8',
        ],
    ]);

    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return $httpCode >= 200 && $httpCode < 300;
}

function queryInfluxHistory(array $config, string $deviceId, string $range = '-1h'): array
{
    $url = sprintf(
        '%s/api/v2/query?org=%s',
        $config['influx']['url'],
        urlencode($config['influx']['org'])
    );

    $safeDeviceId = preg_replace('/[^a-zA-Z0-9_-]/', '_', $deviceId);

    $windowClause = '';
    if ($range === '-6h') {
        $windowClause = "\n          |> aggregateWindow(every: 1m, fn: mean, createEmpty: false)";
    } elseif ($range === '-24h') {
        $windowClause = "\n          |> aggregateWindow(every: 5m, fn: mean, createEmpty: false)";
    }

    $flux = sprintf(
        'from(bucket: "%s")
          |> range(start: %s)
          |> filter(fn: (r) => r._measurement == "sensor_data" and r.device_id == "%s")%s
          |> pivot(rowKey:["_time"], columnKey: ["_field"], valueColumn: "_value")
          |> sort(columns: ["_time"], desc: false)',
        $config['influx']['bucket'],
        $range,
        $safeDeviceId,
        $windowClause
    );

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $flux,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Token ' . $config['influx']['token'],
            'Content-Type: application/vnd.flux',
            'Accept: application/csv',
        ],
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode < 200 || $httpCode >= 300 || !$response) {
        return [];
    }

    $lines = explode("\n", trim($response));
    $headers = null;
    $points = [];

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $cols = str_getcsv($line);
        if ($headers === null) {
            $headers = $cols;
            continue;
        }
        if (count($cols) !== count($headers)) {
            continue;
        }
        $row = array_combine($headers, $cols);
        if (isset($row['_time'], $row['temperature'], $row['humidity'])) {
            $points[] = [
                'time'        => $row['_time'],
                'temperature' => (float) $row['temperature'],
                'humidity'    => (float) $row['humidity'],
            ];
        }
    }

    return $points;
}

function queryInfluxLatestAll(array $config): array
{
    $url = sprintf(
        '%s/api/v2/query?org=%s',
        $config['influx']['url'],
        urlencode($config['influx']['org'])
    );

    $flux = sprintf(
        'from(bucket: "%s")
          |> range(start: -24h)
          |> filter(fn: (r) => r._measurement == "sensor_data")
          |> last()
          |> pivot(rowKey:["_time", "device_id"], columnKey: ["_field"], valueColumn: "_value")',
        $config['influx']['bucket']
    );

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $flux,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Token ' . $config['influx']['token'],
            'Content-Type: application/vnd.flux',
            'Accept: application/csv',
        ],
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode < 200 || $httpCode >= 300 || !$response) {
        return [];
    }

    $lines = explode("\n", trim($response));
    $headers = null;
    $latestByDevice = [];

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $cols = str_getcsv($line);
        if ($headers === null) {
            $headers = $cols;
            continue;
        }
        if (count($cols) !== count($headers)) {
            continue;
        }
        $row = array_combine($headers, $cols);
        if (isset($row['device_id'], $row['temperature'], $row['humidity'])) {
            $latestByDevice[$row['device_id']] = [
                'temperature' => (float) $row['temperature'],
                'humidity'    => (float) $row['humidity'],
            ];
        }
    }

    return $latestByDevice;
}

function queryInfluxCompareAll(array $config, string $range = '-1h'): array
{
    $url = sprintf(
        '%s/api/v2/query?org=%s',
        $config['influx']['url'],
        urlencode($config['influx']['org'])
    );

    $every = '30s';
    if ($range === '-1h') {
        $every = '1m';
    } elseif ($range === '-6h') {
        $every = '3m';
    } elseif ($range === '-24h') {
        $every = '10m';
    }

    $flux = sprintf(
        'from(bucket: "%s")
          |> range(start: %s)
          |> filter(fn: (r) => r._measurement == "sensor_data")
          |> aggregateWindow(every: %s, fn: mean, createEmpty: false)
          |> pivot(rowKey:["_time", "device_id"], columnKey: ["_field"], valueColumn: "_value")
          |> sort(columns: ["_time"], desc: false)',
        $config['influx']['bucket'],
        $range,
        $every
    );

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $flux,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Token ' . $config['influx']['token'],
            'Content-Type: application/vnd.flux',
            'Accept: application/csv',
        ],
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode < 200 || $httpCode >= 300 || !$response) {
        return [];
    }

    $lines = explode("\n", trim($response));
    $headers = null;
    $series = [];

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $cols = str_getcsv($line);
        if ($headers === null) {
            $headers = $cols;
            continue;
        }
        if (count($cols) !== count($headers)) {
            continue;
        }
        $row = array_combine($headers, $cols);
        if (isset($row['device_id'], $row['_time'], $row['temperature'], $row['humidity'])) {
            $series[$row['device_id']][] = [
                'time'        => $row['_time'],
                'temperature' => round((float) $row['temperature'], 2),
                'humidity'    => round((float) $row['humidity'], 2),
            ];
        }
    }

    return $series;
}
