<?php
// api/scan_log.php — Ambil log scan
require_once __DIR__ . '/../config.php';
requireLogin();

$status = $_GET['status'] ?? '';
$limit  = (int)($_GET['limit'] ?? 20);

$db    = getDB();
$where = $status ? "WHERE sl.status = ?" : "";
$params= $status ? [$status] : [];

$stmt = $db->prepare(
    "SELECT sl.uid, sl.status, sl.pesan, DATE_FORMAT(sl.waktu,'%d/%m/%Y %H:%i:%s') AS waktu, m.nama
     FROM scan_log sl LEFT JOIN mahasiswa m ON sl.mahasiswa_id = m.id
     $where ORDER BY sl.id DESC LIMIT $limit"
);
$stmt->execute($params);
jsonResponse($stmt->fetchAll());
