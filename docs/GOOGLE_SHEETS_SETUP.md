================================================================
  PANDUAN INTEGRASI GOOGLE SHEETS
  RFID Attendance System
================================================================

CARA KERJA:
  Dashboard → Laporan → Klik "Sync ke Google Sheets"
  → Data rekap absensi bulanan dikirim ke spreadsheet Anda
  secara otomatis melalui Google Sheets API v4.

================================================================
  LANGKAH 1: Aktifkan Google Sheets API
================================================================
1. Buka https://console.cloud.google.com/
2. Buat project baru (misal: "rfid-attendance")
3. Di sidebar: APIs & Services → Library
4. Cari "Google Sheets API" → Enable

================================================================
  LANGKAH 2: Buat Service Account
================================================================
1. APIs & Services → Credentials
2. Klik "+ Create Credentials" → Service Account
3. Isi nama: "rfid-attendance-sa" → Create
4. Role: Editor → Continue → Done

================================================================
  LANGKAH 3: Download Credentials JSON
================================================================
1. Klik service account yang baru dibuat
2. Tab "Keys" → Add Key → Create new key → JSON
3. Download file JSON
4. Rename menjadi: google_credentials.json
5. Upload/letakkan di folder: dashboard/api/google_credentials.json
   ⚠️ JANGAN expose file ini secara publik!

================================================================
  LANGKAH 4: Buat Google Spreadsheet
================================================================
1. Buka https://sheets.google.com
2. Buat spreadsheet baru: "Absensi Mahasiswa"
3. Copy ID dari URL:
   https://docs.google.com/spreadsheets/d/[INI_ID_NYA]/edit
   Contoh ID: 1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgVE2upms

================================================================
  LANGKAH 5: Share Spreadsheet ke Service Account
================================================================
1. Di spreadsheet: klik tombol "Share"
2. Tambahkan email service account (format: nama@project.iam.gserviceaccount.com)
   Email ada di file google_credentials.json → field "client_email"
3. Beri akses: Editor
4. Klik Send (atau Share)

================================================================
  LANGKAH 6: Konfigurasi di Dashboard
================================================================
1. Buka Dashboard → Pengaturan
2. Isi "Google Spreadsheet ID" dengan ID dari Langkah 4
3. Isi "Nama Tab / Sheet" (default: Absensi)
4. Simpan

================================================================
  LANGKAH 7: Test Sinkronisasi
================================================================
1. Dashboard → Laporan
2. Pilih bulan yang ada datanya
3. Klik "🚀 Sync ke Google Sheets"
4. Buka link Google Sheets yang muncul

================================================================
  KEAMANAN: .htaccess untuk melindungi credentials
================================================================
Buat file: dashboard/api/.htaccess
Isi:
  <Files "google_credentials.json">
      Order allow,deny
      Deny from all
  </Files>

================================================================
  TROUBLESHOOTING
================================================================
Error: "google_credentials.json tidak ditemukan"
  → Pastikan file ada di dashboard/api/google_credentials.json

Error: "Gagal mendapatkan access token"
  → Periksa file credentials.json valid
  → Pastikan Google Sheets API sudah diaktifkan
  → Pastikan extension php-openssl aktif di PHP

Error: "The caller does not have permission"
  → Share spreadsheet ke email client_email di credentials.json

Error: "Quota exceeded"
  → Google Sheets API gratis memiliki batas 100 request/100 detik
  → Tunggu sebentar lalu coba lagi
================================================================
