<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/jra_engine.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header("Location: ../index.php?error=1");
    exit;
}

$sql = "SELECT u.id, u.nama_lengkap, u.username, u.password_hash, u.role, u.unit_kerja_id, u.is_active,
               uk.nama_unit, uk.kode_folder
        FROM users u
        LEFT JOIN unit_kerja uk ON u.unit_kerja_id = uk.id
        WHERE u.username = ?
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    die("Query login gagal disiapkan: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if ($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
    session_regenerate_id(true);
    $_SESSION['user_id']      = (int)$user['id'];
    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
    $_SESSION['username']     = $user['username'];
    $_SESSION['role']         = $user['role'];
    $_SESSION['unit_kerja_id']= $user['unit_kerja_id'] ? (int)$user['unit_kerja_id'] : null;
    $_SESSION['nama_unit']    = $user['nama_unit'] ?? 'Lintas Unit / Pusat';
    $_SESSION['kode_folder']  = $user['kode_folder'] ?? 'persuratan';

    if (function_exists('jalankan_rule_based_jra')) {
        jalankan_rule_based_jra($conn);
    }
    if (function_exists('catat_audit')) {
        catat_audit($conn, 'LOGIN', 'session', (string)$user['id'], "Pengguna {$user['username']} ({$user['role']}) berhasil login");
    }

    header("Location: ../main.php?page=dashboard");
    exit;
}

if (function_exists('catat_audit')) {
    catat_audit($conn, 'LOGIN', 'session', null, "Gagal login untuk username: {$username}");
}

header("Location: ../index.php?error=1");
exit;