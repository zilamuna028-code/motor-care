<?php
require_once __DIR__ . '/../config.php';
requireLogin();

$db = getDB();
$row = $db->query("SELECT * FROM pending_uid WHERE diambil = 0 ORDER BY id DESC LIMIT 1")->fetch();

if ($row) {
    $db->prepare("UPDATE pending_uid SET diambil = 1 WHERE id = ?")->execute([$row['id']]);
    clearRegistrationScan();
    jsonResponse([
        'uid' => $row['uid'],
        'waktu' => $row['waktu'],
        'source' => 'pending',
    ]);
}

$startedAt = getRegistrationScanStartedAt();
if ($startedAt > 0) {
    $stmt = $db->prepare(
        "SELECT id, uid, waktu
         FROM scan_log
         WHERE status = 'unknown' AND waktu >= FROM_UNIXTIME(?)
         ORDER BY id DESC
         LIMIT 1"
    );
    $stmt->execute([$startedAt]);
    $unknown = $stmt->fetch();

    if ($unknown) {
        $db->prepare("DELETE FROM scan_log WHERE id = ?")->execute([$unknown['id']]);
        queuePendingUid($unknown['uid']);
        $db->prepare("UPDATE pending_uid SET diambil = 1 WHERE uid = ? ORDER BY id DESC LIMIT 1")->execute([$unknown['uid']]);
        clearRegistrationScan();

        jsonResponse([
            'uid' => $unknown['uid'],
            'waktu' => $unknown['waktu'],
            'source' => 'unknown_fallback',
        ]);
    }
}

jsonResponse(['uid' => null]);
