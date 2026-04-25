/* ============================================================
   main.js — RFID Attendance System
   ============================================================ */

// --- Live Clock ---
function updateClock() {
  const el = document.getElementById('liveTime');
  if (el) {
    const now = new Date();
    el.textContent = now.toLocaleString('id-ID', {
      weekday: 'short', year: 'numeric',
      month: 'short', day: 'numeric',
      hour: '2-digit', minute: '2-digit', second: '2-digit'
    });
  }
}
setInterval(updateClock, 1000);
updateClock();

// --- Sidebar Toggle (Mobile) ---
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
}

// --- Toast Notification ---
function showToast(msg, type = 'info', duration = 3500) {
  const icons = { success: '✅', danger: '❌', info: 'ℹ️', warning: '⚠️' };
  const container = document.getElementById('toastContainer');
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.innerHTML = `<span>${icons[type] || 'ℹ️'}</span><span class="toast-msg">${msg}</span>`;
  container.appendChild(toast);
  setTimeout(() => toast.remove(), duration);
}

// --- Confirm Modal ---
let _confirmCallback = null;

function showConfirm(title, msg, callback, icon = '⚠️') {
  document.getElementById('confirmTitle').textContent = title;
  document.getElementById('confirmMsg').textContent   = msg;
  document.getElementById('confirmIcon').textContent  = icon;
  _confirmCallback = callback;
  document.getElementById('confirmModal').style.display = 'flex';
}

function closeModal() {
  document.getElementById('confirmModal').style.display = 'none';
  _confirmCallback = null;
}

document.addEventListener('DOMContentLoaded', () => {
  const btn = document.getElementById('confirmBtn');
  if (btn) {
    btn.addEventListener('click', () => {
      if (typeof _confirmCallback === 'function') _confirmCallback();
      closeModal();
    });
  }

  // Close modal on overlay click
  const modal = document.getElementById('confirmModal');
  if (modal) {
    modal.addEventListener('click', (e) => {
      if (e.target === modal) closeModal();
    });
  }
});

// --- Generic Table Search ---
function filterTable(inputId, tableId) {
  const val = document.getElementById(inputId).value.toLowerCase();
  const rows = document.querySelectorAll(`#${tableId} tbody tr`);
  rows.forEach(row => {
    row.style.display = row.textContent.toLowerCase().includes(val) ? '' : 'none';
  });
}

// --- Fetch helper with JSON ---
async function apiFetch(url, method = 'GET', body = null) {
  const opts = {
    method,
    headers: { 'Content-Type': 'application/json' }
  };
  if (body) opts.body = JSON.stringify(body);
  const res = await fetch(url, opts);
  return res.json();
}
