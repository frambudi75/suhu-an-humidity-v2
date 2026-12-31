<?php

return [
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'name' => getenv('DB_NAME') ?: 'suhu_db',
        'user' => getenv('DB_USER') ?: 'suhu_user',
        'pass' => getenv('DB_PASS') ?: 'suhu_pass',
    ],
    'mqtt' => [
        'host' => getenv('MQTT_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('MQTT_PORT') ?: 1883),
    ],
    'influx' => [
        'url'    => rtrim(getenv('INFLUX_URL') ?: 'http://127.0.0.1:8086', '/'),
        'token'  => getenv('INFLUX_TOKEN') ?: 'suhu-dev-token-123456',
        'org'    => getenv('INFLUX_ORG') ?: 'suhu_org',
        'bucket' => getenv('INFLUX_BUCKET') ?: 'sensor_data',
    ],
    'api_key' => getenv('API_KEY') ?: 'suhu-api-key-2026',
];
