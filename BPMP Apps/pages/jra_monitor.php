<?php
require_once __DIR__ . '/../assets/jra_engine.php';

$pesan = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksiPost = $_POST['aksi_jra'] ?? '';
    if ($aksiPost === 'jalankan_rule') {
        $resSync = jalankan_rule_based_jra($conn);
        $pesan = "Rule-Based Reasoning Engine berhasil dieksekusi. Total status arsip diperbarui: <strong>{$resSync['total_diperbarui']}</strong>.";
    } elseif ($aksiPost === 'musnahkan' && in_array($role, ['admin_sistem', 'arsiparis'], true)) {
        $arsipId = (int)($_POST['arsip_id'] ?? 0);
        $stmtM = mysqli_prepare($conn, "UPDATE arsip SET status_retensi = 'dimusnahkan' WHERE id = ? AND status_retensi = 'siap_musnah'");
        mysqli_stmt_bind_param($stmtM, "i", $arsipId);
        mysqli_stmt_execute($stmtM);
        if (mysqli_stmt_affected_rows($stmtM) > 0) {
            catat_audit($conn, 'MUSNAHKAN', 'arsip', (string)$arsipId, "Menetapkan status DIMUSNAHKAN berdasarkan persetujuan usul musnah JRA");
            $pesan = "Arsip ID #{$arsipId} telah diperbarui menjadi <strong>DIMUSNAHKAN</strong> dan dicatat dalam audit trail.";
        }
        mysqli_stmt_close($stmtM);
    }
}

$qJraArsip = mysqli_query(
    $conn,
    "SELECT a.*, uk.nama_unit, j.kode_klasifikasi, j.jenis_arsip, j.nasib_akhir
     FROM arsip a
     JOIN unit_kerja uk ON a.unit_kerja_id = uk.id
     JOIN klasifikasi_jra j ON a.jra_id = j.id
     WHERE a.status_retensi != 'dimusnahkan'
     ORDER BY a.tanggal_jatuh_tempo_akhir ASC"
);
?>
<h2>Pemantauan Jadwal Retensi Arsip (Rule-Based System)</h2>
<p class="subtitle">Evaluasi Otomatis Siklus Hidup Arsip Berdasarkan Permendikbudristek No. 20 Tahun 2022 (Tsabbit et al.)</p>

<?php if ($pesan): ?><div class="alert alert-success"><?= $pesan ?></div><?php endif; ?>

<form method="POST" class="card">
    <input type="hidden" name="aksi_jra" value="jalankan_rule">
    <button type="submit" class="btn btn-primary">Jalankan Rule-Based Reasoning Engine (Pembaruan Status Otomatis)</button>
</form>

<div class="card">
    <h3>Status Masa Retensi Arsip 12 Unit Kerja</h3>
    <table class="table">
        <thead>
            <tr>
                <th>No. Naskah</th>
                <th>Judul Dokumen</th>
                <th>Unit Kerja</th>
                <th>Batas Inaktif</th>
                <th>Jatuh Tempo Akhir</th>
                <th>Ketentuan Akhir</th>
                <th>Status Inferensi</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($a = mysqli_fetch_assoc($qJraArsip)): ?>
                <?php if (!bisa_akses_unit((int)$a['unit_kerja_id'])) continue; ?>
                <tr>
                    <td><?= e($a['nomor_naskah']) ?></td>
                    <td><?= e($a['judul_dokumen']) ?></td>
                    <td><?= e($a['nama_unit']) ?></td>
                    <td><?= e($a['tanggal_inaktif']) ?></td>
                    <td><?= e($a['tanggal_jatuh_tempo_akhir']) ?></td>
                    <td><strong><?= e(strtoupper($a['nasib_akhir'])) ?></strong></td>
                    <td><span class="status-badge <?= e($a['status_retensi']) ?>"><?= e(strtoupper(str_replace('_', ' ', $a['status_retensi']))) ?></span></td>
                    <td>
                        <?php if ($a['status_retensi'] === 'siap_musnah' && in_array($role, ['admin_sistem', 'arsiparis'], true)): ?>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Konfirmasi eksekusi usul musnah arsip ini?');">
                                <input type="hidden" name="aksi_jra" value="musnahkan">
                                <input type="hidden" name="arsip_id" value="<?= (int)$a['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Musnahkan</button>
                            </form>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
