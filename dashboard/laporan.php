<?php
// laporan.php — Laporan & Sinkronisasi Google Sheets
require_once __DIR__ . '/config.php';
requireLogin();

$db = getDB();

// Rekap per mahasiswa bulan ini
$bulan = $_GET['bulan'] ?? date('Y-m');
[$tahun, $bln] = explode('-', $bulan);

$rekap = $db->prepare(
  "SELECT m.nama, m.nim, m.kelas,
     SUM(CASE WHEN a.status='hadir' THEN 1 ELSE 0 END) AS hadir,
     SUM(CASE WHEN a.status='terlambat' THEN 1 ELSE 0 END) AS terlambat,
     SUM(CASE WHEN a.status='izin' THEN 1 ELSE 0 END) AS izin,
     SUM(CASE WHEN a.status='alpha' THEN 1 ELSE 0 END) AS alpha,
     COUNT(a.id) AS total_hadir
   FROM mahasiswa m
   LEFT JOIN absensi a ON m.id = a.mahasiswa_id
     AND YEAR(a.tanggal)=? AND MONTH(a.tanggal)=?
   WHERE m.status='aktif'
   GROUP BY m.id, m.nama, m.nim, m.kelas
   ORDER BY m.kelas, m.nama"
);
$rekap->execute([$tahun, $bln]);
$rows = $rekap->fetchAll();

$sheetId  = getSetting('google_sheet_id');
$sheetTab = getSetting('google_sheet_tab', 'Absensi');

$pageTitle = 'Laporan';
include 'layout/sidebar.php';
?>

<!-- Filters -->
<div class="card" style="margin-bottom:20px">
  <div class="card-body" style="padding:16px">
    <form method="GET" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
      <div class="form-group" style="flex:0">
        <label>Bulan</label>
        <input type="month" name="bulan" class="form-control" value="<?= $bulan ?>">
      </div>
      <div style="display:flex;gap:8px;align-self:flex-end">
        <button type="submit" class="btn btn-primary">📊 Tampilkan</button>
        <a href="api/export.php?type=excel&mode=rekap&bulan=<?= $bulan ?>"
           class="btn btn-success">📥 Export Excel</a>
        <a href="api/export.php?type=pdf&mode=rekap&bulan=<?= $bulan ?>"
           class="btn btn-danger">📄 Export PDF</a>
      </div>
    </form>
  </div>
</div>

<!-- Google Sheets Card -->
<div class="card" style="margin-bottom:20px">
  <div class="card-header">
    <span class="card-title">🔗 Sinkronisasi Google Sheets</span>
  </div>
  <div class="card-body">
    <?php if (!$sheetId): ?>
    <div style="background:var(--warning-light);border:1px solid var(--warning);border-radius:var(--radius);padding:16px;margin-bottom:16px">
      <p style="color:var(--warning);font-size:14px">⚠️ ID Google Spreadsheet belum dikonfigurasi. Silakan isi di halaman <a href="pengaturan.php" style="color:var(--primary)">Pengaturan</a>.</p>
    </div>
    <?php endif; ?>
    <div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap">
      <div>
        <p style="font-size:14px;color:var(--text-2)">Kirim rekap bulan <strong><?= date('F Y', strtotime($bulan.'-01')) ?></strong> ke Google Sheets.</p>
        <p style="font-size:12px;color:var(--muted);margin-top:4px">Sheet ID: <code><?= $sheetId ?: 'Belum diset' ?></code></p>
      </div>
      <button class="btn btn-primary" onclick="syncGoogleSheets()" id="btnSync" <?= !$sheetId ? 'disabled' : '' ?>>
        🚀 Sync ke Google Sheets
      </button>
    </div>
    <div id="syncResult" style="margin-top:16px"></div>
  </div>
</div>

<!-- Tabel Rekap -->
<div class="card">
  <div class="card-header">
    <span class="card-title">📋 Rekap Absensi — <?= date('F Y', strtotime($bulan.'-01')) ?></span>
    <span style="color:var(--muted);font-size:14px"><?= count($rows) ?> mahasiswa</span>
  </div>
  <div class="table-wrap">
    <?php if (empty($rows)): ?>
    <div class="empty-state"><div class="icon">📭</div><p>Tidak ada data.</p></div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>#</th><th>Nama</th><th>NIM</th><th>Kelas</th>
          <th style="color:var(--success)">Hadir</th>
          <th style="color:var(--warning)">Terlambat</th>
          <th style="color:var(--primary)">Izin</th>
          <th style="color:var(--danger)">Alpha</th>
          <th>Total Masuk</th>
          <th>%</th>
        </tr>
      </thead>
      <tbody>
        <?php
        // Hitung hari kerja di bulan ini
        $hariKerja = 0;
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $bln, $tahun);
        for ($d = 1; $d <= $daysInMonth; $d++) {
          $dow = date('N', mktime(0,0,0,$bln,$d,$tahun));
          if ($dow < 6) $hariKerja++;
        }
        foreach ($rows as $i => $r):
          $pct = $hariKerja > 0 ? round(($r['hadir'] + $r['terlambat']) / $hariKerja * 100) : 0;
          $pctClass = $pct >= 75 ? 'success' : ($pct >= 50 ? 'warning' : 'danger');
        ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong><?= htmlspecialchars($r['nama']) ?></strong></td>
          <td><?= htmlspecialchars($r['nim']) ?></td>
          <td><?= htmlspecialchars($r['kelas']) ?></td>
          <td style="color:var(--success);font-weight:600"><?= $r['hadir'] ?></td>
          <td style="color:var(--warning);font-weight:600"><?= $r['terlambat'] ?></td>
          <td style="color:var(--primary);font-weight:600"><?= $r['izin'] ?></td>
          <td style="color:var(--danger);font-weight:600"><?= $r['alpha'] ?></td>
          <td><?= $r['total_hadir'] ?> / <?= $hariKerja ?></td>
          <td><span class="badge badge-<?= $pctClass ?>"><?= $pct ?>%</span></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<script>
async function syncGoogleSheets() {
  const btn = document.getElementById('btnSync');
  btn.disabled = true;
  btn.textContent = '⏳ Menyinkronkan...';
  document.getElementById('syncResult').innerHTML = '';

  try {
    const res = await fetch('api/sync_sheets.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ bulan: '<?= $bulan ?>' })
    }).then(r => r.json());

    if (res.status === 'success') {
      showToast('✅ Berhasil disinkronkan ke Google Sheets!', 'success');
      document.getElementById('syncResult').innerHTML = `
        <div style="background:var(--success-light);border:1px solid var(--success);border-radius:var(--radius);padding:12px">
          <p style="color:var(--success);font-size:14px">✅ ${res.pesan}</p>
          ${res.url ? `<a href="${res.url}" target="_blank" class="btn btn-success btn-sm" style="margin-top:8px">🔗 Buka Google Sheets</a>` : ''}
        </div>`;
    } else {
      showToast('❌ ' + res.pesan, 'danger');
    }
  } catch (e) {
    showToast('❌ Gagal menghubungi server.', 'danger');
  }

  btn.disabled = false;
  btn.textContent = '🚀 Sync ke Google Sheets';
}
</script>

<?php include 'layout/footer.php'; ?>
