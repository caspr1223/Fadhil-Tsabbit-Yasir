<?php
$id = (int)($_GET['id'] ?? 0);
$stmt = mysqli_prepare(
    $conn,
    "SELECT a.*, uk.kode_folder, uk.nama_unit
     FROM arsip a JOIN unit_kerja uk ON a.unit_kerja_id = uk.id WHERE a.id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$arsip = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$arsip || !bisa_kelola_arsip((int)$arsip['unit_kerja_id'])) {
    echo "<div class='alert alert-danger'>Akses ditolak untuk mengunggah revisi arsip ini.</div>";
    return;
}

$pesan = "";
$error = "";
$versiBaru = (int)$arsip['versi_terakhir'] + 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $catatanRevisi = trim($_POST['catatan_revisi'] ?? '');
    if ($catatanRevisi === '' || empty($_FILES['berkas_revisi']['name'])) {
        $error = "Catatan revisi dan berkas baru wajib diisi.";
    } else {
        $targetDir = __DIR__ . "/../storage/units/" . $arsip['kode_folder'] . "/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0775, true);

        $origName = basename($_FILES['berkas_revisi']['name']);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $safeName = "v{$versiBaru}_" . time() . "_" . bin2hex(random_bytes(4)) . ($ext ? ".{$ext}" : "");
        $fullPath = $targetDir . $safeName;
        $relPath  = "storage/units/" . $arsip['kode_folder'] . "/" . $safeName;

        if (move_uploaded_file($_FILES['berkas_revisi']['tmp_name'], $fullPath)) {
            $sha256 = hash_file('sha256', $fullPath);
            $size   = (int)filesize($fullPath);
            $uid    = (int)$_SESSION['user_id'];

            $stmtV = mysqli_prepare(
                $conn,
                "INSERT INTO arsip_versi (arsip_id, nomor_versi, nama_file_asli, path_file, ukuran_byte, sha256_hash, catatan_revisi, uploaded_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmtV, "iississi", $id, $versiBaru, $origName, $relPath, $size, $sha256, $catatanRevisi, $uid);
            mysqli_stmt_execute($stmtV);
            mysqli_stmt_close($stmtV);

            mysqli_query($conn, "UPDATE arsip SET versi_terakhir = {$versiBaru} WHERE id = {$id}");
            catat_audit($conn, 'UPDATE', 'arsip', (string)$id, "Unggah revisi v{$versiBaru} arsip {$arsip['nomor_naskah']} | SHA-256: {$sha256}");

            $pesan = "Revisi <strong>v{$versiBaru}</strong> berhasil ditambahkan! SHA-256: <code>{$sha256}</code>";
            $versiBaru++;
        } else {
            $error = "Gagal menyimpan berkas revisi.";
        }
    }
}
?>
<h2>Unggah Revisi Dokumen (v<?= $versiBaru ?>)</h2>
<p>Arsip: <strong><?= e($arsip['nomor_naskah'] . ' - ' . $arsip['judul_dokumen']) ?></strong></p>
<?php if ($pesan): ?><div class="alert alert-success"><?= $pesan ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="card">
    <div class="form-group">
        <label>Catatan Perubahan / Revisi (v<?= $versiBaru ?>)</label>
        <input type="text" name="catatan_revisi" required placeholder="Contoh: Perbaikan lampiran tanda tangan & nomor halaman">
    </div>
    <div class="form-group">
        <label>Berkas Revisi Baru</label>
        <input type="file" name="berkas_revisi" required>
    </div>
    <button type="submit" class="btn btn-primary">Simpan Versi v<?= $versiBaru ?></button>
    <a href="main.php?page=arsip_detail&id=<?= $id ?>" class="btn btn-secondary">Kembali ke Detail</a>
</form>
