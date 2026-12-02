<?php
$qLogs = mysqli_query($conn, "SELECT * FROM audit_logs ORDER BY id DESC LIMIT 200");
?>
<h2>Immutable Audit Trail (Kepatuhan ISO 15489)</h2>
<p class="subtitle">Menampilkan 200 catatan aktivitas terbaru (tidak dapat diubah/dihapus dari antarmuka aplikasi).</p>
<div class="card">
    <table class="table">
        <thead>
            <tr><th>Waktu</th><th>Pengguna</th><th>Role</th><th>Aksi</th><th>Target</th><th>Keterangan</th><th>IP Address</th></tr>
        </thead>
        <tbody>
            <?php while ($l = mysqli_fetch_assoc($qLogs)): ?>
                <tr>
                    <td><?= e($l['created_at']) ?></td>
                    <td><?= e($l['username']) ?></td>
                    <td><?= e($l['role_name']) ?></td>
                    <td><strong><?= e($l['aksi']) ?></strong></td>
                    <td><?= e($l['target_tipe'] . ($l['target_id'] ? '#' . $l['target_id'] : '')) ?></td>
                    <td><?= e($l['keterangan']) ?></td>
                    <td><code><?= e($l['ip_address']) ?></code></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
