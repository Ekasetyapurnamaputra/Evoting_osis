<?php
// Logout untuk admin maupun pemilih
require 'koneksi.php';

$tujuan = isset($_SESSION['admin_id']) ? 'login_admin.php' : 'login_pemilih.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header('Location: ' . $tujuan);
exit;
