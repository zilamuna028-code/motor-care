/*
 * ============================================================
 *  RFID Attendance System — ESP32 Firmware
 *  Hardware: ESP32 + MFRC522 + LCD I2C 16x2 + Buzzer + Button
 * ============================================================
 *  Library yang dibutuhkan (install via Library Manager):
 *    - MFRC522        by GithubCommunity
 *    - LiquidCrystal_I2C  by Frank de Brabander
 *    - ArduinoJson    by Benoit Blanchon (v7)
 *    - WiFi           (bawaan ESP32)
 *    - HTTPClient     (bawaan ESP32)
 * ============================================================
 */

#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <SPI.h>
#include <MFRC522.h>
#include <Wire.h>
#include <LiquidCrystal_I2C.h>

// ---------------------------------------------------------------
// === KONFIGURASI — Sesuaikan dengan setup Anda ===
// ---------------------------------------------------------------

// WiFi
const char* WIFI_SSID     = "Redmi";
const char* WIFI_PASSWORD = "09876543";

// Server — ganti sesuai IP/domain server PHP Anda
const char* SERVER_HOST = "192.168.159.6";
const uint16_t SERVER_PORT = 80;
const char* SERVER_PATH = "/rfid-absensi/dashboard";
const char* API_ABSENSI   = "/api/absensi.php";
const char* API_PENDING   = "/api/set_pending_uid.php";
const char* API_REG_MODE  = "/api/registration_mode.php";

// ---------------------------------------------------------------
// Pin Configuration
// ---------------------------------------------------------------
// MFRC522 (SPI)
#define RFID_SS_PIN   5   // SDA/SS
#define RFID_RST_PIN  4

// Buzzer
#define BUZZER_PIN    2

// Tombol mode (tekan untuk masuk mode registrasi)
#define BTN_MODE_PIN  15

// LED Status (opsional — bisa skip jika tidak ada)
#define LED_GREEN     13
#define LED_RED       12

// LCD I2C — default alamat 0x27 (bisa juga 0x3F, scan dengan I2C scanner)
#define LCD_ADDR      0x27
#define LCD_COLS      16
#define LCD_ROWS      2

// ---------------------------------------------------------------
// Mode operasi
// ---------------------------------------------------------------
enum Mode { MODE_ABSENSI, MODE_REGISTRASI };
Mode currentMode = MODE_ABSENSI;

// ---------------------------------------------------------------
// Objek global
// ---------------------------------------------------------------
MFRC522          rfid(RFID_SS_PIN, RFID_RST_PIN);
LiquidCrystal_I2C lcd(LCD_ADDR, LCD_COLS, LCD_ROWS);

// Debounce tombol
unsigned long lastBtnPress  = 0;
const unsigned long DEBOUNCE= 300;

// Timeout mode registrasi (30 detik lalu kembali ke mode absensi)
unsigned long regModeStart  = 0;
const unsigned long REG_TIMEOUT = 30000;
unsigned long lastRegModeCheck = 0;
const unsigned long REG_MODE_CHECK_INTERVAL = 1200;

String buildApiUrl(const char* endpoint);
String getFirstName(const char* fullName);
void showStandbyAbsensi();
void showStandbyRegistrasi();

// ---------------------------------------------------------------
void setup() {
    Serial.begin(115200);
    Serial.println("\n=== RFID Attendance System Booting ===");

    // Inisialisasi pin
    pinMode(BUZZER_PIN,   OUTPUT);
    pinMode(BTN_MODE_PIN, INPUT_PULLUP);
    pinMode(LED_GREEN,    OUTPUT);
    pinMode(LED_RED,      OUTPUT);
    digitalWrite(LED_GREEN, LOW);
    digitalWrite(LED_RED,   LOW);

    // LCD
    Wire.begin();
    lcd.init();
    lcd.backlight();
    lcdPrint("Sistem Absensi", "Booting...");

    // SPI & RFID
    SPI.begin();
    rfid.PCD_Init();
    delay(200);
    Serial.print("RFID firmware: ");
    rfid.PCD_DumpVersionToSerial();

    // Koneksi WiFi
    connectWiFi();

    Serial.println("Server host: " + String(SERVER_HOST));
    Serial.println("Base path  : " + String(SERVER_PATH));
    Serial.println("API absensi: " + buildApiUrl(API_ABSENSI));
    Serial.println("API pending: " + buildApiUrl(API_PENDING));

    // Siap
    showStandbyAbsensi();
    Serial.println("System ready.");
}

