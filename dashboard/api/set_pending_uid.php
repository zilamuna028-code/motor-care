<?php
// api/set_pending_uid.php
// ESP32 mengirim UID saat dalam mode registrasi (tombol di ESP32 ditekan atau mode khusus)
// Method: POST — Body: { "uid": "A1B2C3D4" }

require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') jsonResponse(['ok' => true]);

$body = json_decode(file_get_contents('php://input'), true);
$uid  = strtoupper(trim($body['uid'] ?? $_POST['uid'] ?? ''));

if (!$uid) {
    jsonResponse(['status' => 'error', 'pesan' => 'UID kosong'], 400);
}

$db = getDB();

queuePendingUid($uid);
clearRegistrationScan();

jsonResponse(['status' => 'success', 'pesan' => 'Pending UID disimpan', 'uid' => $uid]);
