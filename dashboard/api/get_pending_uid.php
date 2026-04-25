<?php
// api/get_pending_uid.php — Dashboard polling untuk mendapatkan UID yang belum diambil
require_once __DIR__ . '/../config.php';
requireLogin();

$db  = getDB();
$row = $db->query("SELECT * FROM pending_uid WHERE diambil=0 ORDER BY id DESC LIMIT 1")->fetch();

if ($row) {
    // Tandai sudah diambil
    $db->prepare("UPDATE pending_uid SET diambil=1 WHERE id=?")->execute([$row['id']]);
    jsonResponse(['uid' => $row['uid'], 'waktu' => $row['waktu']]);
} else {
    jsonResponse(['uid' => null]);
}
