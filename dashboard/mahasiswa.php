<?php
// mahasiswa.php — Halaman Data Mahasiswa (CRUD)
require_once __DIR__ . '/config.php';
requireLogin();

$db  = getDB();
$msg = '';
$err = '';

// --- Proses Aksi POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $aksi = $_POST['aksi'] ?? '';

  if ($aksi === 'tambah' || $aksi === 'edit') {
    $uid   = strtoupper(trim($_POST['uid'] ?? ''));
    $nama  = trim($_POST['nama'] ?? '');
    $nim   = trim($_POST['nim'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $status = $_POST['status'] ?? 'aktif';

    if (!$uid || !$nama || !$nim || !$kelas) {
      $err = 'Semua field wajib diisi!';
    } else {
      if ($aksi === 'tambah') {
        try {
          $stmt = $db->prepare("INSERT INTO mahasiswa (uid, nama, nim, kelas, status) VALUES (?,?,?,?,?)");
          $stmt->execute([$uid, $nama, $nim, $kelas, $status]);
          $msg = "Mahasiswa berhasil ditambahkan.";
        } catch (PDOException $e) {
          $err = "Gagal menambah: UID atau NIM sudah terdaftar.";
        }
      } else {
        $id = (int)($_POST['id'] ?? 0);
        try {
          $stmt = $db->prepare("UPDATE mahasiswa SET uid=?,nama=?,nim=?,kelas=?,status=? WHERE id=?");
          $stmt->execute([$uid, $nama, $nim, $kelas, $status, $id]);
          $msg = "Data berhasil diperbarui.";
        } catch (PDOException $e) {
          $err = "Gagal edit: UID atau NIM sudah dipakai.";
        }
      }
    }
  }

  if ($aksi === 'hapus') {
    $id = (int)($_POST['id'] ?? 0);
    $db->prepare("DELETE FROM mahasiswa WHERE id=?")->execute([$id]);
    $msg = "Mahasiswa berhasil dihapus.";
  }
}

// --- Ambil data ---
$search = trim($_GET['q'] ?? '');
$kelas  = trim($_GET['kelas'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 15;
$offset = ($page - 1) * $limit;

$where  = "WHERE 1=1";
$params = [];
if ($search) { $where .= " AND (nama LIKE ? OR nim LIKE ? OR uid LIKE ?)"; $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]); }
if ($kelas)  { $where .= " AND kelas = ?"; $params[] = $kelas; }

$total = $db->prepare("SELECT COUNT(*) FROM mahasiswa $where");
$total->execute($params);
$total = (int)$total->fetchColumn();
$pages = ceil($total / $limit);

$stmt = $db->prepare("SELECT * FROM mahasiswa $where ORDER BY nama LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$kelasList = $db->query("SELECT DISTINCT kelas FROM mahasiswa ORDER BY kelas")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Data Mahasiswa';
include 'layout/sidebar.php';
?>

<?php if ($msg): ?>
<div class="toast-auto" data-type="success" data-msg="<?= htmlspecialchars($msg) ?>"></div>
<?php endif; ?>
<?php if ($err): ?>
<div class="toast-auto" data-type="danger" data-msg="<?= htmlspecialchars($err) ?>"></div>
<?php endif; ?>

<!-- Filters & Actions -->
<div class="card" style="margin-bottom:20px">
  <div class="card-body" style="padding:16px">
    <form method="GET" class="filters-bar">
      <div class="search-box">
        <span class="search-icon">🔍</span>
        <input type="text" name="q" placeholder="Cari nama, NIM, UID..." value="<?= htmlspecialchars($search) ?>">
      </div>
      <select name="kelas" class="form-control" style="width:auto">
        <option value="">Semua Kelas</option>
        <?php foreach ($kelasList as $k): ?>
        <option value="<?= $k ?>" <?= $kelas === $k ? 'selected' : '' ?>><?= $k ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary">Filter</button>
      <a href="mahasiswa.php" class="btn btn-secondary">Reset</a>
    </form>
  </div>
</div>

<!-- Tabel Mahasiswa -->
<div class="card">
  <div class="card-header">
    <span class="card-title">👥 Daftar Mahasiswa (<?= $total ?>)</span>
    <button class="btn btn-primary" onclick="openModal('add')">+ Tambah Mahasiswa</button>
  </div>
  <div class="table-wrap">
    <?php if (empty($rows)): ?>
    <div class="empty-state"><div class="icon">📭</div><p>Tidak ada data ditemukan.</p></div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>#</th><th>UID</th><th>Nama</th><th>NIM</th><th>Kelas</th><th>Status</th><th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $i => $m): ?>
        <tr>
          <td><?= $offset + $i + 1 ?></td>
          <td><code style="background:var(--surface-2);padding:2px 8px;border-radius:4px;font-size:13px"><?= htmlspecialchars($m['uid']) ?></code></td>
          <td><strong><?= htmlspecialchars($m['nama']) ?></strong></td>
          <td><?= htmlspecialchars($m['nim']) ?></td>
          <td><?= htmlspecialchars($m['kelas']) ?></td>
          <td>
            <span class="badge badge-<?= $m['status'] === 'aktif' ? 'success' : 'muted' ?>">
              <?= ucfirst($m['status']) ?>
            </span>
          </td>
          <td>
            <button class="btn btn-secondary btn-sm"
              onclick="openModal('edit', <?= htmlspecialchars(json_encode($m)) ?>)">✏️ Edit</button>
            <button class="btn btn-danger btn-sm"
              onclick="hapusMahasiswa(<?= $m['id'] ?>, '<?= htmlspecialchars($m['nama']) ?>')">🗑️</button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <!-- Pagination -->
  <?php if ($pages > 1): ?>
  <div class="pagination">
    <?php for ($p = 1; $p <= $pages; $p++): ?>
    <a href="?page=<?= $p ?>&q=<?= urlencode($search) ?>&kelas=<?= urlencode($kelas) ?>"
       class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<!-- Modal Tambah / Edit -->
<div class="modal-overlay" id="formModal" style="display:none">
  <div class="modal-box modal-lg">
    <h3 id="formTitle" style="margin-bottom:24px">Tambah Mahasiswa</h3>
    <form method="POST" id="mhsForm">
      <input type="hidden" name="aksi" id="formAksi" value="tambah">
      <input type="hidden" name="id"   id="formId">
      <div class="form-grid" style="margin-bottom:20px">
        <div class="form-group">
          <label>UID Kartu RFID *</label>
          <input type="text" name="uid" id="formUid" class="form-control" placeholder="Contoh: A1B2C3D4" required>
        </div>
        <div class="form-group">
          <label>Nama Lengkap *</label>
          <input type="text" name="nama" id="formNama" class="form-control" placeholder="Nama mahasiswa" required>
        </div>
        <div class="form-group">
          <label>NIM *</label>
          <input type="text" name="nim" id="formNim" class="form-control" placeholder="Nomor Induk Mahasiswa" required>
        </div>
        <div class="form-group">
          <label>Kelas *</label>
          <input type="text" name="kelas" id="formKelas" class="form-control" placeholder="Contoh: TI-A" required>
        </div>
        <div class="form-group">
          <label>Status</label>
          <select name="status" id="formStatus" class="form-control">
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
          </select>
        </div>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" onclick="closeFormModal()">Batal</button>
        <button type="submit" class="btn btn-primary" id="formSubmitBtn">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Form Hapus -->
<form method="POST" id="hapusForm" style="display:none">
  <input type="hidden" name="aksi" value="hapus">
  <input type="hidden" name="id"   id="hapusId">
</form>

<script>
// Toast dari PHP
document.querySelectorAll('.toast-auto').forEach(el => {
  showToast(el.dataset.msg, el.dataset.type);
  el.remove();
});

function openModal(mode, data = null) {
  document.getElementById('formModal').style.display = 'flex';
  if (mode === 'add') {
    document.getElementById('formTitle').textContent  = '➕ Tambah Mahasiswa';
    document.getElementById('formAksi').value  = 'tambah';
    document.getElementById('formId').value    = '';
    document.getElementById('formUid').value   = '';
    document.getElementById('formNama').value  = '';
    document.getElementById('formNim').value   = '';
    document.getElementById('formKelas').value = '';
    document.getElementById('formStatus').value = 'aktif';
    document.getElementById('formSubmitBtn').textContent = 'Tambah';
  } else {
    document.getElementById('formTitle').textContent  = '✏️ Edit Mahasiswa';
    document.getElementById('formAksi').value  = 'edit';
    document.getElementById('formId').value    = data.id;
    document.getElementById('formUid').value   = data.uid;
    document.getElementById('formNama').value  = data.nama;
    document.getElementById('formNim').value   = data.nim;
    document.getElementById('formKelas').value = data.kelas;
    document.getElementById('formStatus').value = data.status;
    document.getElementById('formSubmitBtn').textContent = 'Simpan Perubahan';
  }
}

function closeFormModal() {
  document.getElementById('formModal').style.display = 'none';
}

function hapusMahasiswa(id, nama) {
  showConfirm('Hapus Mahasiswa', `Yakin hapus "${nama}"? Semua data absensinya juga akan terhapus.`, () => {
    document.getElementById('hapusId').value = id;
    document.getElementById('hapusForm').submit();
  }, '🗑️');
}

// Close modal on overlay click
document.getElementById('formModal').addEventListener('click', function(e) {
  if (e.target === this) closeFormModal();
});
</script>

<?php include 'layout/footer.php'; ?>
