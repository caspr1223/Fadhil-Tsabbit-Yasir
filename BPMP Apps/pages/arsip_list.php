<?php
require_once __DIR__ . '/../assets/ir_engine.php';

$qKeyword   = trim($_GET['q'] ?? '');
$filterUnit  = (int)($_GET['unit_id'] ?? 0);
$filterJra   = (int)($_GET['jra_id'] ?? 0);
$filterStatus= $_GET['status'] ?? '';
$algorithm   = $_GET['alg'] ?? 'BM25';

$irEngine = new InformationRetrievalEngine($conn, 1.2, 0.75);
$rows = [];

if ($qKeyword !== '') {
    $rows = $irEngine->search($qKeyword, $filterUnit, $filterJra, $filterStatus, $algorithm);
    catat_audit($conn, 'VIEW', 'search_ir', null, "Pencarian IR ({$algorithm}) Kueri: '{$qKeyword}' | Hasil: " . count($rows) . " arsip");
} else {
    $where = ["a.status_retensi != 'dimusnahkan'"];
    if ($filterUnit > 0) $where[] = "a.unit_kerja_id = " . $filterUnit;
    if ($filterJra > 0)  $where[] = "a.jra_id = " . $filterJra;
    if ($filterStatus !== '') $where[] = "a.status_retensi = '" . mysqli_real_escape_string($conn, $filterStatus) . "'";

    $res = mysqli_query($conn, "SELECT a.*, uk.nama_unit, j.kode_klasifikasi 
                                FROM arsip a 
                                JOIN unit_kerja uk ON a.unit_kerja_id = uk.id 
                                JOIN klasifikasi_jra j ON a.jra_id = j.id 
                                WHERE " . implode(" AND ", $where) . " ORDER BY a.id DESC LIMIT 50");
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
}

$allUnits = mysqli_fetch_all(mysqli_query($conn, "SELECT id, nama_unit FROM unit_kerja ORDER BY id ASC"), MYSQLI_ASSOC);
$allJra   = mysqli_fetch_all(mysqli_query($conn, "SELECT id, kode_klasifikasi, jenis_arsip FROM klasifikasi_jra ORDER BY kode_klasifikasi ASC"), MYSQLI_ASSOC);
?>
<h2>Temu Kembali Arsip Cerdas (Information Retrieval Engine)</h2>
<p class="subtitle">Implementasi Algoritma Okapi BM25 & TF-IDF untuk Pencarian Relevansi Metadata & Naskah (Fadhillah et al.)</p>

<form method="GET" class="card filter-bar">
    <input type="hidden" name="page" value="arsip_list">
    <input type="text" name="q" value="<?= e($qKeyword) ?>" placeholder="Kata kunci (contoh: surat keputusan studi banding)..." style="flex: 2;">
    
    <select name="alg">
        <option value="BM25" <?= $algorithm === 'BM25' ? 'selected' : '' ?>>Algoritma Okapi BM25</option>
        <option value="TFIDF" <?= $algorithm === 'TFIDF' ? 'selected' : '' ?>>Algoritma TF-IDF</option>
    </select>

    <select name="unit_id">
        <option value="0">-- Semua Unit Kerja --</option>
        <?php foreach ($allUnits as $u): ?>
            <option value="<?= (int)$u['id'] ?>" <?= $filterUnit === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['nama_unit']) ?></option>
        <?php endforeach; ?>
    </select>

    <select name="status">
        <option value="">-- Semua Status JRA --</option>
        <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
        <option value="inaktif" <?= $filterStatus === 'inaktif' ? 'selected' : '' ?>>Inaktif</option>
        <option value="mendekati_akhir" <?= $filterStatus === 'mendekati_akhir' ? 'selected' : '' ?>>Mendekati Akhir</option>
        <option value="siap_musnah" <?= $filterStatus === 'siap_musnah' ? 'selected' : '' ?>>Siap Musnah</option>
        <option value="permanen" <?= $filterStatus === 'permanen' ? 'selected' : '' ?>>Permanen</option>
    </select>

    <button type="submit" class="btn btn-primary">Cari Arsip</button>
</form>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>No. Naskah</th>
                <th>Judul / Perihal Dokumen</th>
                <th>Unit Kerja</th>
                <th>Kode JRA</th>
                <th>Status JRA</th>
                <?php if ($qKeyword !== ''): ?><th>Skor Relevansi (<?= e($algorithm) ?>)</th><?php endif; ?>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="7">Tidak ditemukan arsip yang sesuai kueri pencarian.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= e($r['nomor_naskah']) ?></td>
                        <td><strong><?= e($r['judul_dokumen']) ?></strong><br><small>Tgl: <?= e($r['tanggal_dokumen']) ?></small></td>
                        <td><?= e($r['nama_unit']) ?></td>
                        <td><code><?= e($r['kode_klasifikasi']) ?></code></td>
                        <td><span class="status-badge <?= e($r['status_retensi']) ?>"><?= e(strtoupper(str_replace('_', ' ', $r['status_retensi']))) ?></span></td>
                        <?php if ($qKeyword !== ''): ?>
                            <td><strong style="color: #0284c7;"><?= e((string)$r['skor_relevansi']) ?></strong></td>
                        <?php endif; ?>
                        <td><a href="main.php?page=arsip_detail&id=<?= (int)$r['id'] ?>" class="btn btn-sm">Detail & Versi</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
