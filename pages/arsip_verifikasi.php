<?php
$selectedArsipId = (int)($_GET['arsip_id'] ?? 0);
$hasilVerifikasi = null;

$qVersi = mysqli_query(
    $conn,
    "SELECT v.id, v.arsip_id, v.nomor_versi, v.nama_file_asli, v.path_file, v.sha256_hash, a.nomor_naskah, a.judul_dokumen, a.unit_kerja_id
     FROM arsip_versi v
     JOIN arsip a ON v.arsip_id = a.id
     ORDER BY a.id DESC, v.nomor_versi DESC"
);
$daftarVersi = [];
while ($row = mysqli_fetch_assoc($qVersi)) {
    if (bisa_akses_unit((int)$row['unit_kerja_id'])) {
        $daftarVersi[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $versiId = (int)($_POST['versi_id'] ?? 0);
    $target = null;
    foreach ($daftarVersi as $dv) {
        if ((int)$dv['id'] === $versiId) {
            $target = $dv;
            break;
        }
    }

    if ($target) {
        $fullPath = __DIR__ . "/../" . $target['path_file'];
        if (file_exists($fullPath)) {
            $computed = hash_file('sha256', $fullPath);
            $expected = $target['sha256_hash'];
            $isValid  = hash_equals($expected, $computed);
            $statusIntegritas = $isValid ? 'VALID' : 'TAMPERED';
        } else {
            $computed = 'FILE_MISSING';
            $expected = $target['sha256_hash'];
            $isValid  = false;
            $statusIntegritas = 'TAMPERED';
        }

        $uid = (int)$_SESSION['user_id'];
        $stmtH = mysqli_prepare(
            $conn,
            "INSERT INTO hash_logs (arsip_id, versi_id, expected_hash, computed_hash, status_integritas, checked_by)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmtH, "iisssi", $target['arsip_id'], $target['id'], $expected, $computed, $statusIntegritas, $uid);
        mysqli_stmt_execute($stmtH);
        mysqli_stmt_close($stmtH);

        catat_audit($conn, 'VERIFY_HASH', 'arsip_versi', (string)$target['id'], "Verifikasi integritas SHA-256 {$target['nomor_naskah']} v{$target['nomor_versi']}: {$statusIntegritas}");

        $hasilVerifikasi = [
            'dokumen' => $target['nomor_naskah'] . " - " . $target['judul_dokumen'] . " (v" . $target['nomor_versi'] . ")",
            'expected' => $expected,
            'computed' => $computed,
            'valid' => $isValid,
        ];
    }
}
?>
<h2>Verifikasi Integritas Dokumen (SHA-256 Tamper Check)</h2>
<p class="subtitle">Membandingkan hash SHA-256 tersimpan saat unggah dengan hash aktual berkas di repositori unit kerja.</p>

<?php if ($hasilVerifikasi): ?>
    <div class="alert <?= $hasilVerifikasi['valid'] ? 'alert-success' : 'alert-danger' ?>">
        <strong>Hasil Verifikasi (<?= e($hasilVerifikasi['dokumen']) ?>):</strong>
        <?= $hasilVerifikasi['valid'] ? 'VALID — Berkas utuh dan tidak termodifikasi.' : 'PERINGATAN TAMPERED — Hash tidak cocok atau berkas hilang!' ?><br>
        <small>Hash Tersimpan: <code><?= e($hasilVerifikasi['expected']) ?></code></small><br>
        <small>Hash Aktual: <code><?= e($hasilVerifikasi['computed']) ?></code></small>
    </div>
<?php endif; ?>

<form method="POST" class="card">
    <div class="form-group">
        <label>Pilih Arsip & Versi Dokumen</label>
        <select name="versi_id" required>
            <?php foreach ($daftarVersi as $dv): ?>
                <option value="<?= (int)$dv['id'] ?>" <?= ($selectedArsipId === (int)$dv['arsip_id']) ? 'selected' : '' ?>>
                    <?= e($dv['nomor_naskah'] . " | v" . $dv['nomor_versi'] . " | " . $dv['judul_dokumen'] . " (" . $dv['nama_file_asli'] . ")") ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-primary">Jalankan Verifikasi SHA-256</button>
</form>
