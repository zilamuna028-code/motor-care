<?php
// absensi.php — Absensi Hari Ini (Live)
require_once __DIR__ . '/config.php';
requireLogin();

$db = getDB();

// Reset absensi hari ini
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'reset_hari_ini') {
  $db->query("DELETE FROM absensi WHERE tanggal = CURDATE()");
  $msg = 'Absensi hari ini telah direset.';
}

$tanggalHariIni = date('Y-m-d');
$stats = [
  'hadir'     => $db->query("SELECT COUNT(*) FROM absensi WHERE tanggal=CURDATE() AND status='hadir'")->fetchColumn(),
  'terlambat' => $db->query("SELECT COUNT(*) FROM absensi WHERE tanggal=CURDATE() AND status='terlambat'")->fetchColumn(),
  'total_mhs' => $db->query("SELECT COUNT(*) FROM mahasiswa WHERE status='aktif'")->fetchColumn(),
];
$stats['belum'] = $stats['total_mhs'] - $stats['hadir'] - $stats['terlambat'];

$absensi = $db->query(
  "SELECT a.*, m.nama, m.nim, m.kelas
   FROM absensi a JOIN mahasiswa m ON a.mahasiswa_id = m.id
   WHERE a.tanggal = CURDATE()
   ORDER BY a.id DESC"
)->fetchAll();

$pageTitle = 'Absensi Hari Ini';
include 'layout/sidebar.php';
?>

<?php if (!empty($msg)): ?>
<script>document.addEventListener('DOMContentLoaded',()=>showToast("<?= addslashes($msg) ?>",'success'));</script>
<?php endif; ?>

<!-- Header Bar -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px">
  <div>
    <h2 style="font-size:22px;font-weight:800">📅 <?= date('l, d F Y') ?></h2>
    <p style="color:var(--muted);font-size:14px;margin-top:4px">Data diperbarui setiap 10 detik</p>
  </div>
  <div style="display:flex;gap:12px;align-items:center">
    <span class="live-badge"><span class="live-dot"></span>LIVE</span>
    <button class="btn btn-danger btn-sm" onclick="confirmReset()">🔄 Reset Hari Ini</button>
  </div>
</div>

<!-- Mini Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px">
  <div class="stat-card" style="padding:16px">
    <div class="stat-icon" style="background:var(--primary-light);width:40px;height:40px;font-size:18px">👥</div>
    <div class="stat-info">
      <div class="stat-label">Total Aktif</div>
      <div class="stat-value" style="font-size:24px"><?= $stats['total_mhs'] ?></div>
    </div>
  </div>
  <div class="stat-card" style="padding:16px">
    <div class="stat-icon" style="background:var(--success-light);width:40px;height:40px;font-size:18px">✅</div>
    <div class="stat-info">
      <div class="stat-label">Hadir</div>
      <div class="stat-value" style="font-size:24px;color:var(--success)"><?= $stats['hadir'] ?></div>
    </div>
  </div>
  <div class="stat-card" style="padding:16px">
    <div class="stat-icon" style="background:var(--warning-light);width:40px;height:40px;font-size:18px">⏰</div>
    <div class="stat-info">
      <div class="stat-label">Terlambat</div>
      <div class="stat-value" style="font-size:24px;color:var(--warning)"><?= $stats['terlambat'] ?></div>
    </div>
  </div>
  <div class="stat-card" style="padding:16px">
    <div class="stat-icon" style="background:var(--danger-light);width:40px;height:40px;font-size:18px">❌</div>
    <div class="stat-info">
      <div class="stat-label">Belum Hadir</div>
      <div class="stat-value" style="font-size:24px;color:var(--danger)"><?= max(0, $stats['belum']) ?></div>
    </div>
  </div>
</div>

<!-- Tabel Absensi -->
<div class="card" id="absensiCard">
  <div class="card-header">
    <span class="card-title">📋 Daftar Hadir (<?= count($absensi) ?>)</span>
    <a href="api/export.php?type=excel&tanggal=<?= $tanggalHariIni ?>" class="btn btn-success btn-sm">📥 Export Excel</a>
  </div>
  <div class="table-wrap">
    <?php if (empty($absensi)): ?>
    <div class="empty-state"><div class="icon">📭</div><p>Belum ada absensi hari ini.</p></div>
    <?php else: ?>
    <table>
      <thead>
        <tr><th>#</th><th>Nama</th><th>NIM</th><th>Kelas</th><th>Jam Masuk</th><th>Status</th></tr>
      </thead>
      <tbody>
        <?php foreach ($absensi as $i => $a): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong><?= htmlspecialchars($a['nama']) ?></strong></td>
          <td><?= htmlspecialchars($a['nim']) ?></td>
          <td><?= htmlspecialchars($a['kelas']) ?></td>
          <td><?= $a['jam_masuk'] ?></td>
          <td>
            <?php
              $map = ['hadir' => 'success', 'terlambat' => 'warning', 'izin' => 'info', 'alpha' => 'danger'];
              $cls = $map[$a['status']] ?? 'muted';
            ?>
            <span class="badge badge-<?= $cls ?>"><?= ucfirst($a['status']) ?></span>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<!-- Form Reset -->
<form method="POST" id="resetForm" style="display:none">
  <input type="hidden" name="aksi" value="reset_hari_ini">
</form>

<script>
function confirmReset() {
  showConfirm(
    'Reset Absensi Hari Ini',
    'Semua data absensi hari ini akan dihapus. Tindakan ini tidak bisa dibatalkan.',
    () => document.getElementById('resetForm').submit(),
    '⚠️'
  );
}

// Auto-refresh tabel setiap 10 detik
setInterval(async () => {
  try {
    const res = await fetch('api/absensi_hari_ini.php').then(r => r.json());
    if (res.html) document.getElementById('absensiCard').querySelector('.table-wrap').innerHTML = res.html;
  } catch {}
}, 10000);
</script>

<?php include 'layout/footer.php'; ?>
