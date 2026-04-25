-- ============================================================
-- Database: rfid_absensi
-- Sistem Absensi Mahasiswa Berbasis RFID
-- ============================================================

CREATE DATABASE IF NOT EXISTS rfid_absensi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rfid_absensi;

-- ---------------------------------------------------------------
-- Tabel: admin
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,   -- bcrypt hash
    nama VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Insert admin default: admin / admin123
INSERT INTO admin (username, password, nama) VALUES
('admin', '$2y$10$Q1qX8jfWIHso4l0b7LzYuevwINQyUa52c1Fm2XEVZR00B19MaL8wC', 'Administrator');

-- ---------------------------------------------------------------
-- Tabel: mahasiswa
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS mahasiswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uid VARCHAR(50) NOT NULL UNIQUE,   -- UID kartu RFID
    nama VARCHAR(100) NOT NULL,
    nim VARCHAR(20) NOT NULL UNIQUE,
    kelas VARCHAR(30) NOT NULL,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    foto VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Tabel: absensi
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS absensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mahasiswa_id INT NOT NULL,
    tanggal DATE NOT NULL,
    jam_masuk TIME NOT NULL,
    status ENUM('hadir', 'terlambat', 'izin', 'alpha') DEFAULT 'hadir',
    keterangan VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
    UNIQUE KEY unique_absensi (mahasiswa_id, tanggal)   -- satu scan per hari
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Tabel: scan_log (log semua scan termasuk yang tidak dikenal)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS scan_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uid VARCHAR(50) NOT NULL,
    mahasiswa_id INT DEFAULT NULL,
    status ENUM('success', 'already', 'unknown', 'inactive') NOT NULL,
    pesan VARCHAR(255),
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Tabel: pengaturan
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pengaturan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kunci VARCHAR(100) NOT NULL UNIQUE,
    nilai TEXT,
    keterangan VARCHAR(255)
) ENGINE=InnoDB;

INSERT INTO pengaturan (kunci, nilai, keterangan) VALUES
('jam_terlambat', '08:00:00', 'Batas jam masuk, lewat dari ini status = terlambat'),
('nama_institusi', 'Universitas Contoh', 'Nama institusi / universitas'),
('nama_sistem', 'RFID Attendance System', 'Nama sistem absensi'),
('google_sheet_id', '', 'ID Google Spreadsheet untuk sinkronisasi'),
('google_sheet_tab', 'Absensi', 'Nama tab/sheet di Google Sheets');

-- ---------------------------------------------------------------
-- Tabel: pending_uid (untuk fitur scan registrasi dari ESP32)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pending_uid (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uid VARCHAR(50) NOT NULL,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    diambil TINYINT(1) DEFAULT 0
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Sample data mahasiswa
-- ---------------------------------------------------------------
INSERT INTO mahasiswa (uid, nama, nim, kelas, status) VALUES
('A1B2C3D4', 'Budi Santoso', '2021001001', 'TI-A', 'aktif'),
('B2C3D4E5', 'Siti Rahayu', '2021001002', 'TI-A', 'aktif'),
('C3D4E5F6', 'Ahmad Fauzi', '2021001003', 'TI-B', 'aktif'),
('D4E5F6G7', 'Dewi Lestari', '2021001004', 'TI-B', 'aktif'),
('E5F6G7H8', 'Rizky Pratama', '2021001005', 'TI-C', 'aktif');
