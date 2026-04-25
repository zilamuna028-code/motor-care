# 📡 RFID Attendance System
### Sistem Absensi Mahasiswa Berbasis RFID — ESP32 + PHP + MySQL + Google Sheets

---

## 🗂️ Struktur Folder

```
rfid-absensi/
├── dashboard/               ← Semua file PHP dashboard
│   ├── config.php           ← Konfigurasi database & fungsi global
│   ├── login.php            ← Halaman login admin
│   ├── logout.php
│   ├── index.php            ← Dashboard utama (statistik + grafik)
│   ├── mahasiswa.php        ← CRUD data mahasiswa
│   ├── registrasi.php       ← Registrasi kartu RFID
│   ├── absensi.php          ← Absensi hari ini (live)
│   ├── riwayat.php          ← Riwayat absensi + filter
│   ├── laporan.php          ← Rekap bulanan + export + Google Sheets
│   ├── pengaturan.php       ← Pengaturan sistem
│   ├── layout/
│   │   ├── sidebar.php      ← Layout sidebar + header
│   │   └── footer.php       ← Layout footer
│   ├── assets/
│   │   ├── css/main.css     ← Stylesheet utama
│   │   └── js/main.js       ← JavaScript utama
│   └── api/
│       ├── absensi.php          ← 🔌 Endpoint ESP32 scan absensi
│       ├── set_pending_uid.php  ← 🔌 Endpoint ESP32 mode registrasi
│       ├── get_pending_uid.php  ← Polling UID dari dashboard
│       ├── clear_pending.php    ← Clear pending UID
│       ├── check_uid.php        ← Cek UID terdaftar
│       ├── registrasi.php       ← Simpan mahasiswa baru
│       ├── scan_log.php         ← Log scan
│       ├── absensi_hari_ini.php ← Live refresh tabel absensi
│       ├── export.php           ← Export Excel/PDF
│       └── sync_sheets.php      ← Sinkronisasi Google Sheets
├── database/
│   └── rfid_absensi.sql     ← Schema + data contoh
├── esp32/
│   ├── rfid_attendance.ino  ← Sketch Arduino ESP32
│   └── WIRING.txt           ← Panduan wiring hardware
└── docs/
    ├── README.md            ← File ini
    └── GOOGLE_SHEETS_SETUP.md ← Panduan integrasi Google Sheets
```

---

## ⚡ Cara Menjalankan Sistem

### Prasyarat
- **PHP** ≥ 7.4 dengan ekstensi: `pdo_mysql`, `json`, `openssl`, `curl`
- **MySQL** ≥ 5.7 atau **MariaDB** ≥ 10.3
- **Web Server**: Apache (XAMPP/LAMPP) atau Nginx
- **ESP32** + MFRC522 + LCD I2C + Buzzer

---

### 🖥️ Step 1 — Setup Database

```sql
-- Di phpMyAdmin atau MySQL CLI:
mysql -u root -p < rfid-absensi/database/rfid_absensi.sql
```

Atau buka file `database/rfid_absensi.sql` di phpMyAdmin → Import.

---

### ⚙️ Step 2 — Konfigurasi Database

Edit file `dashboard/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // user MySQL Anda
define('DB_PASS', '');           // password MySQL Anda
define('DB_NAME', 'rfid_absensi');
```

---

### 📁 Step 3 — Deploy ke Web Server

**XAMPP (Windows/Mac):**
```
Salin folder rfid-absensi/ ke C:\xampp\htdocs\
Akses: http://localhost/rfid-absensi/dashboard/login.php
```

**LAMPP (Linux):**
```
sudo cp -r rfid-absensi/ /var/www/html/
Akses: http://localhost/rfid-absensi/dashboard/login.php
```

**VPS/Hosting:**
```
Upload via FTP ke public_html/rfid-absensi/
Akses: https://domain.anda/rfid-absensi/dashboard/login.php
```

---

### 🔑 Step 4 — Login Dashboard

```
URL      : cc
Username : admin
Password : admin123
```

**⚠️ Segera ganti password di menu Pengaturan!**

---

### 📡 Step 5 — Upload Firmware ESP32

1. Buka `esp32/rfid_attendance.ino` di Arduino IDE
2. Edit konfigurasi WiFi dan server:

