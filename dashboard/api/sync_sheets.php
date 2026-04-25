<?php
require_once __DIR__ . '/../config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['status' => 'error', 'pesan' => 'POST only'], 405);
}

$body = json_decode(file_get_contents('php://input'), true);
$bulan = $body['bulan'] ?? date('Y-m');

$sheetId = getSetting('google_sheet_id');
$sheetTab = getSetting('google_sheet_tab', 'Absensi');

if (!$sheetId) {
    jsonResponse(['status' => 'error', 'pesan' => 'Google Sheet ID belum dikonfigurasi di Pengaturan.']);
}

$credFile = __DIR__ . '/google_credentials.json';
if (!file_exists($credFile)) {
    jsonResponse(['status' => 'error', 'pesan' => 'File google_credentials.json tidak ditemukan. Letakkan di folder api/.']);
}

$db = getDB();
[$tahun, $bln] = explode('-', $bulan);
$stmt = $db->prepare(
    "SELECT m.nama, m.nim, m.kelas,
       SUM(CASE WHEN a.status='hadir' THEN 1 ELSE 0 END) AS hadir,
       SUM(CASE WHEN a.status='terlambat' THEN 1 ELSE 0 END) AS terlambat,
       SUM(CASE WHEN a.status='izin' THEN 1 ELSE 0 END) AS izin,
       SUM(CASE WHEN a.status='alpha' THEN 1 ELSE 0 END) AS alpha,
       COUNT(a.id) AS total
     FROM mahasiswa m LEFT JOIN absensi a ON m.id=a.mahasiswa_id
       AND YEAR(a.tanggal)=? AND MONTH(a.tanggal)=?
     WHERE m.status='aktif'
     GROUP BY m.id ORDER BY m.kelas, m.nama"
);
$stmt->execute([$tahun, $bln]);
$rows = $stmt->fetchAll();

$values = [
    [institutionName('Institusi') . ' - Rekap Absensi ' . date('F Y', strtotime($bulan . '-01'))],
    ['Diekspor: ' . date('d/m/Y H:i:s'), '', '', '', '', '', '', ''],
    [],
    ['No', 'Nama', 'NIM', 'Kelas', 'Hadir', 'Terlambat', 'Izin', 'Alpha', 'Total Masuk'],
];

foreach ($rows as $i => $r) {
    $values[] = [
        $i + 1,
        $r['nama'],
        $r['nim'],
        $r['kelas'],
        (int)$r['hadir'],
        (int)$r['terlambat'],
        (int)$r['izin'],
        (int)$r['alpha'],
        (int)$r['total'],
    ];
}

try {
    $creds = json_decode(file_get_contents($credFile), true);
    $now = time();
    $header = base64url_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $claim = base64url_encode(json_encode([
        'iss' => $creds['client_email'],
        'scope' => 'https://www.googleapis.com/auth/spreadsheets',
        'aud' => 'https://oauth2.googleapis.com/token',
        'exp' => $now + 3600,
        'iat' => $now,
    ]));

    $sigInput = "$header.$claim";
    openssl_sign($sigInput, $sig, $creds['private_key'], 'SHA256');
    $jwt = "$sigInput." . base64url_encode($sig);

    $tokenResp = httpPost('https://oauth2.googleapis.com/token', http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt,
    ]), ['Content-Type: application/x-www-form-urlencoded']);

    $tokenData = json_decode($tokenResp, true);
    $accessToken = $tokenData['access_token'] ?? null;

    if (!$accessToken) {
        jsonResponse(['status' => 'error', 'pesan' => 'Gagal mendapatkan access token Google.']);
    }
} catch (Exception $e) {
    jsonResponse(['status' => 'error', 'pesan' => 'Error JWT: ' . $e->getMessage()]);
}

$range = urlencode("{$sheetTab}!A1");
$apiUrl = "https://sheets.googleapis.com/v4/spreadsheets/{$sheetId}/values/{$range}?valueInputOption=USER_ENTERED";

httpRequest("https://sheets.googleapis.com/v4/spreadsheets/{$sheetId}/values/{$range}:clear", 'POST', '', [
    "Authorization: Bearer $accessToken",
    'Content-Type: application/json',
]);

$payload = json_encode(['values' => $values]);
$result = httpRequest($apiUrl, 'PUT', $payload, [
    "Authorization: Bearer $accessToken",
    'Content-Type: application/json',
]);
$resultData = json_decode($result, true);

if (isset($resultData['updatedCells'])) {
    jsonResponse([
        'status' => 'success',
        'pesan' => 'Berhasil menulis ' . count($rows) . ' baris ke Google Sheets.',
        'url' => "https://docs.google.com/spreadsheets/d/{$sheetId}",
        'updated' => $resultData['updatedCells'],
    ]);
}

jsonResponse(['status' => 'error', 'pesan' => 'Gagal menulis ke Sheets: ' . ($result ?? 'no response')]);

function base64url_encode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function httpPost(string $url, string $body, array $headers = []): string {
    return httpRequest($url, 'POST', $body, $headers);
}

function httpRequest(string $url, string $method, string $body, array $headers): string {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 15,
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);
    return $resp ?: '';
}
