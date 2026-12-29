/*
 * SparkFun ESP32 Thing + Dual DHT -> MQTT Realtime Telemetry
 * Libraries required (install via Arduino Library Manager):
 * - PubSubClient by Nick O'Leary
 * - DHT sensor library by Adafruit
 * - Adafruit Unified Sensor
 */

#include "secrets.h"
#include <DHT.h>
#include <HTTPClient.h>
#include <HTTPUpdate.h>
#include <PubSubClient.h>
#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <time.h>

const char *FIRMWARE_VERSION = "1.1.2";
const char *OTA_VERSION_URL = "https://raw.githubusercontent.com/frambudi75/"
                              "suhu-an-humidity-v2/main/firmware/version.txt";
const char *OTA_BIN_URL = "https://github.com/frambudi75/suhu-an-humidity-v2/"
                          "releases/latest/download/firmware.bin";

const char *GATEWAY_ID = "esp32-gateway-01";
const char *DEVICE_ID_1 = "esp32-thing-01";
const char *DEVICE_ID_2 = "esp32-thing-02";

// --- Sensor 1 Configuration ---
#define DHTPIN_1 4      // Pin GPIO4 pada SparkFun ESP32 Thing
#define DHTTYPE_1 DHT21 // DHT21 (AM2301)

// --- Sensor 2 Configuration ---
#define DHTPIN_2 5      // Pin GPIO5 pada SparkFun ESP32 Thing
#define DHTTYPE_2 DHT22 // Ganti ke DHT11 atau DHT21 sesuai stok sensor kedua

// Offset kalibrasi terpisah per sensor
const float TEMP_OFFSET_1 = 0.0;
const float HUM_OFFSET_1 = 0.0;
const float TEMP_OFFSET_2 = 0.0;
const float HUM_OFFSET_2 = 0.0;

DHT dht1(DHTPIN_1, DHTTYPE_1);
DHT dht2(DHTPIN_2, DHTTYPE_2);
WiFiClient espClient;
PubSubClient mqtt(espClient);

// MQTT Topics
String topicGatewayStatus = String("gateways/") + GATEWAY_ID + "/status";
String topicTelemetry1 = String("devices/") + DEVICE_ID_1 + "/telemetry";
String topicTelemetry2 = String("devices/") + DEVICE_ID_2 + "/telemetry";

unsigned long lastSend = 0;
unsigned long lastWifiAttempt = 0;
unsigned long lastMqttAttempt = 0;
unsigned long lastOtaCheck = 0;
unsigned long sequence1 = 0;
unsigned long sequence2 = 0;

const unsigned long SEND_INTERVAL_MS = 5000;
const unsigned long WIFI_RETRY_MS = 10000;
const unsigned long MQTT_RETRY_MS = 5000;
const unsigned long OTA_CHECK_MS = 21600000; // Cek update tiap 6 jam
const unsigned long OTA_RETRY_MS = 60000;    // Retry 1 menit jika HTTP gagal
unsigned long otaInterval = OTA_CHECK_MS;

// [WiFi] Koneksi & auto-reconnect non-blocking
void ensureWiFi() {
  if (WiFi.status() == WL_CONNECTED)
    return;

  unsigned long now = millis();
  if (now - lastWifiAttempt >= WIFI_RETRY_MS || lastWifiAttempt == 0) {
    lastWifiAttempt = now;
    Serial.print("Menghubungkan ke WiFi ");
    Serial.println(WIFI_SSID);
    WiFi.mode(WIFI_STA);
    WiFi.setAutoReconnect(true);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  }
}

// [MQTT] Koneksi broker & registrasi LWT gateway
void ensureMQTT() {
  if (WiFi.status() != WL_CONNECTED || mqtt.connected())
    return;

  unsigned long now = millis();
  if (now - lastMqttAttempt < MQTT_RETRY_MS && lastMqttAttempt != 0)
    return;
  lastMqttAttempt = now;

  Serial.print("Menghubungkan ke MQTT Broker...");
  if (mqtt.connect(GATEWAY_ID, nullptr, nullptr, topicGatewayStatus.c_str(), 1,
                   true, "offline")) {
    Serial.println(" terhubung!");
    mqtt.publish(topicGatewayStatus.c_str(), "online", true);
  } else {
    Serial.print(" gagal, rc=");
    Serial.println(mqtt.state());
  }
}

// [NTP] Validasi waktu epoch agar tidak mengirim timestamp 1970
bool isTimeValid() { return time(nullptr) > 1700000000; }

// [Telemetry] Baca sensor DHT, validasi rentang, & publish ke MQTT
void publishSensor(DHT &sensor, const String &topic, float tOffset,
                   float hOffset, unsigned long &seq, const char *label) {
  float humidity = sensor.readHumidity();
  float temperature = sensor.readTemperature();

  if (isnan(humidity) || isnan(temperature)) {
    Serial.print(label);
    Serial.println(": tidak terbaca / belum terpasang");
    return;
  }

  if (temperature < -40.0 || temperature > 80.0 || humidity < 0.0 ||
      humidity > 100.0) {
    Serial.print(label);
    Serial.println(": pembacaan mentah di luar rentang valid");
    return;
  }

  temperature += tOffset;
  humidity += hOffset;

  if (temperature < -40.0 || temperature > 80.0 || humidity < 0.0 ||
      humidity > 100.0) {
    Serial.print(label);
    Serial.println(": hasil kalibrasi di luar rentang valid");
    return;
  }

  long nowEpoch = isTimeValid() ? (long)time(nullptr) : 0;
  seq++;

  char payload[180];
  snprintf(payload, sizeof(payload),
           "{\"gateway_id\":\"%s\",\"temperature\":%.2f,\"humidity\":%.2f,"
           "\"timestamp\":%ld,"
           "\"sequence\":%lu}",
           GATEWAY_ID, temperature, humidity, nowEpoch, seq);

  if (mqtt.publish(topic.c_str(), payload)) {
    Serial.print(label);
    Serial.print(" terkirim: ");
    Serial.println(payload);
  } else {
    Serial.print(label);
    Serial.println(" gagal publish MQTT");
  }
}

