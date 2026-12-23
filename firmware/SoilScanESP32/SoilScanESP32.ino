#include <Arduino.h>
#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <time.h>
#include <math.h>
#include <cstring>
#include <cctype>
#include "device_config.h"
#include "SetupPortal.h"

#ifndef WIFI_LED_PIN
#define WIFI_LED_PIN 2
#endif
#ifndef WIFI_LED_ACTIVE_HIGH
#define WIFI_LED_ACTIVE_HIGH 1
#endif
#ifndef CONFIG_POLL_MS
#define CONFIG_POLL_MS 30000UL
#endif
#ifndef CONFIG_MAX_AGE_MS
#define CONFIG_MAX_AGE_MS 120000UL
#endif

constexpr uint8_t SLAVE = 1;
constexpr uint32_t SENSOR_BAUD = SENSOR_SPARSE_PROFILE ? 9600 : 4800;
constexpr uint32_t RESPONSE_TIMEOUT_MS = 1500;

const uint16_t sparseRegisters[] = {0x12, 0x13, 0x15, 0x06, 0x1E, 0x1F, 0x20};
const char *labels[] = {"Moisture %", "Temperature C", "EC uS/cm", "pH", "N mg/kg", "P mg/kg", "K mg/kg"};

struct Sample {
  double values[7];
  bool valid[7];
  time_t timestamp;
  uint32_t sampledAt;
  bool ready;
} sample = {};

uint32_t nextSample = 0, nextUpload = 0, lastWiFiAttempt = 0;
uint32_t failureDelay = 30000;
bool cloudReady = false, credentialsRejected = false, wifiConfigured = false;
bool remoteUploadEnabled = false, configReceived = false;
uint32_t nextConfigPoll = 0, lastConfigSuccess = 0, remoteIntervalMs = UPLOAD_INTERVAL_MS;

void wifiIndicator(void *) {
  // Dedicated task keeps the LED responsive during blocking Modbus/HTTPS operations.
  bool blink = false;
  for (;;) {
    if (WIFI_LED_PIN >= 0) {
      bool on = WiFi.status() == WL_CONNECTED;
      if (!on && wifiConfigured) { blink = !blink; on = blink; }
      digitalWrite(WIFI_LED_PIN, on ? (WIFI_LED_ACTIVE_HIGH ? HIGH : LOW) : (WIFI_LED_ACTIVE_HIGH ? LOW : HIGH));
    }
    vTaskDelay(pdMS_TO_TICKS(400));
  }
}

bool due(uint32_t now, uint32_t deadline) { return int32_t(now - deadline) >= 0; }

uint16_t crc16(const uint8_t *bytes, size_t count) {
  uint16_t crc = 0xFFFF;
  while (count--) {
    crc ^= *bytes++;
    for (uint8_t i = 0; i < 8; i++)
      crc = (crc & 1) ? (crc >> 1) ^ 0xA001 : crc >> 1;
  }
  return crc;
}

// Return true only for a CRC-valid FC03 frame from this slave and quantity.
bool readRegisters(uint16_t address, uint8_t quantity, uint16_t *out) {
  if (!quantity || quantity > 7) return false;
  uint8_t request[] = {SLAVE, 3, uint8_t(address >> 8), uint8_t(address), 0, quantity, 0, 0};
  const uint16_t crc = crc16(request, 6);
  request[6] = uint8_t(crc);
  request[7] = uint8_t(crc >> 8);

  while (Serial2.available()) Serial2.read();

  digitalWrite(RS485_RE, HIGH);
  digitalWrite(RS485_DE, HIGH);
  delay(1);
  Serial2.write(request, sizeof(request));
  Serial2.flush();
  digitalWrite(RS485_DE, LOW);
  digitalWrite(RS485_RE, LOW);

  uint8_t bytes[96];
  size_t used = 0;
  uint32_t start = millis();
  while (millis() - start < RESPONSE_TIMEOUT_MS) {
    while (Serial2.available()) {
      int b = Serial2.read();
      if (b < 0) break;
      if (used == sizeof(bytes)) { memmove(bytes, bytes + 1, --used); }
      bytes[used++] = uint8_t(b);
      for (size_t i = 0; i + 5 <= used; i++) {
        if (bytes[i] != SLAVE) continue;
        bool exception = bytes[i + 1] == 0x83;
        if (!exception && !(bytes[i + 1] == 3 && bytes[i + 2] == 2 * quantity)) continue;
        size_t size = exception ? 5 : 5 + 2 * quantity;
        if (i + size > used) continue;
        uint16_t got = uint16_t(bytes[i + size - 2]) | (uint16_t(bytes[i + size - 1]) << 8);
        if (crc16(bytes + i, size - 2) != got) continue;
        if (exception) {
          Serial.printf("[SENSOR] Modbus exception %u\n", bytes[i + 2]);
          return false;
        }
        for (uint8_t j = 0; j < quantity; j++)
          out[j] = (uint16_t(bytes[i + 3 + j * 2]) << 8) | bytes[i + 4 + j * 2];
        return true;
      }
    }
    delay(1);
  }
  Serial.printf("[SENSOR] No valid response for register 0x%04X\n", address);
  return false;
}

