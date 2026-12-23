# SoilScan ESP32 - complete firmware

## Install and upload

1. Open `SoilScanESP32/SoilScanESP32.ino` in Arduino IDE. Keep `SetupPortal.h` beside it.
2. Install the Espressif ESP32 board package and **ArduinoJson 7**. WebServer and Preferences come with the ESP32 package.
3. Copy `device_config.example.h` to `device_config.h` if you do not already have a local configuration. The ZIP includes a placeholder configuration. Your existing local credentials must not be overwritten.
4. Select **ESP32 Dev Module** only for compatible classic ESP32 boards. Confirm flash size for your actual module. Serial Monitor: **115200**.
5. Upload. If the board reports ROM checksum errors before `[BOOT]`, disconnect peripherals, check board/flash settings and power, and verify a minimal sketch first. Changing Wi-Fi code does not fix a corrupt boot image.

## Configure using the device access point

Immediately after startup, hold BOOT for about one second during the three-second setup window. Do not hold it while pressing reset: that enters the ROM download mode. Incomplete credentials also open setup automatically.

Connect to `SoilScan-Setup-XXXX` with the temporary random WPA password displayed in Serial Monitor. Open `http://192.168.4.1/`. Enter router SSID/password, server base URL, registered serial and the API key generated under the dashboard's **Device setup** page. Blank password/key fields preserve existing values. Select the explicit open-network checkbox only for a router without a password.

The setup form supports an optional trusted root CA replacement. The public example includes GTS Root R1 for the currently verified Vercel certificate chain. Do not disable certificate verification. If the server certificate provider changes, update the trusted root from the provider's official certificate repository.

Save restarts the board. Settings persist in Preferences/NVS and override header credentials after reboot. The setup AP closes after ten minutes. While setup is open, sensing and cloud transfer are suspended to keep the form responsive. The local HTTP form runs only on the WPA-protected AP; do not expose it to the internet. Credentials are not hardware-encrypted by this sketch; physical flash access can reveal them. Erasing flash removes saved settings.

## Server endpoints

Use the base URL **without `/api` or a trailing endpoint**:

```text
https://soil-sensing-laravel.vercel.app
```

- `GET /api/device/config?serial=YOUR_SERIAL`: authenticated pause/enable state and reporting interval.
- `POST /api/readings`: sensor JSON including serial, UTC time, moisture, temperature, ec, ph, n, p, k.
- `POST /api/device/heartbeat`: optional connectivity-only JSON with serial. Firmware configuration polls already update last contact.

Headers: `Authorization: Bearer DEVICE_KEY`, `Accept: application/json`, and for POST `Content-Type: application/json`. Device keys are separate from database credentials, account passwords and APP_KEY. Legacy `/api/api/...` paths remain supported by the server; new configuration should use canonical paths.

## Wi-Fi LED and remote controls

Wi-Fi connects whenever an SSID is configured. The LED blinks while connecting, stays on for router connectivity, and stays off if Wi-Fi is unconfigured. This does not indicate cloud upload success. Default GPIO2 is common on classic ESP32 Dev Modules; adjust WIFI_LED_PIN and WIFI_LED_ACTIVE_HIGH for your board or set the pin to -1. An external LED needs an appropriate series resistor and must not share the RS485 pins.

On **Device setup**, choose **Pause transfer** or **Enable transfer**. The firmware polls settings every 30 seconds, continues sensing while paused, and applies the reporting interval from the dashboard. On boot it waits for valid settings before uploading. Without fresh settings for 120 seconds, uploads pause until configuration recovers. Changes normally reach the device within 30 seconds plus sensor/network processing time. Server-side pause immediately rejects new submissions with 409; an in-flight sample may already have been accepted before the pause click.

Disabling device access is separate: all authenticated endpoints are blocked. Configuration polling retries so re-enabling an unchanged key can recover remotely. Rotating a key requires updating the device configuration.

## Wiring and sensor profiles

Default pins match the later pasted sketch: RX/RO 33, TX/DI 25, DE 27, active-low RE 26. Your earlier sketch used different pins; use the actual wiring. Use a 3.3V-compatible RS485 transceiver, common ground and the sensor supply specified by its manual. Do not feed 5V RO directly to an ESP32 input.

SENSOR_SPARSE_PROFILE=0 selects slave 1, 4800 baud, FC03 registers 0-6. Set it to 1 for the earlier sparse 9600-baud map. Register mapping and scaling must match the actual probe manual. Current assumptions: moisture/temp/pH divided by 10, signed 16-bit temperature, unscaled EC in microSiemens/cm and elemental N/P/K in mg/kg. Sparse request gap in the current sketch is 250 ms; increase it if required by the probe.

## Reliability and limits

CRC-valid fresh samples only. Invalid parameters become null, never stale values or fabricated zeroes; fully invalid samples are skipped. No air humidity, GPS or gas values are fabricated. HTTPS requires a trusted root and synchronized NTP time. Failures back off up to 15 minutes; no blind replay of a sample after an ambiguous POST because the server currently does not deduplicate retries. There is no persistent offline queue.

HTTP results: 201 saved, 401 invalid/disabled credentials, 409 paused, 422 validation failure, 429 rate-limited. Modbus and HTTPS are bounded blocking operations inside a cooperative loop; the LED uses a separate FreeRTOS task.

Firmware compilation, flashing, physical Wi-Fi/LED checks and probe calibration still require an ESP32 toolchain and hardware. They have not been completed in this workspace. Backend authentication, pause/resume and API path behavior have automated tests.
