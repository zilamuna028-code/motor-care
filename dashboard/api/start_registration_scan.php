<?php
require_once __DIR__ . '/../config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['status' => 'error', 'pesan' => 'POST only'], 405);
}

getDB()->query("DELETE FROM pending_uid");
$db = getDB();
$db->prepare("DELETE FROM scan_log WHERE status = 'unknown'")->execute();
$expiresAt = armRegistrationScan(90);

jsonResponse([
    'status' => 'success',
    'pesan' => 'Mode scan registrasi aktif.',
    'expires_at' => $expiresAt,
    'ttl' => max(0, $expiresAt - time()),
]);