void takeSample() {
  sample.ready = false;
  uint16_t raw[7] = {};
  bool readOK[7] = {};

  if (SENSOR_SPARSE_PROFILE) {
    // FIX: reduced inter-read delay from 1000ms to 250ms — many RS485
    // NPK sensors only need ~100-200ms between sparse reads. If your
    // sensor needs the full second, bump this back up.
    for (uint8_t i = 0; i < 7; i++) {
      readOK[i] = readRegisters(sparseRegisters[i], 1, raw + i);
      delay(250);
    }
  } else {
    bool ok = readRegisters(0, 7, raw);
    for (uint8_t i = 0; i < 7; i++) readOK[i] = ok;
  }

  double values[] = {
    raw[0] / 10.0,
    int16_t(raw[1]) / 10.0,
    double(raw[2]),
    raw[3] / 10.0,
    double(raw[4]),
    double(raw[5]),
    double(raw[6])
  };

  unsigned count = 0;
  for (uint8_t i = 0; i < 7; i++) {
    bool ok = readOK[i] && isfinite(values[i]);
    if (i == 0) ok = ok && values[i] <= 100;
    if (i == 1) ok = ok && values[i] >= -50 && values[i] <= 100;
    if (i == 3) ok = ok && values[i] <= 14;
    if (i != 1 && (raw[i] == 0xFFFF || raw[i] == 0x7FFF)) ok = false;
    sample.valid[i] = ok;
    sample.values[i] = ok ? values[i] : NAN;
    if (ok) {
      count++;
      Serial.printf("[SOIL] %s: %.1f\n", labels[i], values[i]);
    } else {
      Serial.printf("[SOIL] %s: unavailable\n", labels[i]);
    }
  }

  sample.timestamp = time(nullptr);
  sample.sampledAt = millis();
  sample.ready = count > 0;
  Serial.printf("[SENSOR] Fresh parameters: %u/7\n", count);
}

bool safeIdentifier(const char *s) {
  if (!s || !strlen(s) || strlen(s) > 120) return false;
  for (; *s; s++)
    if (!isalnum((unsigned char)*s) && *s != '-' && *s != '_') return false;
  return true;
}

void keepWiFi() {
  if (!wifiConfigured || WiFi.status() == WL_CONNECTED) return;
  if (millis() - lastWiFiAttempt < 30000) return;
  lastWiFiAttempt = millis();
  WiFi.disconnect();
  WiFi.begin(deviceSettings.ssid.c_str(), deviceSettings.password.c_str());
  Serial.println("[WIFI] Reconnecting to configured router...");
}

