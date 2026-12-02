<?php
$units = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM unit_kerja ORDER BY id ASC"), MYSQLI_ASSOC);
?>
<h2>Master 12 Unit Kerja BPMP Provinsi Kalimantan Timur</h2>
<div class="card">
    <table class="table">
        <thead>
            <tr><th>ID</th><th>Kode Unit</th><th>Nama Unit Kerja</th><th>Direktori Penyimpanan</th></tr>
        </thead>
        <tbody>
            <?php foreach ($units as $u): ?>
                <tr>
                    <td><?= (int)$u['id'] ?></td>
                    <td><?= e($u['kode_unit']) ?></td>
                    <td><strong><?= e($u['nama_unit']) ?></strong></td>
                    <td><code>storage/units/<?= e($u['kode_folder']) ?>/</code></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
