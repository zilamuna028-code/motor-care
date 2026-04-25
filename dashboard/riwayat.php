<?php
// riwayat.php — Riwayat Absensi dengan Filter
require_once __DIR__ . '/config.php';
requireLogin();

$db = getDB();

// Filter
$fTanggalDari = $_GET['dari']    ?? date('Y-m-01');
$fTanggalSampe= $_GET['sampai']  ?? date('Y-m-d');
$fNama        = trim($_GET['nama']    ?? '');
$fNim         = trim($_GET['nim']     ?? '');
$fKelas       = trim($_GET['kelas']   ?? '');
$fStatus      = $_GET['status']  ?? '';
$page         = max(1, (int)($_GET['page'] ?? 1));
$limit        = 20;
$offset       = ($page - 1) * $limit;

$where  = "WHERE a.tanggal BETWEEN ? AND ?";
$params = [$fTanggalDari, $fTanggalSampe];

if ($fNama)   { $where .= " AND m.nama LIKE ?"; $params[] = "%$fNama%"; }
if ($fNim)    { $where .= " AND m.nim LIKE ?";  $params[] = "%$fNim%"; }
if ($fKelas)  { $where .= " AND m.kelas = ?";   $params[] = $fKelas; }
if ($fStatus) { $where .= " AND a.status = ?";  $params[] = $fStatus; }

$countStmt = $db->prepare("SELECT COUNT(*) FROM absensi a JOIN mahasiswa m ON a.mahasiswa_id=m.id $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pages = ceil($total / $limit);

$stmt = $db->prepare(
  "SELECT a.tanggal, a.jam_masuk, a.status, a.keterangan, m.nama, m.nim, m.kelas
   FROM absensi a JOIN mahasiswa m ON a.mahasiswa_id=m.id
   $where ORDER BY a.tanggal DESC, a.jam_masuk DESC
   LIMIT $limit OFFSET $offset"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$kelasList = $db->query("SELECT DISTINCT kelas FROM mahasiswa ORDER BY kelas")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Riwayat Absensi';
include 'layout/sidebar.php';
?>

<!-- Filter Panel -->
<div class="card" style="margin-bottom:20px">
  <div class="card-body" style="padding:16px">
    <form method="GET">
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;align-items:end">
        <div class="form-group">
          <label>Dari Tanggal</label>
          <input type="date" name="dari" class="form-control" value="<?= $fTanggalDari ?>">
        </div>
        <div class="form-group">
          <label>Sampai Tanggal</label>
          <input type="date" name="sampai" class="form-control" value="<?= $fTanggalSampe ?>">
        </div>
        <div class="form-group">
          <label>Nama</label>
          <input type="text" name="nama" class="form-control" placeholder="Cari nama..." value="<?= htmlspecialchars($fNama) ?>">
        </div>
        <div class="form-group">
          <label>NIM</label>
          <input type="text" name="nim" class="form-control" placeholder="Cari NIM..." value="<?= htmlspecialchars($fNim) ?>">
        </div>
        <div class="form-group">
          <label>Kelas</label>
          <select name="kelas" class="form-control">
            <option value="">Semua</option>
            <?php foreach ($kelasList as $k): ?>
            <option value="<?= $k ?>" <?= $fKelas === $k ? 'selected' : '' ?>><?= $k ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Status</label>
          <select name="status" class="form-control">
            <option value="">Semua</option>
            <option value="hadir"     <?= $fStatus==='hadir'     ?'selected':'' ?>>Hadir</option>
            <option value="terlambat" <?= $fStatus==='terlambat' ?'selected':'' ?>>Terlambat</option>
            <option value="izin"      <?= $fStatus==='izin'      ?'selected':'' ?>>Izin</option>
            <option value="alpha"     <?= $fStatus==='alpha'     ?'selected':'' ?>>Alpha</option>
          </select>
        </div>
        <div style="display:flex;gap:8px">
          <button type="submit" class="btn btn-primary">🔍 Filter</button>
          <a href="riwayat.php" class="btn btn-secondary">Reset</a>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Hasil -->
<div class="card">
  <div class="card-header">
    <span class="card-title">📋 Riwayat (<?= number_format($total) ?> record)</span>
    <div style="display:flex;gap:8px">
      <a href="api/export.php?type=excel&<?= http_build_query($_GET) ?>"
         class="btn btn-success btn-sm">📊 Excel</a>
      <a href="api/export.php?type=pdf&<?= http_build_query($_GET) ?>"
         class="btn btn-danger btn-sm">📄 PDF</a>
    </div>
  </div>
  <div class="table-wrap">
    <?php if (empty($rows)): ?>
    <div class="empty-state"><div class="icon">📭</div><p>Tidak ada data absensi untuk filter ini.</p></div>
    <?php else: ?>
    <table>
      <thead>
        <tr><th>#</th><th>Tanggal</th><th>Nama</th><th>NIM</th><th>Kelas</th><th>Jam Masuk</th><th>Status</th><th>Ket.</th></tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $i => $r): ?>
        <tr>
          <td><?= $offset + $i + 1 ?></td>
          <td><?= date('d M Y', strtotime($r['tanggal'])) ?></td>
          <td><strong><?= htmlspecialchars($r['nama']) ?></strong></td>
          <td><?= htmlspecialchars($r['nim']) ?></td>
          <td><?= htmlspecialchars($r['kelas']) ?></td>
          <td><?= $r['jam_masuk'] ?></td>
          <td>
            <?php
              $map = ['hadir' => 'success', 'terlambat' => 'warning', 'izin' => 'info', 'alpha' => 'danger'];
              $cls = $map[$r['status']] ?? 'muted';
            ?>
            <span class="badge badge-<?= $cls ?>"><?= ucfirst($r['status']) ?></span>
          </td>
          <td><span style="color:var(--muted);font-size:13px"><?= htmlspecialchars($r['keterangan'] ?? '-') ?></span></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <!-- Pagination -->
  <?php if ($pages > 1): ?>
  <div class="pagination">
    <?php
      $qs = http_build_query(array_merge($_GET, ['page' => '']));
      for ($p = 1; $p <= $pages; $p++):
    ?>
    <a href="?<?= $qs ?><?= $p ?>" class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<?php include 'layout/footer.php'; ?>
