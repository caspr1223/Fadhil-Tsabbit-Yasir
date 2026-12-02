<?php
$id = (int)($_GET['id'] ?? 0);
$stmt = mysqli_prepare(
    $conn,
    "SELECT a.*, uk.nama_unit, uk.kode_folder, j.kode_klasifikasi, j.jenis_arsip, j.nasib_akhir
     FROM arsip a
     JOIN unit_kerja uk ON a.unit_kerja_id = uk.id
     JOIN klasifikasi_jra j ON a.jra_id = j.id
     WHERE a.id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$arsip = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$arsip || !bisa_akses_unit((int)$arsip['unit_kerja_id'])) {
    echo "<div class='alert alert-danger'>Arsip tidak ditemukan atau akses ditolak oleh kebijakan RBAC.</div>";
    return;
}

catat_audit($conn, 'VIEW', 'arsip', (string)$id, "Melihat detail arsip {$arsip['nomor_naskah']}");

$stmtV = mysqli_prepare(
    $conn,
    "SELECT v.*, u.nama_lengkap AS pengunggah
     FROM arsip_versi v
     JOIN users u ON v.uploaded_by = u.id
     WHERE v.arsip_id = ?
     ORDER BY v.nomor_versi DESC"
);
mysqli_stmt_bind_param($stmtV, "i", $id);
mysqli_stmt_execute($stmtV);
$versiList = mysqli_fetch_all(mysqli_stmt_get_result($stmtV), MYSQLI_ASSOC);
mysqli_stmt_close($stmtV);
?>
<h2>Detail Arsip & Riwayat Versi (Document Versioning)</h2>
<div class="card">
    <p><strong>Nomor Naskah:</strong> <?= e($arsip['nomor_naskah']) ?></p>
    <p><strong>Judul / Perihal:</strong> <?= e($arsip['judul_dokumen']) ?></p>
    <p><strong>Unit Kerja:</strong> <?= e($arsip['nama_unit']) ?> (Folder: <code>storage/units/<?= e($arsip['kode_folder']) ?>/</code>)</p>
    <p><strong>Klasifikasi / JRA:</strong> <?= e($arsip['kode_klasifikasi'] . ' - ' . $arsip['jenis_arsip']) ?> | Status: <strong><?= e(strtoupper(str_replace('_', ' ', $arsip['status_retensi']))) ?></strong></p>
    <p><strong>Jadwal Retensi:</strong> Inaktif mulai <strong><?= e($arsip['tanggal_inaktif']) ?></strong> • Jatuh Tempo Akhir <strong><?= e($arsip['tanggal_jatuh_tempo_akhir']) ?></strong> (<?= e(strtoupper($arsip['nasib_akhir'])) ?>)</p>

    <?php if (bisa_kelola_arsip((int)$arsip['unit_kerja_id'])): ?>
        <a href="main.php?page=arsip_revisi&id=<?= (int)$arsip['id'] ?>" class="btn btn-primary">+ Unggah Revisi Baru (v<?= (int)$arsip['versi_terakhir'] + 1 ?>)</a>
    <?php endif; ?>
    <a href="main.php?page=arsip_verifikasi&arsip_id=<?= (int)$arsip['id'] ?>" class="btn btn-secondary">Cek Integritas SHA-256</a>
</div>

<div class="card">
    <h3>Riwayat Versi Dokumen</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Versi</th>
                <th>Nama File</th>
                <th>SHA-256 Checksum</th>
                <th>Catatan Revisi</th>
                <th>Pengunggah</th>
                <th>Unduh</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($versiList as $v): ?>
                <tr>
                    <td><strong>v<?= (int)$v['nomor_versi'] ?></strong></td>
                    <td><?= e($v['nama_file_asli']) ?></td>
                    <td><code class="hash-code"><?= e($v['sha256_hash']) ?></code></td>
                    <td><?= e($v['catatan_revisi']) ?></td>
                    <td><?= e($v['pengunggah']) ?><br><small><?= e($v['uploaded_at']) ?></small></td>
                    <td><a href="pages/download.php?versi_id=<?= (int)$v['id'] ?>" class="btn btn-sm">Unduh</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
