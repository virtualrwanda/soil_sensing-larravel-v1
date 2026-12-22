# SoilScan ESP32 firmware

Open `SoilScanESP32/SoilScanESP32.ino` using Arduino IDE with the Espressif ESP32 board package. Copy `device_config.example.h` to `device_config.h` in that same sketch folder and fill in Wi-Fi, registered device serial, API key and trusted root CA. These local credentials are ignored by Git. No ArduinoJson dependency is needed. Select **ESP32 Dev Module** and Serial Monitor **115200**.

The default pins match the pasted sketch: RX/RO 33, TX/DI 25, DE 27, active-low RE 26. This differs from your earlier sketch (RX26/TX27/RE33/DE25); set the four macros to your actual wiring before flashing. Use an ESP32-compatible 3.3V RS485 transceiver, common ground and sensor supply as specified by the probe manual. Never feed a 5V RO signal directly to an ESP32 GPIO.

Default profile is the attached contiguous **4800 baud**, slave 1, FC03, registers 0?6. Set SENSOR_SPARSE_PROFILE=1 for the earlier **9600 baud** sparse register probe. Confirm register mapping and scaling against the actual probe manual: this sketch assumes moisture/temp/pH divide by 10, signed 16-bit temperature, and unscaled EC/NPK. It cannot auto-detect a different sensor register map.

The device submits JSON to `https://soil-sensing-laravel.vercel.app/api/readings`, with `serial`, UTC `time`, `n`, `p`, `k`, `ph`, `moisture`, `temperature`, `ec`. Values without a valid fresh Modbus read are null, not stale values or zero. If every parameter fails, it skips the upload. Farm/crop/location come from the account's registered device; this board has no GPS. No air humidity or gas measurements are fabricated.

HTTPS certificate verification is mandatory. Install the correct issuing root CA PEM from a trusted source; the firmware refuses cloud requests if it is blank and never calls setInsecure(). NTP time must synchronize before uploads. Device API keys are generated under **Device setup**; database credentials and APP_KEY never belong in firmware.

A saved reading returns 201. Wrong/disabled key returns 401, validation returns 422, throttling 429. Wi-Fi reconnect attempts are spaced 30 seconds apart. HTTP requests have bounded timeouts; failures back off up to 15 minutes and the next attempt uses a fresh sample. A 401/403 stops submissions until credentials are fixed and firmware rebooted. The server does not deduplicate retries, so this sketch does not replay the same ambiguous request. This trades guaranteed delivery for avoiding duplicate samples; there is no offline persistent queue.

Default upload interval: 300 seconds, configurable in `device_config.h`. The server's saved reporting interval is not fetched/applied by this sketch. Modbus reads are bounded blocking operations; this is cooperative loop scheduling, not fully asynchronous firmware. Sensor reads/logging continue without cloud configuration.

Validation: reviewed against the Laravel endpoint contract. An ESP32 toolchain and hardware are required to compile, flash and validate register scaling/TLS/network behavior; they were not available in this workspace.

## Wi-Fi indicator and remote transfer controls

Install **ArduinoJson 7** through Arduino Library Manager for configuration parsing. The sketch now polls `/api/device/config` every 30 seconds, applies `upload_enabled` and the dashboard reporting interval, and updates device last-contact time. No API key or root CA is printed. Pause/resume is controlled by the authenticated owner under **Device setup** using **Pause transfer / Enable transfer**. The readings API rejects paused device uploads with HTTP 409; configuration and heartbeat remain available. Disabling device access is separate and blocks all authenticated API requests.

Wi-Fi starts whenever an SSID is configured, independently of cloud credentials or pause state. LED: blink every 400 ms while connecting; solid ON with Wi-Fi; OFF if Wi-Fi is unconfigured. This means router connectivity, not successful cloud uploads. Default GPIO2 is a common onboard LED but boards vary; set WIFI_LED_PIN and WIFI_LED_ACTIVE_HIGH for your hardware, or -1 to disable. External LED requires an appropriate series resistor. Do not reuse UART or RS485 control pins for the LED. The LED runs in its own FreeRTOS task so it continues updating during sensor and HTTPS waits.

On boot uploads stay paused until valid authenticated settings arrive. Firmware stops uploads after 120 seconds without fresh settings; local readings continue. A failed or revoked credential is retried through configuration polling, so re-enabling an unchanged key can recover remotely. Replacing the key still requires updating the device. Changes normally reach firmware within 30 seconds plus bounded sensor/network processing time; a sensor sample can be in flight during a pause click. The server prevents new paused submissions. Polling requires internet and valid TLS/NTP configuration. No offline remote command can be delivered without connectivity.

The existing local device_config.h is preserved. New LED and polling macros have defaults, or copy them from the recreated public example. Firmware is not yet compiled/flashed in this workspace because the ESP32 toolchain is unavailable. Physical wiring and sensor scaling must be checked on the actual board.