void fetchRemoteSettings() {
  if (!cloudReady || WiFi.status() != WL_CONNECTED || time(nullptr) < 1700000000 || !due(millis(), nextConfigPoll))
    return;
  nextConfigPoll = millis() + CONFIG_POLL_MS;

  WiFiClientSecure client;
  client.setCACert(deviceSettings.ca.c_str());
  client.setHandshakeTimeout(10);

  HTTPClient http;
  http.setConnectTimeout(5000);
  http.setTimeout(10000);

  if (!http.begin(client, String(deviceSettings.baseUrl.c_str()) + "/api/device/config?serial=" + deviceSettings.serial.c_str()))
    return;

  http.addHeader("Accept", "application/json");
  http.addHeader("Authorization", String("Bearer ") + deviceSettings.key.c_str());

  int code = http.GET();
  if (code == 200) {
    String body = http.getString();
    JsonDocument config;
    if (body.length() > 12000 || deserializeJson(config, body) ||
        !config["upload_enabled"].is<bool>() ||
        !config["report_interval_seconds"].is<unsigned long>()) {
      configReceived = false;
      remoteUploadEnabled = false;
      Serial.println("[CONTROL] Invalid settings; transfer paused.");
    } else {
      unsigned long seconds = config["report_interval_seconds"].as<unsigned long>();
      if (seconds < 30 || seconds > 86400) {
        configReceived = false;
        remoteUploadEnabled = false;
      } else {
        bool wasEnabled = remoteUploadEnabled;
        uint32_t oldInterval = remoteIntervalMs;
        remoteUploadEnabled = config["upload_enabled"].as<bool>();
        remoteIntervalMs = seconds * 1000UL;
        configReceived = true;
        credentialsRejected = false;
        lastConfigSuccess = millis();
        if (remoteUploadEnabled && (!wasEnabled || oldInterval != remoteIntervalMs)) {
          nextUpload = millis();
          nextSample = millis();
          sample.ready = false;
        }
        if (!remoteUploadEnabled) sample.ready = false;
        Serial.printf("[CONTROL] Cloud transfer %s | interval %lu s\n",
                      remoteUploadEnabled ? "ENABLED" : "PAUSED", seconds);
      }
    }
  } else {
    Serial.printf("[CONTROL] Configuration fetch failed: %d\n", code);
    if (code == 401 || code == 403) {
      remoteUploadEnabled = false;
      configReceived = false;
      credentialsRejected = true;
    }
  }
  http.end();
}

String jsonNumber(uint8_t index) {
  return sample.valid[index] ? String(sample.values[index], 2) : String("null");
}

void uploadIfDue() {
  if (!cloudReady || credentialsRejected || !configReceived || !remoteUploadEnabled || !due(millis(), nextUpload))
    return;

  if (millis() - lastConfigSuccess > CONFIG_MAX_AGE_MS) {
    remoteUploadEnabled = false;
    Serial.println("[CONTROL] Settings expired; transfer paused until reconnect.");
    return;
  }

  if (WiFi.status() != WL_CONNECTED || time(nullptr) < 1700000000) return;

  nextUpload = millis() + failureDelay;

  if (!sample.ready || millis() - sample.sampledAt > 30000) {
    Serial.println("[CLOUD] Waiting for a fresh sample.");
    return;
  }
  if (sample.timestamp < 1700000000) { sample.ready = false; return; }

  char stamp[32];
  struct tm utc;
  gmtime_r(&sample.timestamp, &utc);
  strftime(stamp, sizeof(stamp), "%Y-%m-%dT%H:%M:%SZ", &utc);

  String payload = "{\"serial\":\"" + String(deviceSettings.serial.c_str()) + "\",\"time\":\"" + String(stamp) + "\"";
  const char *keys[] = {"moisture", "temperature", "ec", "ph", "n", "p", "k"};
  for (uint8_t i = 0; i < 7; i++)
    payload += ",\"" + String(keys[i]) + "\":" + jsonNumber(i);
  payload += "}";

  WiFiClientSecure client;
  client.setCACert(deviceSettings.ca.c_str());
  client.setHandshakeTimeout(10);

  HTTPClient http;
  http.setConnectTimeout(5000);
  http.setTimeout(10000);

  String endpoint = String(deviceSettings.baseUrl.c_str()) + "/api/readings";
  if (!http.begin(client, endpoint)) {
    Serial.println("[CLOUD] HTTPS initialization failed.");
    return;
  }

  http.setFollowRedirects(HTTPC_DISABLE_FOLLOW_REDIRECTS);
  http.addHeader("Accept", "application/json");
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Authorization", String("Bearer ") + deviceSettings.key.c_str());

  int code = http.POST(payload);
  http.end();

  // Never blindly replay a sample: the server currently has no idempotency key.
  sample.ready = false;

  if (code == 201) {
    failureDelay = 30000;
    nextUpload = millis() + remoteIntervalMs;
    Serial.println("[CLOUD] Reading saved (201).");
  } else {
    if (code == 409) {
      remoteUploadEnabled = false;
      configReceived = false;
      nextConfigPoll = millis();
      Serial.println("[CONTROL] Server paused transfer.");
    } else if (code == 401 || code == 403) {
      credentialsRejected = true;
      Serial.println("[CLOUD] Access denied. Check serial/key and enabled state; configuration polling will retry.");
    } else if (code == 422) {
      Serial.println("[CLOUD] Invalid payload or sensor range (422). Check serial and units.");
    } else if (code == 429) {
      Serial.println("[CLOUD] Rate limited (429). Backing off.");
    } else {
      Serial.printf("[CLOUD] HTTP/transport failure %d. Next attempt uses a fresh sample.\n", code);
    }
    failureDelay = failureDelay >= 450000 ? 900000 : failureDelay * 2;
    nextUpload = millis() + failureDelay;
  }
}

