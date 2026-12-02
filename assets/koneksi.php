<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "erms_bpmp";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function get_client_ip(): string {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function catat_audit(mysqli $conn, string $aksi, string $targetTipe, ?string $targetId, string $keterangan): void {
    $userId   = $_SESSION['user_id'] ?? null;
    $username = $_SESSION['username'] ?? 'guest';
    $role     = $_SESSION['role'] ?? 'guest';
    $ip       = get_client_ip();

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO audit_logs (user_id, username, role_name, aksi, target_tipe, target_id, keterangan, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "isssssss", $userId, $username, $role, $aksi, $targetTipe, $targetId, $keterangan, $ip);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

function bisa_akses_unit(int $targetUnitId): bool {
    $role = $_SESSION['role'] ?? '';
    if (in_array($role, ['admin_sistem', 'arsiparis', 'pimpinan'], true)) {
        return true;
    }
    if ($role === 'operator_unit') {
        return (int)($_SESSION['unit_kerja_id'] ?? 0) === $targetUnitId;
    }
    return false;
}

function bisa_kelola_arsip(?int $targetUnitId = null): bool {
    $role = $_SESSION['role'] ?? '';
    if (in_array($role, ['admin_sistem', 'arsiparis'], true)) {
        return true;
    }
    if ($role === 'operator_unit' && $targetUnitId !== null) {
        return (int)($_SESSION['unit_kerja_id'] ?? 0) === $targetUnitId;
    }
    return false;
}

function hitung_retensi_jra(string $tanggalDokumen, int $aktifTahun, int $inaktifTahun): array {
    $tglDoc = new DateTime($tanggalDokumen);
    $tglInaktif = (clone $tglDoc)->modify("+{$aktifTahun} years");
    $totalTahun = $aktifTahun + $inaktifTahun;
    $tglAkhir = (clone $tglDoc)->modify("+{$totalTahun} years");

    return [
        'tanggal_inaktif' => $tglInaktif->format('Y-m-d'),
        'tanggal_jatuh_tempo_akhir' => $tglAkhir->format('Y-m-d'),
    ];
}