// [OTA] Perbandingan versi SemVer (major.minor.patch)
bool isNewerVersion(const String &latest, const String &current) {
  int lMaj = 0, lMin = 0, lPat = 0;
  int cMaj = 0, cMin = 0, cPat = 0;
  sscanf(latest.c_str(), "%d.%d.%d", &lMaj, &lMin, &lPat);
  sscanf(current.c_str(), "%d.%d.%d", &cMaj, &cMin, &cPat);
  if (lMaj != cMaj)
    return lMaj > cMaj;
  if (lMin != cMin)
    return lMin > cMin;
  return lPat > cPat;
}

// [OTA] Cek versi terbaru di GitHub & unduh firmware.bin jika ada update
bool checkOTA() {
  Serial.println("[OTA] Memulai pemeriksaan...");

  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("[OTA] WiFi belum terhubung.");
    return false;
  }

  Serial.printf("[OTA] WiFi IP: %s\n", WiFi.localIP().toString().c_str());

  WiFiClientSecure client;
  client.setInsecure();

  HTTPClient http;
  http.setTimeout(10000);
  if (!http.begin(client, OTA_VERSION_URL)) {
    Serial.println("[OTA] Gagal memulai HTTP connection.");
    return false;
  }

  int code = http.GET();
  Serial.printf("[OTA] HTTP status: %d\n", code);

  if (code != HTTP_CODE_OK) {
    Serial.printf("[OTA] Gagal mengambil version.txt: %s\n",
                  http.errorToString(code).c_str());
    http.end();
    return false;
  }

  String latestVersion = http.getString();
  latestVersion.trim();
  http.end();

  Serial.printf("[OTA] Versi server: %s\n", latestVersion.c_str());
  Serial.printf("[OTA] Versi perangkat: %s\n", FIRMWARE_VERSION);

  if (latestVersion.length() == 0) {
    Serial.println("[OTA] Versi server kosong.");
    return false;
  }

  if (isNewerVersion(latestVersion, FIRMWARE_VERSION)) {
    Serial.println("[OTA] Versi baru ditemukan. Memulai download...");
    httpUpdate.setFollowRedirects(HTTPC_STRICT_FOLLOW_REDIRECTS);
    t_httpUpdate_return ret = httpUpdate.update(client, OTA_BIN_URL);

    if (ret == HTTP_UPDATE_FAILED) {
      Serial.printf("[OTA] Download/install gagal (%d): %s\n",
                    httpUpdate.getLastError(),
                    httpUpdate.getLastErrorString().c_str());
      return false;
    } else if (ret == HTTP_UPDATE_NO_UPDATES) {
      Serial.println("[OTA] Tidak ada update.");
    }
  } else {
    Serial.println("[OTA] Firmware sudah terbaru.");
  }
  return true;
}

// [Lifecycle] Inisialisasi serial, sensor, WiFi, NTP, & MQTT
void setup() {
  Serial.begin(115200);
  Serial.printf("\n===== ESP32 BOOT (Firmware v%s) =====\n", FIRMWARE_VERSION);
  dht1.begin();
  dht2.begin();
  ensureWiFi();
  configTime(7 * 3600, 0, "pool.ntp.org",
             "time.nist.gov"); // Sinkronisasi NTP (WIB)
  mqtt.setServer(MQTT_SERVER, MQTT_PORT);
  mqtt.setBufferSize(256);
  mqtt.setKeepAlive(30);
  mqtt.setSocketTimeout(5);
  lastOtaCheck = millis() - OTA_CHECK_MS; // Langsung cek OTA saat boot
}

// [Lifecycle] Loop utama: WiFi, OTA check, MQTT, & kirim telemetri tiap 5 detik
void loop() {
  ensureWiFi();

  unsigned long now = millis();
  if (WiFi.status() == WL_CONNECTED && now - lastOtaCheck >= otaInterval) {
    lastOtaCheck = now;
    otaInterval = checkOTA() ? OTA_CHECK_MS : OTA_RETRY_MS;
  }

  ensureMQTT();
  mqtt.loop();

  if (!mqtt.connected())
    return;

  if (now - lastSend >= SEND_INTERVAL_MS) {
    lastSend = now;
    publishSensor(dht1, topicTelemetry1, TEMP_OFFSET_1, HUM_OFFSET_1, sequence1,
                  "Sensor 1 (GPIO4)");
    publishSensor(dht2, topicTelemetry2, TEMP_OFFSET_2, HUM_OFFSET_2, sequence2,
                  "Sensor 2 (GPIO5)");
  }
}
