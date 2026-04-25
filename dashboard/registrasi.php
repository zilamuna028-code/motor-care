<?php
// registrasi.php — Registrasi Kartu RFID
// UID dibaca dari ESP32 yang mengirimnya ke endpoint /api/set_pending_uid.php
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Registrasi Kartu RFID';
include 'layout/sidebar.php';
?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">

  <!-- Panel Kiri: Scanner -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">📡 Scanner RFID</span>
    </div>
    <div class="card-body">
      <!-- Status Scan -->
      <div class="scan-status" id="scanStatus">
        <div class="scan-ring" id="scanRing">📳</div>
        <div>
          <p id="scanMessage" style="font-size:16px;font-weight:600;margin-bottom:8px">Siap untuk scan</p>
          <p style="color:var(--muted);font-size:14px">Tekan tombol di bawah, lalu tempelkan kartu ke reader</p>
        </div>
        <div class="scan-uid" id="scanUid" style="display:none"></div>
      </div>

      <!-- Tombol -->
      <div style="display:flex;gap:12px;justify-content:center;margin-top:8px">
        <button class="btn btn-primary" id="btnScan" onclick="mulaiScan()">
          📡 Scan Kartu
        </button>
        <button class="btn btn-secondary" onclick="resetForm()">
          🔄 Reset Form
        </button>
      </div>

      <!-- Timer Scan -->
      <div id="scanTimer" style="text-align:center;margin-top:16px;display:none">
        <p style="color:var(--muted);font-size:13px">Menunggu kartu... <span id="timerCount" style="color:var(--warning);font-weight:700">15</span>s</p>
        <div style="background:var(--border);height:4px;border-radius:4px;margin-top:8px;overflow:hidden">
          <div id="timerBar" style="height:100%;background:var(--primary);transition:width 1s linear;width:100%"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Panel Kanan: Form Data -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">📝 Data Mahasiswa</span>
    </div>
    <div class="card-body">
      <form id="registrasiForm">
        <div class="form-group" style="margin-bottom:16px">
          <label>UID Kartu RFID</label>
          <input type="text" id="fieldUid" class="form-control" placeholder="Menunggu scan..."
                 readonly style="background:var(--bg);font-family:monospace;font-size:16px;font-weight:700;color:var(--primary)">
        </div>
        <div class="form-group" style="margin-bottom:16px">
          <label>Nama Lengkap *</label>
          <input type="text" id="fieldNama" class="form-control" placeholder="Masukkan nama mahasiswa" required>
        </div>
        <div class="form-group" style="margin-bottom:16px">
          <label>NIM *</label>
          <input type="text" id="fieldNim" class="form-control" placeholder="Nomor Induk Mahasiswa" required>
        </div>
        <div class="form-group" style="margin-bottom:24px">
          <label>Kelas *</label>
          <input type="text" id="fieldKelas" class="form-control" placeholder="Contoh: TI-A, TI-B">
        </div>
        <div style="display:flex;gap:12px">
          <button type="button" class="btn btn-success" onclick="simpanRegistrasi()" id="btnSimpan" disabled>
            💾 Simpan
          </button>
          <button type="button" class="btn btn-secondary" onclick="resetForm()">
            🔄 Reset
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Daftar UID belum terdaftar -->
<div class="card" style="margin-top:24px">
  <div class="card-header">
    <span class="card-title">⚠️ UID Tidak Dikenal (Log Scan)</span>
    <button class="btn btn-secondary btn-sm" id="btnRefreshUnknown" type="button" onclick="loadUnknown(true)">🔃 Refresh</button>
  </div>
  <div id="unknownTable">
    <div class="empty-state"><div class="icon">🔍</div><p>Memuat data...</p></div>
  </div>
</div>

<script>
let isScanning   = false;
let scanInterval = null;
let timerInterval= null;
let scannedUid   = '';

function isValidRegistrationUid(uid) {
  return /^[0-9A-F]{14}$/.test(String(uid || '').trim().toUpperCase());
}

function rejectInvalidUid(uid) {
  scannedUid = '';
  document.getElementById('fieldUid').value = '';
  document.getElementById('btnSimpan').disabled = true;
  document.getElementById('scanUid').style.display = 'none';
  setRingState('error', '⛔', 'Kartu tidak valid untuk registrasi');
  showToast('UID ditolak: gunakan kartu/KTP yang valid untuk registrasi. UID terbaca: ' + uid, 'danger', 5000);
}

