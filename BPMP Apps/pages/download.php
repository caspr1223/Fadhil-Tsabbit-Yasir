<?php
require_once __DIR__ . '/../assets/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit("Akses ditolak.");
}

$versiId = (int)($_GET['versi_id'] ?? 0);
$stmt = mysqli_prepare(
    $conn,
    "SELECT v.*, a.nomor_naskah, a.unit_kerja_id
     FROM arsip_versi v
     JOIN arsip a ON v.arsip_id = a.id
     WHERE v.id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $versiId);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data || !bisa_akses_unit((int)$data['unit_kerja_id'])) {
    http_response_code(403);
    exit("Tidak memiliki izin mengunduh berkas ini.");
}

$fullPath = realpath(__DIR__ . "/../" . $data['path_file']);
$storageRoot = realpath(__DIR__ . "/../storage/units/");

if (!$fullPath || !$storageRoot || !str_starts_with($fullPath, $storageRoot) || !file_exists($fullPath)) {
    http_response_code(404);
    exit("Berkas tidak ditemukan.");
}

catat_audit($conn, 'DOWNLOAD', 'arsip_versi', (string)$versiId, "Mengunduh {$data['nama_file_asli']} (Arsip: {$data['nomor_naskah']} v{$data['nomor_versi']})");

header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($data['nama_file_asli']) . '"');
header('Content-Length: ' . filesize($fullPath));
readfile($fullPath);
exit;
