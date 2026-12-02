<?php
require_once __DIR__ . '/assets/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$role = $_SESSION['role'];
$page = $_GET['page'] ?? 'dashboard';

$allowedPages = [
    'dashboard'        => 'pages/dashboard.php',
    'arsip_list'       => 'pages/arsip_list.php',
    'arsip_input'      => 'pages/arsip_input.php',
    'arsip_detail'     => 'pages/arsip_detail.php',
    'arsip_revisi'     => 'pages/arsip_revisi.php',
    'arsip_verifikasi' => 'pages/arsip_verifikasi.php',
    'jra_monitor'      => 'pages/jra_monitor.php',
    'master_unit'      => 'pages/master_unit.php',
    'master_jra'       => 'pages/master_jra.php',
    'master_user'      => 'pages/master_user.php',
    'audit_trail'      => 'pages/audit_trail.php',
    'laporan'          => 'pages/laporan.php',
];

if (!array_key_exists($page, $allowedPages)) {
    $page = 'dashboard';
}

$restrictedToAdminArsiparis = ['master_unit', 'master_jra', 'master_user', 'audit_trail'];
if (in_array($page, $restrictedToAdminArsiparis, true) && !in_array($role, ['admin_sistem', 'arsiparis'], true)) {
    $page = 'dashboard';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERMS BPMP Kaltim - <?= e(ucfirst(str_replace('_', ' ', $page))) ?></title>
    <link rel="stylesheet" href="css/mystyle.css">
</head>
<body>
<div class="app-wrapper">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <h2>ERMS BPMP</h2>
            <small>Prov. Kalimantan Timur</small>
        </div>
        <div class="user-box">
            <strong><?= e($_SESSION['nama_lengkap']) ?></strong>
            <span class="role-pill"><?= e(strtoupper(str_replace('_', ' ', $role))) ?></span>
            <small><?= e($_SESSION['nama_unit']) ?></small>
        </div>
        <nav class="nav-menu">
            <a href="main.php?page=dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>">Dashboard Monitoring</a>
            <a href="main.php?page=arsip_list" class="<?= in_array($page, ['arsip_list', 'arsip_detail', 'arsip_revisi']) ? 'active' : '' ?>">Pencarian Cerdas</a>
            <?php if (in_array($role, ['admin_sistem', 'arsiparis', 'operator_unit'], true)): ?>
                <a href="main.php?page=arsip_input" class="<?= $page === 'arsip_input' ? 'active' : '' ?>">Input Arsip & Metadata</a>
            <?php endif; ?>
            <a href="main.php?page=arsip_verifikasi" class="<?= $page === 'arsip_verifikasi' ? 'active' : '' ?>">Verifikasi Berbasis SHA-256</a>
            <a href="main.php?page=jra_monitor" class="<?= $page === 'jra_monitor' ? 'active' : '' ?>">Rule-Based JRA Monitor</a>
            <a href="main.php?page=laporan" class="<?= $page === 'laporan' ? 'active' : '' ?>">Pelaporan & Ekspor</a>

            <?php if (in_array($role, ['admin_sistem', 'arsiparis'], true)): ?>
                <div class="nav-section">Master Data & Kepatuhan</div>
                <a href="main.php?page=master_unit" class="<?= $page === 'master_unit' ? 'active' : '' ?>">Unit Kerja</a>
                <a href="main.php?page=master_jra" class="<?= $page === 'master_jra' ? 'active' : '' ?>">Klasifikasi & Kode JRA</a>
                <a href="main.php?page=master_user" class="<?= $page === 'master_user' ? 'active' : '' ?>">Pengguna & RBAC</a>
                <a href="main.php?page=audit_trail" class="<?= $page === 'audit_trail' ? 'active' : '' ?>">Immutable Audit Trail</a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            <a href="assets/logout.php" class="btn btn-danger btn-block">Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>Perancangan Aplikasi Berbasis Website Arsiparis Digital (Tim POLNES)</div>
            <div>Tanggal Sistem: <strong><?= date('d M Y') ?></strong></div>
        </header>
        <section class="content-body">
            <?php include $allowedPages[$page]; ?>
        </section>
    </main>
</div>
<script src="js/app.js"></script>
</body>
</html>
