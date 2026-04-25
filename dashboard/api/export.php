<?php
require_once __DIR__ . '/../config.php';
requireLogin();

$type = $_GET['type'] ?? 'excel';
$mode = $_GET['mode'] ?? 'list';
$bulan = $_GET['bulan'] ?? date('Y-m');

$db = getDB();

if ($mode === 'list') {
    $dari = $_GET['dari'] ?? date('Y-m-01');
    $sampai = $_GET['sampai'] ?? date('Y-m-d');
    $fNama = $_GET['nama'] ?? '';
    $fNim = $_GET['nim'] ?? '';
    $fKelas = $_GET['kelas'] ?? '';
    $fStatus = $_GET['status'] ?? '';

    $where = "WHERE a.tanggal BETWEEN ? AND ?";
    $params = [$dari, $sampai];
    if ($fNama) { $where .= " AND m.nama LIKE ?"; $params[] = "%$fNama%"; }
    if ($fNim) { $where .= " AND m.nim LIKE ?"; $params[] = "%$fNim%"; }
    if ($fKelas) { $where .= " AND m.kelas = ?"; $params[] = $fKelas; }
    if ($fStatus) { $where .= " AND a.status = ?"; $params[] = $fStatus; }

    $stmt = $db->prepare(
        "SELECT a.tanggal, a.jam_masuk, a.status, m.nama, m.nim, m.kelas
         FROM absensi a JOIN mahasiswa m ON a.mahasiswa_id = m.id
         $where ORDER BY a.tanggal DESC, a.jam_masuk DESC"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $headers = ['Tanggal', 'Nama', 'NIM', 'Kelas', 'Jam Masuk', 'Status'];
    $dataRows = array_map(fn($r) => [
        date('d/m/Y', strtotime($r['tanggal'])),
        $r['nama'],
        $r['nim'],
        $r['kelas'],
        $r['jam_masuk'],
        ucfirst($r['status']),
    ], $rows);

    $title = "Absensi {$dari} sd {$sampai}";
    $filename = "absensi_{$dari}_{$sampai}";
} else {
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

    $headers = ['Nama', 'NIM', 'Kelas', 'Hadir', 'Terlambat', 'Izin', 'Alpha', 'Total Masuk'];
    $dataRows = array_map(fn($r) => [
        $r['nama'],
        $r['nim'],
        $r['kelas'],
        $r['hadir'],
        $r['terlambat'],
        $r['izin'],
        $r['alpha'],
        $r['total'],
    ], $rows);

    $title = 'Rekap Absensi ' . date('F Y', strtotime($bulan . '-01'));
    $filename = "rekap_absensi_{$bulan}";
}

if ($type === 'excel') {
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename={$filename}.csv");
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, [$title]);
    fputcsv($out, ['Diekspor pada: ' . date('d/m/Y H:i:s')]);
    fputcsv($out, []);
    fputcsv($out, $headers);
    foreach ($dataRows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

$namaInstitusi = institutionName('Institusi');
$namaSistem = systemName('RFID Attendance System');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($title) ?></title>
<style>
  body { font-family: Arial, sans-serif; font-size: 12px; color: #1e293b; margin: 20px; }
  h2 { font-size: 16px; margin-bottom: 4px; }
  p { color: #64748b; margin-bottom: 16px; font-size: 11px; }
  table { width: 100%; border-collapse: collapse; }
  th { background: #0ea5e9; color: #fff; padding: 8px; text-align: left; font-size: 11px; }
  td { padding: 7px 8px; border-bottom: 1px solid #e2e8f0; font-size: 11px; }
  tr:nth-child(even) td { background: #f8fafc; }
  @media print { button { display: none; } }
</style>
</head>
<body>
<h2><?= htmlspecialchars($namaInstitusi) ?> - <?= htmlspecialchars($namaSistem) ?></h2>
<h2><?= htmlspecialchars($title) ?></h2>
<p>Diekspor pada: <?= date('d/m/Y H:i:s') ?> | Total: <?= count($dataRows) ?> record</p>
<button onclick="window.print()" style="margin-bottom:16px;padding:8px 16px;background:#0ea5e9;color:#fff;border:none;border-radius:6px;cursor:pointer">Cetak / Simpan PDF</button>
<table>
  <thead><tr><?php foreach ($headers as $h) echo '<th>' . htmlspecialchars($h) . '</th>'; ?></tr></thead>
  <tbody>
  <?php foreach ($dataRows as $row): ?>
  <tr><?php foreach ($row as $cell) echo '<td>' . htmlspecialchars((string)$cell) . '</td>'; ?></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<script>window.onload = () => window.print();</script>
</body>
</html>
