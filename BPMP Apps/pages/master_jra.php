<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode = trim($_POST['kode_klasifikasi'] ?? '');
    $jenis = trim($_POST['jenis_arsip'] ?? '');
    $kategori = trim($_POST['kategori_naskah'] ?? 'Umum');
    $aktif = max(0, (int)($_POST['retensi_aktif_tahun'] ?? 1));
    $inaktif = max(0, (int)($_POST['retensi_inaktif_tahun'] ?? 2));
    $nasib = ($_POST['nasib_akhir'] ?? 'musnah') === 'permanen' ? 'permanen' : 'musnah';

    if ($kode !== '' && $jenis !== '') {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO klasifikasi_jra (kode_klasifikasi, jenis_arsip, kategori_naskah, retensi_aktif_tahun, retensi_inaktif_tahun, nasib_akhir)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "sssiis", $kode, $jenis, $kategori, $aktif, $inaktif, $nasib);
        if (mysqli_stmt_execute($stmt)) {
            catat_audit($conn, 'UPDATE', 'klasifikasi_jra', $kode, "Menambah kode JRA {$kode} - {$jenis}");
            echo "<div class='alert alert-success'>Kode klasifikasi & JRA berhasil ditambahkan.</div>";
        } else {
            echo "<div class='alert alert-danger'>Gagal menyimpan (kode mungkin sudah ada).</div>";
        }
        mysqli_stmt_close($stmt);
    }
}
$jraRows = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM klasifikasi_jra ORDER BY kode_klasifikasi ASC"), MYSQLI_ASSOC);
?>
<h2>Manajemen Skema Klasifikasi & Kode JRA (Permendikbudristek No. 20 Tahun 2022)</h2>
<form method="POST" class="card form-grid">
    <div class="form-group">
        <label>Kode Klasifikasi</label>
        <input type="text" name="kode_klasifikasi" required placeholder="Contoh: LK.01.02">
    </div>
    <div class="form-group">
        <label>Kategori</label>
        <input type="text" name="kategori_naskah" value="Umum">
    </div>
    <div class="form-group full-width">
        <label>Jenis / Series Arsip</label>
        <input type="text" name="jenis_arsip" required placeholder="Contoh: Penggunaan BMN & Penetapan Status">
    </div>
    <div class="form-group">
        <label>Masa Aktif (Tahun)</label>
        <input type="number" name="retensi_aktif_tahun" min="0" value="1" required>
    </div>
    <div class="form-group">
        <label>Masa Inaktif (Tahun)</label>
        <input type="number" name="retensi_inaktif_tahun" min="0" value="2" required>
    </div>
    <div class="form-group">
        <label>Nasib Akhir</label>
        <select name="nasib_akhir">
            <option value="musnah">Musnah</option>
            <option value="permanen">Permanen</option>
        </select>
    </div>
    <div class="form-group full-width">
        <button type="submit" class="btn btn-primary">Tambah Kode JRA</button>
    </div>
</form>

<div class="card">
    <table class="table">
        <thead>
            <tr><th>Kode</th><th>Jenis Arsip</th><th>Aktif</th><th>Inaktif</th><th>Nasib Akhir</th></tr>
        </thead>
        <tbody>
            <?php foreach ($jraRows as $j): ?>
                <tr>
                    <td><strong><?= e($j['kode_klasifikasi']) ?></strong></td>
                    <td><?= e($j['jenis_arsip']) ?></td>
                    <td><?= (int)$j['retensi_aktif_tahun'] ?> thn</td>
                    <td><?= (int)$j['retensi_inaktif_tahun'] ?> thn</td>
                    <td><?= e(strtoupper($j['nasib_akhir'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
