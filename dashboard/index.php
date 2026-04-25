<?php
// index.php — Halaman Dashboard Utama
require_once __DIR__ . '/config.php';
requireLogin();

$db = getDB();

// --- Statistik ---
$totalMahasiswa = $db->query("SELECT COUNT(*) FROM mahasiswa WHERE status='aktif'")->fetchColumn();
$hadirHariIni   = $db->query("SELECT COUNT(*) FROM absensi WHERE tanggal = CURDATE()")->fetchColumn();
$belumHadir     = $totalMahasiswa - $hadirHariIni;
$jumlahScan     = $db->query("SELECT COUNT(*) FROM scan_log WHERE DATE(waktu) = CURDATE()")->fetchColumn();

// --- Absensi terbaru ---
$absensiTerbaru = $db->query(
  "SELECT a.jam_masuk, a.status, m.nama, m.nim, m.kelas
   FROM absensi a JOIN mahasiswa m ON a.mahasiswa_id = m.id
   WHERE a.tanggal = CURDATE()
   ORDER BY a.id DESC LIMIT 8"
)->fetchAll();

// --- Data grafik 7 hari terakhir ---
$grafik = $db->query(
  "SELECT tanggal, COUNT(*) AS jumlah
   FROM absensi
   WHERE tanggal >= CURDATE() - INTERVAL 6 DAY
   GROUP BY tanggal ORDER BY tanggal"
)->fetchAll();
$grafikLabel = [];
$grafikData  = [];
for ($i = 6; $i >= 0; $i--) {
  $tgl = date('Y-m-d', strtotime("-{$i} days"));
  $grafikLabel[] = date('d M', strtotime($tgl));
  $found = array_filter($grafik, fn($g) => $g['tanggal'] === $tgl);
  $grafikData[]  = $found ? array_values($found)[0]['jumlah'] : 0;
}

// --- Distribusi kelas ---
$kelasDist = $db->query(
  "SELECT m.kelas, COUNT(*) AS jumlah
   FROM absensi a JOIN mahasiswa m ON a.mahasiswa_id = m.id
   WHERE a.tanggal = CURDATE()
   GROUP BY m.kelas ORDER BY jumlah DESC"
)->fetchAll();

$pageTitle = 'Dashboard';
include 'layout/sidebar.php';
?>

<!-- Stats Cards -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon" style="background:var(--primary-light)">👥</div>
    <div class="stat-info">
      <div class="stat-label">Total Mahasiswa</div>
      <div class="stat-value"><?= $totalMahasiswa ?></div>
      <div class="stat-sub">Mahasiswa aktif</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:var(--success-light)">✅</div>
    <div class="stat-info">
      <div class="stat-label">Hadir Hari Ini</div>
      <div class="stat-value" style="color:var(--success)"><?= $hadirHariIni ?></div>
      <div class="stat-sub"><?= $totalMahasiswa > 0 ? round($hadirHariIni/$totalMahasiswa*100) : 0 ?>% dari total</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:var(--warning-light)">⏳</div>
    <div class="stat-info">
      <div class="stat-label">Belum Hadir</div>
      <div class="stat-value" style="color:var(--warning)"><?= max(0, $belumHadir) ?></div>
      <div class="stat-sub">Mahasiswa</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:var(--purple-light)">📡</div>
    <div class="stat-info">
      <div class="stat-label">Jumlah Scan</div>
      <div class="stat-value" style="color:var(--purple)"><?= $jumlahScan ?></div>
      <div class="stat-sub">Scan hari ini</div>
    </div>
  </div>
</div>

<!-- Charts Row -->
<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:24px">
  <!-- Grafik 7 Hari -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">📊 Kehadiran 7 Hari Terakhir</span>
    </div>
    <div class="chart-container">
      <canvas id="chartKehadiran"></canvas>
    </div>
  </div>
  <!-- Distribusi Kelas -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">🏫 Per Kelas Hari Ini</span>
    </div>
    <div class="chart-container">
      <canvas id="chartKelas"></canvas>
    </div>
  </div>
</div>

<!-- Absensi Terbaru -->
<div class="card">
  <div class="card-header">
    <span class="card-title">
      🕐 Absensi Terbaru
      <span class="live-badge" style="margin-left:12px">
        <span class="live-dot"></span>LIVE
      </span>
    </span>
    <a href="absensi.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
  </div>
  <div class="table-wrap">
    <?php if (empty($absensiTerbaru)): ?>
    <div class="empty-state"><div class="icon">📭</div><p>Belum ada absensi hari ini.</p></div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Nama</th>
          <th>NIM</th>
          <th>Kelas</th>
          <th>Jam Masuk</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($absensiTerbaru as $row): ?>
        <tr>
          <td><strong><?= htmlspecialchars($row['nama']) ?></strong></td>
          <td><?= htmlspecialchars($row['nim']) ?></td>
          <td><?= htmlspecialchars($row['kelas']) ?></td>
          <td><?= $row['jam_masuk'] ?></td>
          <td>
            <?php
              $map = ['hadir' => 'success', 'terlambat' => 'warning', 'izin' => 'info', 'alpha' => 'danger'];
              $cls = $map[$row['status']] ?? 'muted';
            ?>
            <span class="badge badge-<?= $cls ?>"><?= ucfirst($row['status']) ?></span>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<script>
// Chart kehadiran
const ctx1 = document.getElementById('chartKehadiran').getContext('2d');
new Chart(ctx1, {
  type: 'bar',
  data: {
    labels: <?= json_encode($grafikLabel) ?>,
    datasets: [{
      label: 'Hadir',
      data: <?= json_encode($grafikData) ?>,
      backgroundColor: 'rgba(14,165,233,.5)',
      borderColor: '#0ea5e9',
      borderWidth: 2,
      borderRadius: 6,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      x: { grid: { color: 'rgba(255,255,255,.05)' }, ticks: { color: '#64748b' } },
      y: { grid: { color: 'rgba(255,255,255,.05)' }, ticks: { color: '#64748b', stepSize: 1 }, beginAtZero: true }
    }
  }
});

// Chart kelas
<?php
$kelasLabels = array_column($kelasDist, 'kelas');
$kelasData   = array_column($kelasDist, 'jumlah');
?>
const ctx2 = document.getElementById('chartKelas').getContext('2d');
new Chart(ctx2, {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($kelasLabels ?: ['Tidak ada data']) ?>,
    datasets: [{
      data: <?= json_encode($kelasData ?: [1]) ?>,
      backgroundColor: ['#0ea5e9','#8b5cf6','#22c55e','#f59e0b','#ef4444'],
      borderWidth: 0,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: {
      legend: { position: 'bottom', labels: { color: '#94a3b8', padding: 12, font: { size: 12 } } }
    }
  }
});

// Auto-refresh absensi terbaru
setInterval(() => location.reload(), 30000);
</script>

<?php include 'layout/footer.php'; ?>
