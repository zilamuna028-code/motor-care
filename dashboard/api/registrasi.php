<?php
// api/registrasi.php — Simpan mahasiswa baru dari halaman registrasi kartu
// Method: POST JSON { uid, nama, nim, kelas }
require_once __DIR__ . '/../config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['status' => 'error', 'pesan' => 'POST only'], 405);

$body  = json_decode(file_get_contents('php://input'), true);
$uid   = strtoupper(trim($body['uid']   ?? ''));
$nama  = trim($body['nama']  ?? '');
$nim   = trim($body['nim']   ?? '');
$kelas = trim($body['kelas'] ?? '');

if (!$uid || !$nama || !$nim || !$kelas) {
    jsonResponse(['status' => 'error', 'pesan' => 'Semua field wajib diisi'], 400);
}

if (!preg_match('/^[0-9A-F]{14}$/', $uid)) {
    jsonResponse(['status' => 'error', 'pesan' => 'UID tidak valid untuk registrasi'], 422);
}

$db = getDB();
try {
    $db->prepare("INSERT INTO mahasiswa (uid, nama, nim, kelas, status) VALUES (?,?,?,?,'aktif')")
       ->execute([$uid, $nama, $nim, $kelas]);
    jsonResponse(['status' => 'success', 'pesan' => 'Mahasiswa berhasil didaftarkan', 'uid' => $uid]);
} catch (PDOException $e) {
    jsonResponse(['status' => 'error', 'pesan' => 'UID atau NIM sudah terdaftar'], 409);
}