void setup() {
  Serial.begin(115200);
  delay(250);
  loadDeviceSettings();
  pinMode(SETUP_BUTTON_PIN,INPUT_PULLUP);
  Serial.println("[SETUP] Hold BOOT now (after reset) to open Wi-Fi setup.");
  bool requestSetup=false;uint32_t window=millis(),pressed=0;
  while(millis()-window<3000){if(digitalRead(SETUP_BUTTON_PIN)==LOW){if(!pressed)pressed=millis();if(millis()-pressed>=600)requestSetup=true;}else pressed=0;delay(10);}
  if(requestSetup || !deviceSettings.complete()){startSetupPortal();if(setupPortalActive)return;}
  pinMode(RS485_RE, OUTPUT);
  pinMode(RS485_DE, OUTPUT);
  digitalWrite(RS485_DE, LOW);
  digitalWrite(RS485_RE, LOW);

  Serial2.begin(SENSOR_BAUD, SERIAL_8N1, RS485_RX, RS485_TX);

  cloudReady =
    strlen(deviceSettings.ssid.c_str()) && strcmp(deviceSettings.ssid.c_str(), "YOUR_WIFI_SSID") != 0 &&
    safeIdentifier(deviceSettings.serial.c_str()) && strcmp(deviceSettings.serial.c_str(), "YOUR_REGISTERED_SERIAL") != 0 &&
    strlen(deviceSettings.key.c_str()) >= 32 && strcmp(deviceSettings.key.c_str(), "YOUR_DEVICE_KEY") != 0 &&
    strlen(deviceSettings.ca.c_str()) > 0 &&
    strncmp(deviceSettings.baseUrl.c_str(), "https://", 8) == 0;

  Serial.printf("[BOOT] SoilScan | baud=%lu RX=%d TX=%d RE=%d DE=%d\n",
                (unsigned long)SENSOR_BAUD, RS485_RX, RS485_TX, RS485_RE, RS485_DE);

  wifiConfigured = strlen(deviceSettings.ssid.c_str()) && strcmp(deviceSettings.ssid.c_str(), "YOUR_WIFI_SSID") != 0;

  if (WIFI_LED_PIN >= 0) {
    pinMode(WIFI_LED_PIN, OUTPUT);
    digitalWrite(WIFI_LED_PIN, WIFI_LED_ACTIVE_HIGH ? LOW : HIGH);
  }
  xTaskCreate(wifiIndicator, "wifi-led", 2048, nullptr, 1, nullptr);

  if (wifiConfigured) {
    WiFi.persistent(false);
    WiFi.mode(WIFI_STA);
    WiFi.setAutoReconnect(true);
    WiFi.begin(deviceSettings.ssid.c_str(), deviceSettings.password.c_str());
    lastWiFiAttempt = millis();
    configTime(0, 0, "pool.ntp.org", "time.google.com");
  }

  // FIX: initialize timers so first sample/upload don't fire mid-boot
  nextSample = millis() + 1000;              // first sample 1s after boot
  nextConfigPoll = millis() + 5000;          // first config poll 5s after boot (lets NTP sync)
  nextUpload = millis() + UPLOAD_INTERVAL_MS;

  if (!cloudReady)
    Serial.println("[CLOUD] Disabled: configure WiFi, device serial/key and trusted CA in device_config.h.");
}

void loop() {
  if(setupPortalActive){handleSetupPortal();return;}
  keepWiFi();
  fetchRemoteSettings();

  if (due(millis(), nextSample)) {
    takeSample();
    nextSample = millis() + SAMPLE_INTERVAL_MS;
  }

  uploadIfDue();
  delay(10);
}
