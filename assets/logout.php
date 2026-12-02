<?php
require_once __DIR__ . '/koneksi.php';

if (isset($_SESSION['user_id'])) {
    catat_audit($conn, 'LOGOUT', 'session', (string)$_SESSION['user_id'], "Pengguna {$_SESSION['username']} logout");
}

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}
session_destroy();

header("Location: ../index.php?logout=1");
exit;
