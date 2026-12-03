<?php
// Proteksi halaman admin: sertakan file ini di paling atas setiap halaman admin
require __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login_admin.php');
    exit;
}
