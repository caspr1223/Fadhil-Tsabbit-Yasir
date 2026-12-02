<?php
$units = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM unit_kerja ORDER BY id ASC"), MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nip = trim($_POST['nip'] ?? '');
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $uname = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';
    $roleInput = $_POST['role'] ?? 'operator_unit';
    $unitInput = !empty($_POST['unit_kerja_id']) ? (int)$_POST['unit_kerja_id'] : null;

    $allowedRoles = ['admin_sistem', 'arsiparis', 'operator_unit', 'pimpinan'];
    if (!in_array($roleInput, $allowedRoles, true)) $roleInput = 'operator_unit';

    if ($nama !== '' && $uname !== '' && strlen($pass) >= 6) {
        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO users (nip, nama_lengkap, username, password_hash, role, unit_kerja_id) VALUES (?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "sssssi", $nip, $nama, $uname, $hash, $roleInput, $unitInput);
        if (mysqli_stmt_execute($stmt)) {
            catat_audit($conn, 'UPDATE', 'users', $uname, "Menambah pengguna {$uname} dengan role {$roleInput}");
            echo "<div class='alert alert-success'>Pengguna baru berhasil ditambahkan.</div>";
        } else {
            echo "<div class='alert alert-danger'>Gagal menambah pengguna (username mungkin duplikat).</div>";
        }
        mysqli_stmt_close($stmt);
    }
}

$users = mysqli_fetch_all(
    mysqli_query($conn, "SELECT u.*, uk.nama_unit FROM users u LEFT JOIN unit_kerja uk ON u.unit_kerja_id = uk.id ORDER BY u.id ASC"),
    MYSQLI_ASSOC
);
?>
<h2>Manajemen Pengguna & RBAC</h2>
<form method="POST" class="card form-grid">
    <div class="form-group"><label>NIP</label><input type="text" name="nip"></div>
    <div class="form-group"><label>Nama Lengkap</label><input type="text" name="nama_lengkap" required></div>
    <div class="form-group"><label>Username</label><input type="text" name="username" required></div>
    <div class="form-group"><label>Password (min. 6 karakter)</label><input type="password" name="password" required></div>
    <div class="form-group">
        <label>Role (RBAC)</label>
        <select name="role">
            <option value="operator_unit">Operator Unit Kerja</option>
            <option value="arsiparis">Admin Kearsipan / Arsiparis</option>
            <option value="pimpinan">Pimpinan</option>
            <option value="admin_sistem">Administrator Sistem</option>
        </select>
    </div>
    <div class="form-group">
        <label>Unit Kerja</label>
        <select name="unit_kerja_id">
            <option value="">-- Lintas Unit / Pusat --</option>
            <?php foreach ($units as $u): ?>
                <option value="<?= (int)$u['id'] ?>"><?= e($u['nama_unit']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group full-width"><button type="submit" class="btn btn-primary">Simpan Pengguna</button></div>
</form>

<div class="card">
    <table class="table">
        <thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Unit Kerja</th></tr></thead>
        <tbody>
            <?php foreach ($users as $usr): ?>
                <tr>
                    <td><?= e($usr['nama_lengkap']) ?></td>
                    <td><code><?= e($usr['username']) ?></code></td>
                    <td><?= e($usr['role']) ?></td>
                    <td><?= e($usr['nama_unit'] ?? 'Lintas Unit') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
