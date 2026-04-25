<?php
// api/absensi_hari_ini.php — Mengembalikan HTML tabel absensi hari ini (untuk auto-refresh)
require_once __DIR__ . '/../config.php';
requireLogin();

$db = getDB();
$rows = $db->query(
    "SELECT a.jam_masuk, a.status, m.nama, m.nim, m.kelas
     FROM absensi a JOIN mahasiswa m ON a.mahasiswa_id = m.id
     WHERE a.tanggal = CURDATE() ORDER BY a.id DESC"
)->fetchAll();

ob_start();
if (empty($rows)) {
    echo '<div class="empty-state"><div class="icon">📭</div><p>Belum ada absensi hari ini.</p></div>';
} else {
    echo '<table><thead><tr><th>#</th><th>Nama</th><th>NIM</th><th>Kelas</th><th>Jam Masuk</th><th>Status</th></tr></thead><tbody>';
    foreach ($rows as $i => $a) {
        $map = ['hadir'=>'success','terlambat'=>'warning','izin'=>'info','alpha'=>'danger'];
        $cls = $map[$a['status']] ?? 'muted';
        echo "<tr>
          <td>".($i+1)."</td>
          <td><strong>".htmlspecialchars($a['nama'])."</strong></td>
          <td>".htmlspecialchars($a['nim'])."</td>
          <td>".htmlspecialchars($a['kelas'])."</td>
          <td>".$a['jam_masuk']."</td>
          <td><span class='badge badge-$cls'>".ucfirst($a['status'])."</span></td>
        </tr>";
    }
    echo '</tbody></table>';
}
$html = ob_get_clean();

jsonResponse(['html' => $html, 'count' => count($rows)]);
