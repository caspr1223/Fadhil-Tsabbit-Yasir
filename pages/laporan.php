<?php
require_once __DIR__ . '/../assets/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    if (function_exists('catat_audit')) {
        catat_audit($conn, 'DOWNLOAD', 'laporan', 'csv', "Mengekspor laporan rekapitulasi arsip ke format CSV");
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rekap_arsip_bpmp_kaltim_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Nomor Naskah', 'Judul Dokumen', 'Tanggal Dokumen', 'Unit Kerja', 'Kode JRA', 'Tingkat', 'Versi', 'Status Retensi', 'Tgl Inaktif', 'Jatuh Tempo Akhir']);

    $sqlCsv = "SELECT a.nomor_naskah, a.judul_dokumen, a.tanggal_dokumen, uk.nama_unit, j.kode_klasifikasi,
                      a.tingkat_perkembangan, a.versi_terakhir, a.status_retensi, a.tanggal_inaktif, a.tanggal_jatuh_tempo_akhir
               FROM arsip a
               JOIN unit_kerja uk ON a.unit_kerja_id = uk.id
               JOIN klasifikasi_jra j ON a.jra_id = j.id
               ORDER BY a.id DESC";
    $resCsv = mysqli_query($conn, $sqlCsv);
    if ($resCsv) {
        while ($row = mysqli_fetch_assoc($resCsv)) {
            fputcsv($out, $row);
        }
        mysqli_free_result($resCsv);
    }
    fclose($out);
    exit;
}

$rekapUnit = [];
$sqlRekap = "SELECT uk.kode_unit, uk.nama_unit,
                    COUNT(a.id) AS total,
                    SUM(CASE WHEN a.status_retensi = 'aktif' THEN 1 ELSE 0 END) AS aktif,
                    SUM(CASE WHEN a.status_retensi = 'inaktif' THEN 1 ELSE 0 END) AS inaktif,
                    SUM(CASE WHEN a.status_retensi = 'mendekati_akhir' THEN 1 ELSE 0 END) AS mendekati_akhir,
                    SUM(CASE WHEN a.status_retensi = 'siap_musnah' THEN 1 ELSE 0 END) AS siap_musnah,
                    SUM(CASE WHEN a.status_retensi = 'permanen' THEN 1 ELSE 0 END) AS permanen,
                    SUM(CASE WHEN a.status_retensi = 'dimusnahkan' THEN 1 ELSE 0 END) AS dimusnahkan
             FROM unit_kerja uk
             LEFT JOIN arsip a ON uk.id = a.unit_kerja_id
             GROUP BY uk.id
             ORDER BY uk.id ASC";
$resRekap = mysqli_query($conn, $sqlRekap);
if ($resRekap) {
    $rekapUnit = mysqli_fetch_all($resRekap, MYSQLI_ASSOC);
    mysqli_free_result($resRekap);
}
?>
<h2>Pelaporan & Ekspor Data Kearsipan</h2>
<div class="card no-print">
    <a href="pages/laporan.php?export=csv" class="btn btn-primary">Ekspor Rekap CSV / Excel</a>
    <button type="button" onclick="window.print()" class="btn btn-secondary">Cetak / Simpan PDF</button>
</div>

<div class="card">
    <h3>Rekapitulasi Arsip per Unit Kerja BPMP Kaltim</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Kode</th><th>Unit Kerja</th><th>Total</th><th>Aktif</th><th>Inaktif</th><th>Mendekati Akhir</th><th>Siap Musnah</th><th>Permanen</th><th>Dimusnahkan</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rekapUnit as $rk): ?>
                <tr>
                    <td><?= e($rk['kode_unit']) ?></td>
                    <td><strong><?= e($rk['nama_unit']) ?></strong></td>
                    <td><?= (int)$rk['total'] ?></td>
                    <td><?= (int)$rk['aktif'] ?></td>
                    <td><?= (int)$rk['inaktif'] ?></td>
                    <td><?= (int)$rk['mendekati_akhir'] ?></td>
                    <td><?= (int)$rk['siap_musnah'] ?></td>
                    <td><?= (int)$rk['permanen'] ?></td>
                    <td><?= (int)$rk['dimusnahkan'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>