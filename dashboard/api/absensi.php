<?php
// api/absensi.php — Endpoint menerima scan dari ESP32
// Method: POST
// Body JSON: { "uid": "A1B2C3D4" }
// Response JSON: { "status": "success|already|unknown|inactive", "pesan": "..." }

require_once __DIR__ . '/../config.php';

// Handle CORS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    jsonResponse(['ok' => true]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['status' => 'error', 'pesan' => 'Hanya menerima POST'], 405);
}

// Ambil UID dari body JSON atau POST form-data
$body = json_decode(file_get_contents('php://input'), true);
$uid  = strtoupper(trim($body['uid'] ?? $_POST['uid'] ?? ''));

if (!$uid) {
    jsonResponse(['status' => 'error', 'pesan' => 'UID tidak boleh kosong'], 400);
}

$db = getDB();

if (isRegistrationScanActive()) {
    queuePendingUid($uid);
    clearRegistrationScan();

    jsonResponse([
        'status' => 'pending_registration',
        'pesan'  => 'UID dialihkan ke form registrasi.',
        'uid'    => $uid,
    ]);
}

// --- 1. Cek mahasiswa berdasarkan UID ---
$mhs = $db->prepare("SELECT * FROM mahasiswa WHERE uid = ?");
$mhs->execute([$uid]);
$mahasiswa = $mhs->fetch();

if (!$mahasiswa) {
    // UID tidak dikenal, catat di scan_log
    $db->prepare("INSERT INTO scan_log (uid, mahasiswa_id, status, pesan) VALUES (?,NULL,'unknown','UID tidak terdaftar')")
       ->execute([$uid]);

    jsonResponse([
        'status' => 'unknown',
        'pesan'  => 'Kartu tidak terdaftar. Hubungi admin.',
    ]);
}

if ($mahasiswa['status'] !== 'aktif') {
    $db->prepare("INSERT INTO scan_log (uid, mahasiswa_id, status, pesan) VALUES (?,?,'inactive','Akun nonaktif')")
       ->execute([$uid, $mahasiswa['id']]);

    jsonResponse([
        'status' => 'inactive',
        'pesan'  => 'Akun mahasiswa tidak aktif.',
        'nama'   => $mahasiswa['nama'],
    ]);
}

// --- 2. Cek apakah sudah absen hari ini ---
$cekAbsen = $db->prepare("SELECT * FROM absensi WHERE mahasiswa_id = ? AND tanggal = CURDATE()");
$cekAbsen->execute([$mahasiswa['id']]);
$sudahAbsen = $cekAbsen->fetch();

if ($sudahAbsen) {
    $db->prepare("INSERT INTO scan_log (uid, mahasiswa_id, status, pesan) VALUES (?,?,'already','Sudah absen')")
       ->execute([$uid, $mahasiswa['id']]);

    jsonResponse([
        'status'     => 'already',
        'pesan'      => 'Sudah absen hari ini.',
        'nama'       => $mahasiswa['nama'],
        'nim'        => $mahasiswa['nim'],
        'kelas'      => $mahasiswa['kelas'],
        'jam_masuk'  => $sudahAbsen['jam_masuk'],
    ]);
}

// --- 3. Catat absensi baru ---
$jamMasuk    = date('H:i:s');
$jamTerlambat= normalizeTimeSetting(getSetting('jam_terlambat', '08:00:00'), '08:00:00');
$statusAbsen = (strtotime($jamMasuk) <= strtotime($jamTerlambat)) ? 'hadir' : 'terlambat';

try {
    $db->prepare("INSERT INTO absensi (mahasiswa_id, tanggal, jam_masuk, status) VALUES (?,CURDATE(),?,?)")
       ->execute([$mahasiswa['id'], $jamMasuk, $statusAbsen]);

    $db->prepare("INSERT INTO scan_log (uid, mahasiswa_id, status, pesan) VALUES (?,?,'success','Absensi berhasil')")
       ->execute([$uid, $mahasiswa['id']]);

    jsonResponse([
        'status'      => 'success',
        'pesan'       => $statusAbsen === 'hadir' ? 'Hadir! Selamat datang.' : 'Terlambat. Tercatat.',
        'nama'        => $mahasiswa['nama'],
        'nim'         => $mahasiswa['nim'],
        'kelas'       => $mahasiswa['kelas'],
        'jam_masuk'   => $jamMasuk,
        'status_absen'=> $statusAbsen,
    ]);

} catch (PDOException $e) {
    jsonResponse(['status' => 'error', 'pesan' => 'Gagal menyimpan absensi.'], 500);
}