```cpp
const char* WIFI_SSID     = "Redmi";
const char* WIFI_PASSWORD = "09876543";
const char* SERVER_BASE   = "http://192.168.152.6/rfid-absensi/dashboard";
```

3. Install library yang dibutuhkan (Tools → Manage Libraries):
   - `MFRC522` by GithubCommunity
   - `LiquidCrystal_I2C` by Frank de Brabander
   - `ArduinoJson` by Benoit Blanchon (v7)

4. Pilih Board: `ESP32 Dev Module`
5. Upload sketch

---

### 📋 Step 6 — Registrasi Mahasiswa Pertama

**Cara 1 — Manual di Dashboard:**
1. Buka **Data Mahasiswa** → **+ Tambah Mahasiswa**
2. Isi UID, Nama, NIM, Kelas
3. Simpan

**Cara 2 — Scan Kartu (Direkomendasikan):**
1. Pastikan ESP32 sudah terhubung ke server yang sama
2. Buka **Registrasi Kartu** di dashboard
3. Klik **📡 Scan Kartu** (dashboard mengaktifkan mode registrasi)
4. Tempelkan kartu ke reader ESP32
5. UID otomatis muncul di dashboard
6. Isi Nama, NIM, Kelas → **Simpan**

---

### ✅ Step 7 — Test Absensi

1. ESP32 dalam mode ABSENSI (default)
2. Tempelkan kartu terdaftar
3. Buzzer berbunyi 2 kali, LCD tampilkan nama + jam
4. Cek di dashboard **Absensi Hari Ini**

---

## 🔌 API Endpoints (untuk ESP32)

| Endpoint | Method | Fungsi |
|----------|--------|--------|
| `/api/absensi.php` | POST | Scan absensi (body: `{"uid":"A1B2C3"}`) |
| `/api/set_pending_uid.php` | POST | Mode registrasi (body: `{"uid":"A1B2C3"}`) |

**Response JSON absensi:**
```json
{
  "status": "success",      // success | already | unknown | inactive | error
  "pesan": "Hadir! Selamat datang.",
  "nama": "Budi Santoso",
  "nim": "2021001001",
  "kelas": "TI-A",
  "jam_masuk": "07:45:32",
  "status_absen": "hadir"   // hadir | terlambat
}
```

---

## 🔧 Pengaturan Sistem

Akses **Dashboard → Pengaturan** untuk mengatur:
- **Jam terlambat**: Default 08:00 (scan setelah jam ini = terlambat)
- **Nama institusi / sistem**
- **Google Sheets ID** (untuk sinkronisasi laporan)

---

## 📊 Fitur Google Sheets

Lihat panduan lengkap di: `docs/GOOGLE_SHEETS_SETUP.md`

Alur singkat:
1. Aktifkan Google Sheets API di Google Cloud Console
2. Buat Service Account → download `google_credentials.json`
3. Letakkan di `dashboard/api/google_credentials.json`
4. Share spreadsheet ke email service account
5. Isi Sheet ID di Pengaturan
6. Dashboard → Laporan → Sync ke Google Sheets ✅

---

## 🛡️ Keamanan Produksi

Untuk deployment ke server publik, tambahkan `.htaccess`:

```apache
# dashboard/.htaccess — Wajib login untuk semua halaman
<Files "*.php">
    # Tidak diperlukan karena sudah ada session check di setiap file
</Files>

# dashboard/api/.htaccess — Lindungi credentials
<Files "google_credentials.json">
    Order allow,deny
    Deny from all
</Files>
```

Tambahkan juga:
- Ganti password admin default
- Gunakan HTTPS di server
- Batasi akses API dengan API Key jika diekspos ke internet

---

## 🐞 Troubleshooting

| Masalah | Solusi |
|---------|--------|
| LCD tidak muncul | Scan alamat I2C, coba `0x3F` |
| ESP32 tidak bisa POST ke server | Pastikan IP server benar, cek firewall |
| UID tidak terbaca | Pegang kartu lebih dekat ke reader |
| Dashboard error 500 | Cek `config.php`, pastikan DB sudah diimport |
| Login gagal | Import ulang `rfid_absensi.sql` |
| Google Sheets error | Ikuti panduan di `GOOGLE_SHEETS_SETUP.md` |

---

## 📝 Lisensi

Proyek ini bersifat open-source untuk keperluan pendidikan dan dapat dikembangkan lebih lanjut sesuai kebutuhan institusi Anda.
