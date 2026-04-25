<?php
// ============================================================
// config.php — Konfigurasi Database & Sistem
// ============================================================

// --- Database ---
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Ganti dengan user MySQL Anda
define('DB_PASS', '');            // Ganti dengan password MySQL Anda
define('DB_NAME', 'absensi_rfid');
define('DB_CHARSET', 'utf8mb4');
define('DEFAULT_ADMIN_USERNAME', 'admin');
define('DEFAULT_ADMIN_PASSWORD', 'admin123');
define('LEGACY_ADMIN_SEED_HASH', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

// --- Koneksi PDO ---
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            migrateLegacyAdminPassword($pdo);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['status' => 'error', 'pesan' => 'Koneksi database gagal: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// --- Timezone ---
date_default_timezone_set('Asia/Jakarta');

// --- Session ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function dashboardUrl(string $path = ''): string {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dashboardPath = '/dashboard';
    $marker = $dashboardPath . '/';
    $base = $dashboardPath;

    if ($scriptName !== '') {
        $pos = strpos($scriptName, $marker);
        if ($pos !== false) {
            $base = substr($scriptName, 0, $pos + strlen($dashboardPath));
        }
    }

    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

function migrateLegacyAdminPassword(PDO $pdo): void {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    try {
        $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE username = ? AND password = ?");
        $stmt->execute([
            password_hash(DEFAULT_ADMIN_PASSWORD, PASSWORD_DEFAULT),
            DEFAULT_ADMIN_USERNAME,
            LEGACY_ADMIN_SEED_HASH,
        ]);
    } catch (PDOException $e) {
        // Abaikan jika tabel admin belum tersedia saat proses setup awal.
    }
}

// --- Helper: Cek login admin ---
function requireLogin(): void {
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . dashboardUrl('login.php'));
        exit;
    }
}

// --- Helper: Ambil pengaturan dari DB ---
function getSetting(string $kunci, string $default = ''): string {
    $db = getDB();
    $stmt = $db->prepare("SELECT nilai FROM pengaturan WHERE kunci = ?");
    $stmt->execute([$kunci]);
    $row = $stmt->fetch();
    return $row ? $row['nilai'] : $default;
}

function normalizeTimeSetting(string $value, string $default = '08:00:00'): string {
    $value = trim($value);
    if ($value === '') {
        return $default;
    }

    if (preg_match('/^\d{2}:\d{2}$/', $value)) {
        return $value . ':00';
    }

    if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $value)) {
        return $value;
    }

    $timestamp = strtotime($value);
    return $timestamp !== false ? date('H:i:s', $timestamp) : $default;
}

function systemName(string $default = 'RFID Attendance System'): string {
    return getSetting('nama_sistem', $default);
}

function institutionName(string $default = 'Institusi'): string {
    return getSetting('nama_institusi', $default);
}

function setSetting(string $kunci, string $nilai, string $keterangan = ''): void {
    $db = getDB();
    $stmt = $db->prepare(
        "INSERT INTO pengaturan (kunci, nilai, keterangan)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE nilai = VALUES(nilai), keterangan = VALUES(keterangan)"
    );
    $stmt->execute([$kunci, $nilai, $keterangan]);
}

function armRegistrationScan(int $ttlSeconds = 20): int {
    $expiresAt = time() + max(5, $ttlSeconds);
    setSetting('registration_scan_started_at', (string)time(), 'Waktu mulai mode scan registrasi dari dashboard');
    setSetting('registration_scan_expires_at', (string)$expiresAt, 'Batas waktu mode scan registrasi dari dashboard');
    return $expiresAt;
}

function clearRegistrationScan(): void {
    setSetting('registration_scan_started_at', '0', 'Waktu mulai mode scan registrasi dari dashboard');
    setSetting('registration_scan_expires_at', '0', 'Batas waktu mode scan registrasi dari dashboard');
}

function isRegistrationScanActive(): bool {
    $expiresAt = (int)getSetting('registration_scan_expires_at', '0');
    return $expiresAt > time();
}

function getRegistrationScanStartedAt(): int {
    return (int)getSetting('registration_scan_started_at', '0');
}

function queuePendingUid(string $uid): void {
    $db = getDB();
    $db->query("DELETE FROM pending_uid");
    $stmt = $db->prepare("INSERT INTO pending_uid (uid, diambil) VALUES (?, 0)");
    $stmt->execute([strtoupper(trim($uid))]);
}

// --- Helper: Response JSON ---
function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-API-Key');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
