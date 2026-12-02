<?php
require_once __DIR__ . '/assets/koneksi.php';
if (isset($_SESSION['user_id'])) {
    header("Location: main.php?page=dashboard");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ERMS BPMP Provinsi Kalimantan Timur</title>
    <link rel="stylesheet" href="css/mystyle.css">
</head>
<body class="login-page">
    <div class="login-card">
        <div class="login-header">
            <span class="badge">ISO 15489 • RBAC • SHA-256 • JRA • IR (BM25/TF-IDF)</span>
            <h1>ERMS BPMP Kaltim</h1>
            <p>Sistem Informasi Pengarsipan Digital Terpusat<br>Balai Penjaminan Mutu Pendidikan Prov. Kalimantan Timur</p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger">Username atau password salah, atau akun nonaktif.</div>
        <?php elseif (isset($_GET['logout'])): ?>
            <div class="alert alert-success">Anda telah keluar dari sistem.</div>
        <?php endif; ?>

        <form action="assets/ceklogin.php" method="POST">
            <div class="form-group">
                <label for="username">Username / NIP</label>
                <input type="text" id="username" name="username" required placeholder="Contoh: arsiparis atau op_keuangan">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Masukkan password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Masuk ke Sistem</button>
        </form>

        <div class="login-hint">
            <small>Akun uji: <code>admin</code>, <code>arsiparis</code>, <code>op_persuratan</code>, <code>op_keuangan</code>, <code>pimpinan</code> (Password: <code>Admin@123</code>)</small>
        </div>
    </div>
</body>
</html>
