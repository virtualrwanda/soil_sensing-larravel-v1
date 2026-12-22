#pragma once
#define WIFI_SSID "YOUR_WIFI_SSID"
#define WIFI_PASSWORD "YOUR_WIFI_PASSWORD"
#define DEVICE_SERIAL "YOUR_REGISTERED_SERIAL"
#define DEVICE_API_KEY "YOUR_DEVICE_KEY"
#define SERVER_BASE_URL "https://soil-sensing-laravel.vercel.app"
static const char SERVER_ROOT_CA[] = R"PEM()PEM";
#define RS485_RX 33
#define RS485_TX 25
#define RS485_DE 27
#define RS485_RE 26
#define SENSOR_SPARSE_PROFILE 0
#define SAMPLE_INTERVAL_MS 10000UL
#define UPLOAD_INTERVAL_MS 300000UL
// GPIO2 is a common ESP32 Dev Module LED. Confirm your board's actual LED pin.
// Use -1 to disable. External LED: GPIO -> 220-1000 ohm resistor -> LED -> GND.
#define WIFI_LED_PIN 2
#define WIFI_LED_ACTIVE_HIGH 1
#define CONFIG_POLL_MS 30000UL
#define CONFIG_MAX_AGE_MS 120000UL