function applyScannedUid(uid, source = 'scan') {
  uid = String(uid || '').trim().toUpperCase();
  if (!isValidRegistrationUid(uid)) {
    rejectInvalidUid(uid);
    return;
  }

  scannedUid = uid;
  setRingState('success', '✅', 'Kartu berhasil terbaca!');
  document.getElementById('scanUid').style.display = 'block';
  document.getElementById('scanUid').textContent = uid;
  document.getElementById('fieldUid').value = uid;
  document.getElementById('btnSimpan').disabled = false;
  showToast('UID kartu berhasil dibaca: ' + uid, source === 'unknown_fallback' ? 'warning' : 'success');
  checkUidExists(uid);
  loadUnknown(false);
}

// --- Mulai Scan: set mode di server, lalu polling ---
async function mulaiScan() {
  if (isScanning) return;
  const btnScan = document.getElementById('btnScan');
  isScanning = true;
  btnScan.disabled = true;

  try {
    const startRes = await fetch('api/start_registration_scan.php', { method: 'POST' }).then(r => r.json());
    if (!startRes || startRes.status !== 'success') {
      throw new Error(startRes?.pesan || 'Gagal mengaktifkan mode scan.');
    }

    setRingState('scanning', '📳', 'Tempelkan kartu ke reader RFID...');
    document.getElementById('scanUid').style.display = 'none';
    document.getElementById('scanTimer').style.display = 'block';

    let countdown = Math.max(1, parseInt(startRes.ttl || 90, 10));
    const initialCountdown = countdown;
    document.getElementById('timerCount').textContent = countdown;
    document.getElementById('timerBar').style.width = '100%';

    timerInterval = setInterval(() => {
      countdown--;
      document.getElementById('timerCount').textContent = Math.max(0, countdown);
      document.getElementById('timerBar').style.width = (Math.max(0, countdown) / initialCountdown * 100) + '%';
      if (countdown <= 0) stopScan(false);
    }, 1000);

    scanInterval = setInterval(async () => {
      if (!isScanning) return;
      const res = await fetch('api/poll_registration_uid.php').then(r => r.json()).catch(() => null);
      if (res && res.uid) {
        stopScan(true, res.uid, res.source || 'pending');
      }
    }, 500);
  } catch (error) {
    isScanning = false;
    btnScan.disabled = false;
    document.getElementById('scanTimer').style.display = 'none';
    showToast(error.message || 'Gagal memulai scan.', 'danger');
  }
}

function stopScan(success, uid = '', source = 'pending') {
  isScanning = false;
  clearInterval(scanInterval);
  clearInterval(timerInterval);
  scanInterval = null;
  timerInterval = null;
  document.getElementById('scanTimer').style.display = 'none';
  document.getElementById('btnScan').disabled = false;

  if (success && uid) {
    applyScannedUid(uid, source);
  } else {
    setRingState('error', '⏱️', 'Waktu habis. Tidak ada kartu terdeteksi.');
    showToast('Scan timeout. Coba lagi.', 'danger');
  }
}

function setRingState(state, icon, msg) {
  const ring = document.getElementById('scanRing');
  ring.className = 'scan-ring ' + state;
  ring.textContent = icon;
  document.getElementById('scanMessage').textContent = msg;
}

// Cek apakah UID sudah terdaftar
async function checkUidExists(uid) {
  const res = await fetch(`api/check_uid.php?uid=${encodeURIComponent(uid)}`).then(r => r.json()).catch(() => null);
  if (res && res.exists) {
    showToast(`⚠️ UID ini sudah terdaftar atas nama: ${res.nama}`, 'warning');
  }
}

// --- Simpan Registrasi ---
async function simpanRegistrasi() {
  const uid   = document.getElementById('fieldUid').value.trim();
  const nama  = document.getElementById('fieldNama').value.trim();
  const nim   = document.getElementById('fieldNim').value.trim();
  const kelas = document.getElementById('fieldKelas').value.trim();

  if (!uid || !nama || !nim || !kelas) {
    showToast('Lengkapi semua field!', 'danger');
    return;
  }

  const btn = document.getElementById('btnSimpan');
  btn.disabled = true;
  btn.textContent = '⏳ Menyimpan...';

  const res = await fetch('api/registrasi.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ uid, nama, nim, kelas })
  }).then(r => r.json()).catch(() => null);

  if (res && res.status === 'success') {
    showToast('✅ Mahasiswa berhasil didaftarkan!', 'success');
    resetForm();
    loadUnknown();
  } else {
    showToast('❌ ' + (res?.pesan || 'Gagal menyimpan.'), 'danger');
    btn.disabled = false;
    btn.textContent = '💾 Simpan';
  }
}

