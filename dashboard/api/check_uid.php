<?php
// api/check_uid.php — Cek apakah UID sudah terdaftar
require_once __DIR__ . '/../config.php';
requireLogin();

$uid = strtoupper(trim($_GET['uid'] ?? ''));
if (!$uid) jsonResponse(['exists' => false]);

$db  = getDB();
$mhs = $db->prepare("SELECT nama, nim FROM mahasiswa WHERE uid = ?");
$mhs->execute([$uid]);
$row = $mhs->fetch();

if ($row) {
    jsonResponse(['exists' => true, 'nama' => $row['nama'], 'nim' => $row['nim']]);
} else {
    jsonResponse(['exists' => false]);
}
