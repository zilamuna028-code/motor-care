<?php
// layout/sidebar.php - Komponen sidebar untuk semua halaman dashboard
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$namaAdmin = $_SESSION['admin_nama'] ?? 'Admin';
$namaSistem = systemName('RFID System');
$namaInstitusi = institutionName('Attendance Manager');

$menus = [
    ['id' => 'index',      'icon' => '📊', 'label' => 'Dashboard'],
    ['id' => 'mahasiswa',  'icon' => '👥', 'label' => 'Data Mahasiswa'],
    ['id' => 'registrasi', 'icon' => '📡', 'label' => 'Registrasi Kartu'],
    ['id' => 'absensi',    'icon' => '✅', 'label' => 'Absensi Hari Ini'],
    ['id' => 'riwayat',    'icon' => '📋', 'label' => 'Riwayat Absensi'],
    ['id' => 'laporan',    'icon' => '📈', 'label' => 'Laporan'],
    ['id' => 'pengaturan', 'icon' => '⚙️', 'label' => 'Pengaturan'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?> - <?= htmlspecialchars($namaSistem) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/main.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>

<aside class="sidebar" id="sidebar">
  <div class="sidebar-header">
    <div class="brand-icon">📡</div>
    <div class="brand-text">
      <span class="brand-name"><?= htmlspecialchars($namaSistem) ?></span>
      <span class="brand-sub"><?= htmlspecialchars($namaInstitusi) ?></span>
    </div>
  </div>

  <nav class="sidebar-nav">
    <?php foreach ($menus as $menu): ?>
    <a href="<?= $menu['id'] ?>.php" class="nav-item <?= $currentPage === $menu['id'] ? 'active' : '' ?>">
      <span class="nav-icon"><?= $menu['icon'] ?></span>
      <span class="nav-label"><?= $menu['label'] ?></span>
    </a>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?= strtoupper(substr($namaAdmin, 0, 1)) ?></div>
      <div class="user-detail">
        <span class="user-name"><?= htmlspecialchars($namaAdmin) ?></span>
        <span class="user-role">Administrator</span>
      </div>
    </div>
    <a href="logout.php" class="logout-btn" title="Logout">🚪</a>
  </div>
</aside>

<div class="main-wrapper">
  <header class="topbar">
    <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
    <h1 class="page-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h1>
    <div class="topbar-right">
      <span class="live-time" id="liveTime"></span>
    </div>
  </header>

  <main class="content">
