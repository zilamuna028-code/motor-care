<?php
// pengaturan.php
require_once __DIR__ . '/config.php';
requireLogin();

$db  = getDB();
$msg = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $values = [
    'jam_terlambat'    => normalizeTimeSetting($_POST['jam_terlambat'] ?? '', '08:00:00'),
    'nama_institusi'   => trim($_POST['nama_institusi'] ?? ''),
    'nama_sistem'      => trim($_POST['nama_sistem'] ?? ''),
    'google_sheet_id'  => trim($_POST['google_sheet_id'] ?? ''),
    'google_sheet_tab' => trim($_POST['google_sheet_tab'] ?? ''),
  ];

  foreach ($values as $k => $v) {
    setSetting($k, $v);
  }

  // Ganti password admin
  if (!empty($_POST['password_baru'])) {
    $passwordBaru = $_POST['password_baru'];
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($passwordBaru !== $passwordConfirm) {
      $msg = 'Konfirmasi password tidak cocok. Password admin tidak diubah.';
      $msgType = 'danger';
    } else {
      $hash = password_hash($passwordBaru, PASSWORD_DEFAULT);
      $db->prepare("UPDATE admin SET password=? WHERE id=?")->execute([$hash, $_SESSION['admin_id']]);
      $msg = 'Pengaturan dan password berhasil disimpan!';
    }
  } else {
    $msg = 'Pengaturan berhasil disimpan!';
  }
}

$settings = [];
foreach ($db->query("SELECT kunci, nilai FROM pengaturan")->fetchAll() as $s) {
  $settings[$s['kunci']] = $s['nilai'];
}

$pageTitle = 'Pengaturan';
include 'layout/sidebar.php';
?>

<?php if ($msg): ?>
<script>document.addEventListener('DOMContentLoaded',()=>showToast("<?= addslashes($msg) ?>","<?= $msgType ?>"));</script>
<?php endif; ?>

<form method="POST">
<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">

  <!-- Pengaturan Sistem -->
  <div class="card">
    <div class="card-header"><span class="card-title">⚙️ Pengaturan Sistem</span></div>
    <div class="card-body">
      <div class="form-group" style="margin-bottom:16px">
        <label>Nama Institusi</label>
        <input type="text" name="nama_institusi" class="form-control" value="<?= htmlspecialchars($settings['nama_institusi'] ?? '') ?>">
      </div>
      <div class="form-group" style="margin-bottom:16px">
        <label>Nama Sistem</label>
        <input type="text" name="nama_sistem" class="form-control" value="<?= htmlspecialchars($settings['nama_sistem'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Batas Jam Masuk (Terlambat jika lewat ini)</label>
        <input type="time" name="jam_terlambat" class="form-control" value="<?= htmlspecialchars(substr(normalizeTimeSetting($settings['jam_terlambat'] ?? '08:00:00'), 0, 5)) ?>">
        <small style="color:var(--muted);font-size:12px;margin-top:4px">Mahasiswa yang scan setelah jam ini akan dicatat sebagai "Terlambat"</small>
      </div>
    </div>
  </div>

  <!-- Google Sheets -->
  <div class="card">
    <div class="card-header"><span class="card-title">📊 Google Sheets</span></div>
    <div class="card-body">
      <div style="background:var(--surface-2);border-radius:var(--radius);padding:16px;margin-bottom:16px;font-size:13px;color:var(--text-2);line-height:1.6">
        <p><strong>Cara mendapatkan Sheet ID:</strong></p>
        <p>1. Buka Google Sheets, buat spreadsheet baru</p>
        <p>2. Copy ID dari URL: docs.google.com/spreadsheets/d/<strong style="color:var(--primary)">[ID INI]</strong>/edit</p>
        <p>3. Share spreadsheet ke service account email (lihat README)</p>
      </div>
      <div class="form-group" style="margin-bottom:16px">
        <label>Google Spreadsheet ID</label>
        <input type="text" name="google_sheet_id" class="form-control" placeholder="1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgVE2upms" value="<?= htmlspecialchars($settings['google_sheet_id'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Nama Tab / Sheet</label>
        <input type="text" name="google_sheet_tab" class="form-control" value="<?= htmlspecialchars($settings['google_sheet_tab'] ?? 'Absensi') ?>">
      </div>
    </div>
  </div>

  <!-- Keamanan -->
  <div class="card">
    <div class="card-header"><span class="card-title">🔐 Keamanan Admin</span></div>
    <div class="card-body">
      <div class="form-group" style="margin-bottom:16px">
        <label>Password Baru (kosongkan jika tidak diubah)</label>
        <input type="password" name="password_baru" class="form-control" placeholder="••••••••">
      </div>
      <div class="form-group">
        <label>Konfirmasi Password</label>
        <input type="password" name="password_confirm" class="form-control" placeholder="••••••••">
      </div>
    </div>
  </div>

  <!-- Info Perangkat -->
  <div class="card">
    <div class="card-header"><span class="card-title">📡 Endpoint API</span></div>
    <div class="card-body">
      <p style="font-size:13px;color:var(--muted);margin-bottom:12px">Gunakan URL ini pada sketch Arduino/ESP32:</p>
      <?php
        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off') ? 'https' : 'http';
        $host  = $_SERVER['HTTP_HOST'];
        $base  = "$proto://$host/rfid-absensi/dashboard";
      ?>
      <?php foreach ([
        'Absensi (scan masuk)' => "$base/api/absensi.php",
        'Registrasi UID'       => "$base/api/registrasi.php",
        'Set Pending UID'      => "$base/api/set_pending_uid.php",
        'Mode Registrasi'      => "$base/api/registration_mode.php",
      ] as $label => $url): ?>
      <div style="margin-bottom:12px">
        <p style="font-size:12px;font-weight:600;color:var(--text-2);margin-bottom:4px"><?= $label ?></p>
        <code style="display:block;background:var(--bg);padding:8px 12px;border-radius:var(--radius);font-size:12px;color:var(--primary);word-break:break-all"><?= $url ?></code>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

</div>

<div style="margin-top:24px">
  <button type="submit" class="btn btn-primary">💾 Simpan Semua Pengaturan</button>
</div>
</form>

<?php include 'layout/footer.php'; ?>
