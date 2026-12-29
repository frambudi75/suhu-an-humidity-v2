# Suhu & Humidity Monitor (ESP32 + MQTT + InfluxDB + PHP Native)

Sistem monitoring suhu dan kelembaban *realtime* berbasis **SparkFun ESP32 Thing** dan sensor **DHT21/DHT22**, menggunakan **Mosquitto MQTT**, **InfluxDB v2** (*time-series*), **MySQL** (metadata perangkat & user), dan dashboard **PHP Native + Tailwind CSS + Chart.js**.

---

## Arsitektur Sistem

```text
[SparkFun ESP32 Thing + DHT21/DHT22]
        │  (WiFi + MQTT: telemetry & LWT status)
        ▼
[Mosquitto MQTT Broker :1883]
        │
        ▼
[PHP CLI Worker (mqtt_worker.php)]
   ├──► [InfluxDB v2 :8086]  (Data suhu & kelembaban)
   └──► [MySQL 8.0 :3306]    (Users, devices, status logs)
        ▲
        │
[Web Dashboard PHP Native :8080]
```

---

## Struktur Folder

- `docker-compose.yml` — Orkestrasi container (`web`, `worker`, `mosquitto`, `mysql`, `influxdb`).
- `docker/php/Dockerfile` — Image PHP 8.2 Apache + `pdo_mysql`, `curl`, `sockets`, Composer.
- `docker/mosquitto/mosquitto.conf` — Konfigurasi broker Mosquitto.
- `docker/mysql/init.sql` — Skema awal tabel `users`, `devices`, dan `device_status_logs`.
- `firmware/esp32_dht_mqtt/` — Sketch Arduino untuk ESP32 (`esp32_dht_mqtt.ino` + `secrets.h`).
- `worker/mqtt_worker.php` — Worker background untuk menerima data MQTT dan menyimpan ke DB.
- `src/config.php` & `src/db.php` — Konfigurasi dan helper koneksi MySQL & InfluxDB v2.
- `public/` — Halaman web (`index.php`, `overview.php`, `devices.php`, `login.php`, `api/`).

---

## Cara Menjalankan Server (Docker)

1. Jalankan seluruh container:
   ```bash
   docker compose up -d --build
   ```
2. Install dependensi Composer (`php-mqtt/client`) lalu restart worker:
   ```bash
   docker exec -it suhu_web composer install
   docker compose restart worker
   ```
3. Cek log worker untuk memastikan sudah terhubung ke Mosquitto:
   ```bash
   docker logs -f suhu_worker
   ```
4. Akses layanan:
   - **Web Dashboard:** `http://<IP-SERVER>:8080`
   - **InfluxDB UI:** `http://<IP-SERVER>:8086` (`admin` / `admin_pass_123`)

---

## Setup Firmware ESP32

1. Install library berikut di **Arduino IDE Library Manager**:
   - `PubSubClient` (Nick O'Leary)
   - `DHT sensor library` (Adafruit)
   - `Adafruit Unified Sensor`
2. Buat/sesuaikan file `firmware/esp32_dht_mqtt/secrets.h`:
   ```cpp
   #pragma once
   const char *WIFI_SSID     = "NAMA_WIFI";
   const char *WIFI_PASSWORD = "PASSWORD_WIFI";
   const char *MQTT_SERVER   = "192.168.18.6";
   const int   MQTT_PORT     = 1883;
   ```
3. **Wiring Sensor:**
   - **VCC** → `3V3`
   - **GND** → `GND`
   - **DATA Sensor 1** → `GPIO 4`
   - **DATA Sensor 2 (opsional)** → `GPIO 5`
4. Pilih Board **SparkFun ESP32 Thing** lalu upload sketch.

---

## Topik & Payload MQTT

- **Telemetri:** `devices/{device_id}/telemetry`
  ```json
  {
    "gateway_id": "esp32-gateway-01",
    "temperature": 31.90,
    "humidity": 90.00,
    "timestamp": 1798479341,
    "sequence": 8
  }
  ```
- **Status Gateway (LWT):** `gateways/{gateway_id}/status` (`online` / `offline`, *retained*).

---

## Fitur Dashboard

- **Detail Grafik (`/index.php`):** Kartu suhu (+ *Heat Index*), kelembaban, perbandingan cuaca luar (Open-Meteo), 2 grafik terpisah dengan garis batas `32°C`, riwayat status `ONLINE/OFFLINE` beserta durasinya, dan *Dark Mode*.
- **Overview (`/overview.php`):** Ringkasan seluruh sensor dalam satu layar.
- **Kelola Perangkat (`/devices.php`):** Tambah, edit nama/lokasi, dan hapus perangkat.