// --- Reset Form ---
function resetForm() {
  showConfirm('Reset Form', 'Reset semua field dan status scan?', () => {
    scannedUid = '';
    document.getElementById('fieldUid').value   = '';
    document.getElementById('fieldNama').value  = '';
    document.getElementById('fieldNim').value   = '';
    document.getElementById('fieldKelas').value = '';
    document.getElementById('btnSimpan').disabled = true;
    document.getElementById('scanUid').style.display = 'none';
    setRingState('', '📳', 'Siap untuk scan');
    clearInterval(scanInterval);
    clearInterval(timerInterval);
    scanInterval = null;
    timerInterval = null;
    isScanning = false;
    document.getElementById('scanTimer').style.display = 'none';
    document.getElementById('btnScan').disabled = false;
    fetch('api/clear_pending.php');
  }, '🔄');
}

// --- Load UID Tidak Dikenal ---
async function loadUnknown(showFeedback = false, clearFirst = showFeedback) {
  const btnRefresh = document.getElementById('btnRefreshUnknown');
  const el  = document.getElementById('unknownTable');
  if (btnRefresh) btnRefresh.disabled = true;
  el.innerHTML = '<div class="empty-state"><div class="icon">🔄</div><p>Memuat data terbaru...</p></div>';

  if (clearFirst) {
    const clearRes = await fetch('api/clear_unknown_log.php', { method: 'POST' })
      .then(async r => {
        if (!r.ok) throw new Error('Gagal membersihkan log UID tidak dikenal.');
        return r.json();
      })
      .catch(() => null);

    if (!clearRes || clearRes.status !== 'success') {
      if (btnRefresh) btnRefresh.disabled = false;
      el.innerHTML = '<div class="empty-state"><div class="icon">❌</div><p>Tidak dapat membersihkan data log scan.</p></div>';
      showToast('Refresh gagal. Coba lagi.', 'danger');
      return;
    }
  }

  const res = await fetch('api/scan_log.php?status=unknown&limit=10')
    .then(async r => {
      if (!r.ok) throw new Error('Gagal mengambil data log scan.');
      return r.json();
    })
    .catch(() => null);

  if (btnRefresh) btnRefresh.disabled = false;

  if (!Array.isArray(res)) {
    el.innerHTML = '<div class="empty-state"><div class="icon">❌</div><p>Tidak dapat memuat data log scan.</p></div>';
    if (showFeedback) showToast('Refresh gagal. Coba lagi.', 'danger');
    return;
  }

  if (!res.length) {
    el.innerHTML = '<div class="empty-state"><div class="icon">✅</div><p>Tidak ada UID tidak dikenal.</p></div>';
    if (showFeedback) showToast('Data terbaru berhasil dimuat.', 'success');
    return;
  }
  let html = `<table><thead><tr><th>UID</th><th>Waktu Scan</th><th>Aksi</th></tr></thead><tbody>`;
  res.forEach(r => {
    html += `<tr>
      <td><code style="font-size:14px;color:var(--primary)">${r.uid}</code></td>
      <td>${r.waktu}</td>
      <td><button class="btn btn-primary btn-sm" onclick="fillUid('${r.uid}')">📋 Pakai UID ini</button></td>
    </tr>`;
  });
  html += '</tbody></table>';
  el.innerHTML = html;
  if (showFeedback) showToast('Data terbaru berhasil dimuat.', 'success');
}

function fillUid(uid) {
  uid = String(uid || '').trim().toUpperCase();
  if (!isValidRegistrationUid(uid)) {
    rejectInvalidUid(uid);
    return;
  }

  applyScannedUid(uid, 'manual');
  setRingState('success', '✅', 'UID dipilih dari log scan');
  showToast('UID dipilih: ' + uid, 'info');
}

loadUnknown(false, true);
</script>

<?php include 'layout/footer.php'; ?>