// ---------------------------------------------------------------
void loop() {
    // Cek tombol mode
    handleModeButton();

    // Sinkronkan mode registrasi dari dashboard
    syncRegistrationModeFromServer();

    // Timeout mode registrasi
    if (currentMode == MODE_REGISTRASI &&
        millis() - regModeStart > REG_TIMEOUT) {
        setMode(MODE_ABSENSI);
    }

    // Reconnect WiFi jika putus
    if (WiFi.status() != WL_CONNECTED) {
        lcd.setCursor(15, 1);
        lcd.print("!");
        connectWiFi();
    }

    // Scan kartu RFID
    if (!rfid.PICC_IsNewCardPresent()) return;
    if (!rfid.PICC_ReadCardSerial())   return;

    String uid = getUID();
    Serial.println("UID terbaca: " + uid);

    if (currentMode == MODE_ABSENSI) {
        prosesAbsensi(uid);
    } else {
        prosesRegistrasi(uid);
    }

    rfid.PICC_HaltA();
    rfid.PCD_StopCrypto1();

    delay(1500); // Cooldown antar scan
}

// ---------------------------------------------------------------
// Sinkronkan mode registrasi dari dashboard
// ---------------------------------------------------------------
void syncRegistrationModeFromServer() {
    if (WiFi.status() != WL_CONNECTED) return;
    if (millis() - lastRegModeCheck < REG_MODE_CHECK_INTERVAL) return;

    lastRegModeCheck = millis();

    HTTPClient http;
    String url = buildApiUrl(API_REG_MODE);
    http.begin(url);
    http.setTimeout(3000);

    int httpCode = http.GET();
    if (httpCode <= 0) {
        Serial.println("Gagal cek mode registrasi: " + http.errorToString(httpCode));
        http.end();
        return;
    }

    String response = http.getString();
    http.end();

    JsonDocument doc;
    DeserializationError err = deserializeJson(doc, response);
    if (err) {
        Serial.println("Gagal parse mode registrasi: " + String(err.c_str()));
        return;
    }

    bool active = doc["active"] | false;

    if (active && currentMode != MODE_REGISTRASI) {
        Serial.println(">> Mode REGISTRASI dari dashboard");
        setMode(MODE_REGISTRASI);
    } else if (!active && currentMode == MODE_REGISTRASI && millis() - regModeStart > 1500) {
        Serial.println(">> Mode ABSENSI dari dashboard");
        setMode(MODE_ABSENSI);
    }
}

// ---------------------------------------------------------------
// Koneksi WiFi
// ---------------------------------------------------------------
void connectWiFi() {
    lcdPrint("Connecting WiFi", WIFI_SSID);
    Serial.print("Connecting to WiFi: ");
    Serial.println(WIFI_SSID);

    WiFi.mode(WIFI_STA);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

    int attempts = 0;
    while (WiFi.status() != WL_CONNECTED && attempts < 20) {
        delay(500);
        Serial.print(".");
        attempts++;
    }

    if (WiFi.status() == WL_CONNECTED) {
        Serial.println("\nWiFi terhubung! IP: " + WiFi.localIP().toString());
        lcdPrint("WiFi OK", WiFi.localIP().toString());
        beepOK();
        delay(1500);
    } else {
        Serial.println("\nGagal konek WiFi!");
        lcdPrint("WiFi GAGAL!", "Coba lagi...");
        beepError();
        delay(2000);
    }
}

