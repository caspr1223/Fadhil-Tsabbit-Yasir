<?php
require_once __DIR__ . '/../assets/jra_engine.php';

if (!in_array($role, ['admin_sistem', 'arsiparis', 'operator_unit'], true)) {
    echo "<div class='alert alert-danger'>Anda tidak memiliki hak akses untuk menginput arsip.</div>";
    return;
}

$pesan = "";
$error = "";

if ($role === 'operator_unit') {
    $qUnits = mysqli_query($conn, "SELECT * FROM unit_kerja WHERE id = " . (int)$_SESSION['unit_kerja_id']);
} else {
    $qUnits = mysqli_query($conn, "SELECT * FROM unit_kerja ORDER BY id ASC");
}
$units = mysqli_fetch_all($qUnits, MYSQLI_ASSOC);

$qJra = mysqli_query($conn, "SELECT * FROM klasifikasi_jra ORDER BY kode_klasifikasi ASC");
$jraList = mysqli_fetch_all($qJra, MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomorNaskah = trim($_POST['nomor_naskah'] ?? '');
    $judulDokumen = trim($_POST['judul_dokumen'] ?? '');
    $tanggalDokumen = $_POST['tanggal_dokumen'] ?? date('Y-m-d');
    $unitId = (int)($_POST['unit_kerja_id'] ?? 0);
    $jraId = (int)($_POST['jra_id'] ?? 0);
    $tingkat = $_POST['tingkat_perkembangan'] ?? 'Asli';
    $jumlahLembar = max(1, (int)($_POST['jumlah_lembar'] ?? 1));
    $catatan = trim($_POST['catatan_metadata'] ?? '');

    if (!bisa_kelola_arsip($unitId)) {
        $error = "Pelanggaran RBAC: Anda tidak berwenang mengunggah arsip ke unit kerja tersebut.";
    } elseif ($nomorNaskah === '' || $judulDokumen === '' || empty($_FILES['berkas']['name'])) {
        $error = "Nomor naskah, judul dokumen, dan berkas digital wajib diisi.";
    } elseif ($_FILES['berkas']['error'] !== UPLOAD_ERR_OK) {
        $error = "Gagal mengunggah berkas (kode error: {$_FILES['berkas']['error']}).";
    } else {
        $stmtU = mysqli_prepare($conn, "SELECT kode_folder, nama_unit FROM unit_kerja WHERE id = ?");
        mysqli_stmt_bind_param($stmtU, "i", $unitId);
        mysqli_stmt_execute($stmtU);
        $unitData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtU));
        mysqli_stmt_close($stmtU);

        $stmtJ = mysqli_prepare($conn, "SELECT retensi_aktif_tahun, retensi_inaktif_tahun, nasib_akhir FROM klasifikasi_jra WHERE id = ?");
        mysqli_stmt_bind_param($stmtJ, "i", $jraId);
        mysqli_stmt_execute($stmtJ);
        $jraData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtJ));
        mysqli_stmt_close($stmtJ);

        if (!$unitData || !$jraData) {
            $error = "Data unit kerja atau kode JRA tidak valid.";
        } else {
            $eval = evaluasi_status_jra($tanggalDokumen, (int)$jraData['retensi_aktif_tahun'], (int)$jraData['retensi_inaktif_tahun'], $jraData['nasib_akhir']);
            
            $targetDir = __DIR__ . "/../storage/units/" . $unitData['kode_folder'] . "/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0775, true);
            }

            $origName = basename($_FILES['berkas']['name']);
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $safeName = "v1_" . time() . "_" . bin2hex(random_bytes(4)) . ($ext ? ".{$ext}" : "");
            $fullPath = $targetDir . $safeName;
            $relPath  = "storage/units/" . $unitData['kode_folder'] . "/" . $safeName;

            if (move_uploaded_file($_FILES['berkas']['tmp_name'], $fullPath)) {
                $sha256 = hash_file('sha256', $fullPath);
                $size   = (int)filesize($fullPath);
                $uid    = (int)$_SESSION['user_id'];
                $statusBaru = $eval['status_inferensi'];

                $stmtA = mysqli_prepare(
                    $conn,
                    "INSERT INTO arsip (nomor_naskah, judul_dokumen, tanggal_dokumen, unit_kerja_id, jra_id, tingkat_perkembangan, jumlah_lembar, catatan_metadata, tanggal_inaktif, tanggal_jatuh_tempo_akhir, status_retensi, versi_terakhir, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)"
                );
                mysqli_stmt_bind_param(
                    $stmtA,
                    "sssiisissssi",
                    $nomorNaskah,
                    $judulDokumen,
                    $tanggalDokumen,
                    $unitId,
                    $jraId,
                    $tingkat,
                    $jumlahLembar,
                    $catatan,
                    $eval['tanggal_inaktif'],
                    $eval['tanggal_jatuh_tempo'],
                    $statusBaru,
                    $uid
                );
                mysqli_stmt_execute($stmtA);
                $arsipId = (int)mysqli_insert_id($conn);
                mysqli_stmt_close($stmtA);

                $stmtV = mysqli_prepare(
                    $conn,
                    "INSERT INTO arsip_versi (arsip_id, nomor_versi, nama_file_asli, path_file, ukuran_byte, sha256_hash, catatan_revisi, uploaded_by)
                     VALUES (?, 1, ?, ?, ?, ?, 'Versi awal (v1)', ?)"
                );
                mysqli_stmt_bind_param($stmtV, "issisi", $arsipId, $origName, $relPath, $size, $sha256, $uid);
                mysqli_stmt_execute($stmtV);
                mysqli_stmt_close($stmtV);

                catat_audit($conn, 'UPLOAD', 'arsip', (string)$arsipId, "Unggah arsip {$nomorNaskah} ke unit {$unitData['nama_unit']} | SHA-256: {$sha256}");

                $pesan = "Arsip berhasil disimpan! Status Inferensi Rule JRA: <strong>" . strtoupper($statusBaru) . "</strong> | SHA-256: <code>{$sha256}</code>";
            } else {
                $error = "Gagal memindahkan berkas ke folder unit kerja.";
            }
        }
    }
}
?>
<h2>Input Metadata & Unggah Berkas Arsip</h2>
<?php if ($pesan): ?><div class="alert alert-success"><?= $pesan ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="card form-grid">
    <div class="form-group">
        <label>Nomor Naskah / Surat</label>
        <input type="text" name="nomor_naskah" required placeholder="Contoh: 0974/B/C6.24/PP.02.01/2026">
    </div>
    <div class="form-group">
        <label>Tanggal Dokumen</label>
        <input type="date" name="tanggal_dokumen" value="<?= date('Y-m-d') ?>" required>
    </div>
    <div class="form-group full-width">
        <label>Perihal / Judul Dokumen</label>
        <input type="text" name="judul_dokumen" required placeholder="Contoh: SK Kegiatan Benchmarking Program Prioritas">
    </div>
    <div class="form-group">
        <label>Unit Kerja Pencipta</label>
        <select name="unit_kerja_id" required>
            <?php foreach ($units as $u): ?>
                <option value="<?= (int)$u['id'] ?>" <?= ((int)($_SESSION['unit_kerja_id'] ?? 0) === (int)$u['id']) ? 'selected' : '' ?>>
                    <?= e($u['kode_unit'] . ' - ' . $u['nama_unit']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Kode Klasifikasi & Jadwal Retensi (JRA)</label>
        <select name="jra_id" required>
            <?php foreach ($jraList as $j): ?>
                <option value="<?= (int)$j['id'] ?>">
                    <?= e($j['kode_klasifikasi'] . ' - ' . $j['jenis_arsip'] . " (Aktif {$j['retensi_aktif_tahun']}th / Inaktif {$j['retensi_inaktif_tahun']}th / " . strtoupper($j['nasib_akhir']) . ")") ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Tingkat Perkembangan</label>
        <select name="tingkat_perkembangan">
            <option value="Asli">Asli</option>
            <option value="Salinan">Salinan</option>
            <option value="Tembusan">Tembusan</option>
            <option value="Fotokopi">Fotokopi</option>
        </select>
    </div>
    <div class="form-group">
        <label>Jumlah Lembar</label>
        <input type="number" name="jumlah_lembar" min="1" value="1" required>
    </div>
    <div class="form-group full-width">
        <label>Berkas Digital (PDF, DOCX, XLSX, JPG, PNG)</label>
        <input type="file" name="berkas" required>
    </div>
    <div class="form-group full-width">
        <label>Catatan / Keterangan Metadata</label>
        <textarea name="catatan_metadata" rows="2" placeholder="Ringkasan isi atau kata kunci tambahan untuk pencarian..."></textarea>
    </div>
    <div class="form-group full-width">
        <button type="submit" class="btn btn-primary">Simpan Arsip & Generate SHA-256</button>
    </div>
</form>
