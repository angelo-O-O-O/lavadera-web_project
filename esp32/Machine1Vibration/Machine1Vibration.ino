#include <HTTPClient.h>
#include <WiFi.h>

const int vibrationPin = 27;
const bool vibrationIsLow = true;

const char* wifiSsid = "HUAWEI-2.4G-SSFG";
const char* wifiPassword = "*ViC&gRaCe0718*";
const char* telemetryUrl = "http://192.168.18.3/lavadera3.0/client/api.php?action=telemetry";
const char* deviceApiKey = "37FA7D83EF258E3E0EBBA12771EEEA43D67C003F83507FA0297110BF13402EFB";

const unsigned long debounceMs = 25;
const unsigned long pulseWindowMs = 2000;
const unsigned int pulsesToConfirm = 6;
const unsigned long activeHoldMs = 20000;
const unsigned long telemetryEveryMs = 3000;
const unsigned long wifiRetryMs = 10000;

unsigned long candidateChangedMs = 0;
unsigned long pulseWindowStartedMs = 0;
unsigned long lastQualifiedVibrationMs = 0;
unsigned long lastWifiAttemptMs = 0;
unsigned long lastStatusLogMs = 0;
unsigned int pulseCount = 0;
bool candidateActive = false;
bool stableActive = false;
bool hasQualifiedVibration = false;
bool wifiAttempted = false;
bool machineInUse = false;
portMUX_TYPE stateMux = portMUX_INITIALIZER_UNLOCKED;

bool readVibrationActive()
{
  const int raw = digitalRead(vibrationPin);
  return vibrationIsLow ? raw == LOW : raw == HIGH;
}

void qualifyVibration(unsigned long now)
{
  lastQualifiedVibrationMs = now;
  hasQualifiedVibration = true;
}

void sampleVibration(unsigned long now)
{
  const bool rawActive = readVibrationActive();
  if (rawActive != candidateActive) {
    candidateActive = rawActive;
    candidateChangedMs = now;
  }

  if (candidateActive != stableActive && now - candidateChangedMs >= debounceMs) {
    stableActive = candidateActive;

    if (stableActive) {
      if (pulseCount == 0 || now - pulseWindowStartedMs > pulseWindowMs) {
        pulseWindowStartedMs = now;
        pulseCount = 0;
      }
      if (pulseCount < pulsesToConfirm) pulseCount++;
      if (pulseCount >= pulsesToConfirm) qualifyVibration(now);
    }
  }

  const bool active = hasQualifiedVibration && now - lastQualifiedVibrationMs < activeHoldMs;
  portENTER_CRITICAL(&stateMux);
  machineInUse = active;
  portEXIT_CRITICAL(&stateMux);
}

void telemetryTask(void* parameter)
{
  (void) parameter;

  for (;;) {
    const unsigned long now = millis();
    if (WiFi.status() != WL_CONNECTED) {
      if (!wifiAttempted || now - lastWifiAttemptMs >= wifiRetryMs) {
        wifiAttempted = true;
        lastWifiAttemptMs = now;
        Serial.println("Connecting to Wi-Fi...");
        WiFi.begin(wifiSsid, wifiPassword);
      }
      vTaskDelay(pdMS_TO_TICKS(telemetryEveryMs));
      continue;
    }

    bool active;
    portENTER_CRITICAL(&stateMux);
    active = machineInUse;
    portEXIT_CRITICAL(&stateMux);

    WiFiClient wifiClient;
    HTTPClient http;
    http.setConnectTimeout(1500);
    http.setTimeout(5000);
    if (!http.begin(wifiClient, telemetryUrl)) {
      Serial.println("Could not start the machine telemetry request.");
    } else {
      http.addHeader("Content-Type", "application/json");
      http.addHeader("X-Device-Key", deviceApiKey);
      const String body = String("{\"vibration_active\":") + (active ? "true}" : "false}");
      const int responseCode = http.POST(body);
      if (responseCode >= 200 && responseCode < 300) {
        Serial.printf("Machine 1 sensor report accepted: %s\n", active ? "CYCLE ACTIVE" : "SENSOR QUIET");
      } else if (responseCode < 0) {
        Serial.printf("Machine 1 telemetry connection failed (%d): %s\n",
          responseCode, http.errorToString(responseCode).c_str());
      } else {
        Serial.printf("Machine 1 telemetry failed (HTTP %d): %s\n", responseCode, http.getString().c_str());
      }
      http.end();
    }

    vTaskDelay(pdMS_TO_TICKS(telemetryEveryMs));
  }
}

void setup()
{
  Serial.begin(115200);
  pinMode(vibrationPin, INPUT);

  const unsigned long now = millis();
  candidateActive = readVibrationActive();
  stableActive = candidateActive;
  candidateChangedMs = now;
  pulseWindowStartedMs = now;

  WiFi.mode(WIFI_STA);
  Serial.println("Machine 1 vibration monitor ready.");
  Serial.println("Calibrate the sensor so its output is steady while the machine is idle.");

  xTaskCreatePinnedToCore(telemetryTask, "machineTelemetry", 6144, nullptr, 1, nullptr, 0);
}

void loop()
{
  const unsigned long now = millis();
  sampleVibration(now);

  if (now - lastStatusLogMs >= 10000) {
    lastStatusLogMs = now;
    bool active;
    portENTER_CRITICAL(&stateMux);
    active = machineInUse;
    portEXIT_CRITICAL(&stateMux);
    Serial.printf("Machine 1 cycle signal: %s | DO=%s | RAW=%s | pulses=%u/%u | stable=%s\n",
      active ? "ACTIVE" : "QUIET",
      readVibrationActive() ? "ACTIVE" : "IDLE",
      digitalRead(vibrationPin) == HIGH ? "HIGH" : "LOW",
      pulseCount,
      pulsesToConfirm,
      stableActive ? "ACTIVE" : "IDLE");
  }

  delay(2);
}