// ---------------------------------------------------------------
// Baca UID dari kartu
// ---------------------------------------------------------------
String getUID() {
    String uid = "";
    for (byte i = 0; i < rfid.uid.size; i++) {
        if (rfid.uid.uidByte[i] < 0x10) uid += "0";
        uid += String(rfid.uid.uidByte[i], HEX);
    }
    uid.toUpperCase();
    return uid;
}

// ---------------------------------------------------------------
// Proses Absensi — kirim UID ke server
// ---------------------------------------------------------------
void prosesAbsensi(String uid) {
    lcdPrint("Memproses...", uid);
    Serial.println("Mode ABSENSI — kirim UID: " + uid);

    String url     = buildApiUrl(API_ABSENSI);
    String payload = "{\"uid\":\"" + uid + "\"}";

    String response = httpPost(url, payload);
    if (response == "") {
        lcdPrint("Server Error!", "Cek koneksi");
        beepError();
        delay(2000);
        showStandbyAbsensi();
        return;
    }

    // Parse JSON
    JsonDocument doc;
    DeserializationError err = deserializeJson(doc, response);
    if (err) {
        lcdPrint("Parse Error!", err.c_str());
        beepError();
        delay(2000);
        showStandbyAbsensi();
        return;
    }

    const char* status = doc["status"] | "error";
    const char* pesan  = doc["pesan"]  | "Error";
    const char* nama   = doc["nama"]   | "";

    Serial.printf("Status: %s | Pesan: %s\n", status, pesan);

    if (strcmp(status, "success") == 0) {
        const char* statusAbsen = doc["status_absen"] | "hadir";
        String namaDepan = getFirstName(nama);
        String baris1 = namaDepan;
        String baris2 = (strcmp(statusAbsen, "hadir") == 0) ? "sudah absen" : "terlambat";

        lcdPrint(baris1.c_str(), baris2.c_str());
        digitalWrite(LED_GREEN, HIGH);
        beepOK();
        delay(2500);
        digitalWrite(LED_GREEN, LOW);

    } else if (strcmp(status, "already") == 0) {
        String namaDepan = getFirstName(nama);
        lcdPrint(namaDepan.c_str(), "sudah absen");
        beepWarning();
        delay(2000);

    } else if (strcmp(status, "pending_registration") == 0) {
        lcdPrint("UID Terkirim!", "Ke registrasi");
        beepOK();
        delay(2000);

    } else if (strcmp(status, "unknown") == 0) {
        lcdPrint("Kartu Asing!", "Hubungi Admin");
        digitalWrite(LED_RED, HIGH);
        beepError();
        delay(2000);
        digitalWrite(LED_RED, LOW);

    } else if (strcmp(status, "inactive") == 0) {
        lcdPrint("Akun Nonaktif!", "Hubungi Admin");
        beepError();
        delay(2000);

    } else {
        lcdPrint("Error!", pesan);
        beepError();
        delay(2000);
    }

    // Kembali ke tampilan standby
    showStandbyAbsensi();
}

// ---------------------------------------------------------------
// Proses Registrasi — kirim UID ke pending endpoint
// ---------------------------------------------------------------
void prosesRegistrasi(String uid) {
    lcdPrint("Registrasi UID:", uid);
    Serial.println("Mode REGISTRASI — kirim UID: " + uid);

    String url     = buildApiUrl(API_PENDING);
    String payload = "{\"uid\":\"" + uid + "\"}";

    String response = httpPost(url, payload);
    if (response != "") {
        JsonDocument doc;
        deserializeJson(doc, response);
        const char* status = doc["status"] | "error";
        if (strcmp(status, "success") == 0) {
            lcdPrint("UID Terkirim!", uid);
            beepOK();
            delay(2000);
            lcdPrint("UID terkirim", "isi data mhs");
            delay(3000);
        } else {
            lcdPrint("Gagal kirim!", "Coba lagi");
            beepError();
            delay(2000);
        }
    } else {
        lcdPrint("Server Error!", "Cek koneksi");
        beepError();
        delay(2000);
    }

    setMode(MODE_ABSENSI);
}

