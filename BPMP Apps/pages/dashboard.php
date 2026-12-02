<?php
$whereUnit = ($role === 'operator_unit' && $_SESSION['unit_kerja_id'])
    ? "WHERE a.unit_kerja_id = " . (int)$_SESSION['unit_kerja_id']
    : "";

$stats = [
    'total' => 0,
    'aktif' => 0,
    'inaktif' => 0,
    'mendekati_akhir' => 0,
    'siap_musnah' => 0,
    'permanen' => 0,
];

$qStat = mysqli_query($conn, "SELECT status_retensi, COUNT(*) AS jml FROM arsip a $whereUnit GROUP BY status_retensi");
while ($r = mysqli_fetch_assoc($qStat)) {
    $st = $r['status_retensi'];
    $jml = (int)$r['jml'];
    $stats['total'] += $jml;
    if (isset($stats[$st])) {
        $stats[$st] = $jml;
    }
}

$qUnit = mysqli_query(
    $conn,
    "SELECT uk.kode_unit, uk.nama_unit, uk.kode_folder,
            COUNT(a.id) AS total_arsip,
            SUM(CASE WHEN a.status_retensi = 'aktif' THEN 1 ELSE 0 END) AS jml_aktif,
            SUM(CASE WHEN a.status_retensi = 'inaktif' THEN 1 ELSE 0 END) AS jml_inaktif,
            SUM(CASE WHEN a.status_retensi = 'mendekati_akhir' THEN 1 ELSE 0 END) AS jml_mendekati,
            SUM(CASE WHEN a.status_retensi = 'siap_musnah' THEN 1 ELSE 0 END) AS jml_musnah,
            SUM(CASE WHEN a.status_retensi = 'permanen' THEN 1 ELSE 0 END) AS jml_permanen
     FROM unit_kerja uk
     LEFT JOIN arsip a ON uk.id = a.unit_kerja_id
     GROUP BY uk.id
     ORDER BY uk.id ASC"
);
?>
<h2>Dashboard Monitoring Kearsipan BPMP Kaltim</h2>
<p class="subtitle">Ringkasan kondisi arsip aktif, inaktif, mendekati akhir masa retensi, dan penetapan nasib akhir pada 12 unit kerja.</p>

<div class="kpi-grid">
    <div class="kpi-card"><span>Total Arsip</span><strong><?= $stats['total'] ?></strong></div>
    <div class="kpi-card"><span>Arsip Aktif</span><strong><?= $stats['aktif'] ?></strong></div>
    <div class="kpi-card"><span>Arsip Inaktif</span><strong><?= $stats['inaktif'] ?></strong></div>
    <div class="kpi-card warn"><span>Mendekati Akhir</span><strong><?= $stats['mendekati_akhir'] ?></strong></div>
    <div class="kpi-card warn"><span>Siap Usul Musnah</span><strong><?= $stats['siap_musnah'] ?></strong></div>
    <div class="kpi-card info"><span>Arsip Permanen</span><strong><?= $stats['permanen'] ?></strong></div>
</div>

<?php if ($stats['siap_musnah'] > 0 || $stats['mendekati_akhir'] > 0): ?>
    <div class="alert alert-warning">
        Perhatian: Terdapat <strong><?= $stats['mendekati_akhir'] ?></strong> arsip mendekati akhir retensi dan <strong><?= $stats['siap_musnah'] ?></strong> arsip siap musnah. Tinjau pada menu <a href="main.php?page=jra_monitor">Rule-Based JRA Monitor</a>.
    </div>
<?php endif; ?>

<div class="card">
    <h3>Rekapitulasi 12 Unit Kerja BPMP Provinsi Kalimantan Timur</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Unit Kerja</th>
                <th>Folder Penyimpanan</th>
                <th>Total</th>
                <th>Aktif</th>
                <th>Inaktif</th>
                <th>Mendekati Akhir</th>
                <th>Siap Musnah</th>
                <th>Permanen</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($u = mysqli_fetch_assoc($qUnit)): ?>
                <tr>
                    <td><?= e($u['kode_unit']) ?></td>
                    <td><strong><?= e($u['nama_unit']) ?></strong></td>
                    <td><code>storage/units/<?= e($u['kode_folder']) ?>/</code></td>
                    <td><?= (int)$u['total_arsip'] ?></td>
                    <td><?= (int)$u['jml_aktif'] ?></td>
                    <td><?= (int)$u['jml_inaktif'] ?></td>
                    <td><?= (int)$u['jml_mendekati'] ?></td>
                    <td><?= (int)$u['jml_musnah'] ?></td>
                    <td><?= (int)$u['jml_permanen'] ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
