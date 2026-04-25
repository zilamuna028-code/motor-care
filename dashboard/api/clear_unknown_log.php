<?php
require_once __DIR__ . '/../config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['status' => 'error', 'pesan' => 'POST only'], 405);
}

$db = getDB();
$deleted = $db->exec("DELETE FROM scan_log WHERE status = 'unknown'");

jsonResponse([
    'status' => 'success',
    'deleted' => (int)$deleted,
]);