// ---------------------------------------------------------------
// Tombol Mode
// ---------------------------------------------------------------
void handleModeButton() {
    if (digitalRead(BTN_MODE_PIN) == LOW) {
        if (millis() - lastBtnPress > DEBOUNCE) {
            lastBtnPress = millis();
            if (currentMode == MODE_ABSENSI) {
                setMode(MODE_REGISTRASI);
            } else {
                setMode(MODE_ABSENSI);
            }
        }
    }
}

void setMode(Mode mode) {
    currentMode = mode;
    if (mode == MODE_REGISTRASI) {
        regModeStart = millis();
        showStandbyRegistrasi();
        Serial.println(">> Mode REGISTRASI");
        beepMode();
    } else {
        showStandbyAbsensi();
        Serial.println(">> Mode ABSENSI");
    }
}

// ---------------------------------------------------------------
// HTTP POST helper
// ---------------------------------------------------------------
String httpPost(String url, String payload) {
    if (WiFi.status() != WL_CONNECTED) {
        Serial.println("WiFi tidak terhubung saat HTTP POST!");
        return "";
    }

    HTTPClient http;
    http.begin(url);
    http.addHeader("Content-Type", "application/json");
    http.setTimeout(8000);  // 8 detik timeout

    Serial.println("POST ke: " + url);
    Serial.println("Payload: " + payload);

    int httpCode = http.POST(payload);
    String response = "";

    if (httpCode > 0) {
        Serial.println("HTTP Code: " + String(httpCode));
        response = http.getString();
        Serial.println("Response: " + response);
    } else {
        Serial.println("HTTP Error: " + http.errorToString(httpCode));
    }

    http.end();
    return response;
}

String buildApiUrl(const char* endpoint) {
    return "http://" + String(SERVER_HOST) + ":" + String(SERVER_PORT) + String(SERVER_PATH) + String(endpoint);
}

String getFirstName(const char* fullName) {
    String name = String(fullName ? fullName : "");
    name.trim();
    if (name.length() == 0) return "Pengguna";

    int spaceIndex = name.indexOf(' ');
    if (spaceIndex > 0) {
        name = name.substring(0, spaceIndex);
    }

    if (name.length() > 16) {
        name = name.substring(0, 16);
    }

    return name;
}

void showStandbyAbsensi() {
    lcdPrint("Silakan absen", "Tempel kartu");
}

void showStandbyRegistrasi() {
    lcdPrint("Mode registrasi", "Tempel kartu");
}

// ---------------------------------------------------------------
// LCD Helper
// ---------------------------------------------------------------
void lcdPrint(String line1, String line2) {
    lcd.clear();
    lcd.setCursor(0, 0);
    lcd.print(line1);
    lcd.setCursor(0, 1);
    lcd.print(line2);
}

// ---------------------------------------------------------------
// Buzzer Patterns
// ---------------------------------------------------------------
void beepOK() {
    // 2 bip pendek — sukses
    tone(BUZZER_PIN, 1000, 100); delay(150);
    tone(BUZZER_PIN, 1500, 100); delay(150);
    noTone(BUZZER_PIN);
}

void beepWarning() {
    // 3 bip cepat — peringatan
    for (int i = 0; i < 3; i++) {
        tone(BUZZER_PIN, 800, 80); delay(120);
    }
    noTone(BUZZER_PIN);
}

void beepError() {
    // 1 bip panjang — error
    tone(BUZZER_PIN, 400, 600);
    delay(700);
    noTone(BUZZER_PIN);
}

void beepMode() {
    // Bip ganda naik — ganti mode
    tone(BUZZER_PIN, 600, 100); delay(150);
    tone(BUZZER_PIN, 1200, 100); delay(150);
    noTone(BUZZER_PIN);
}
