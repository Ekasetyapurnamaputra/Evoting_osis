<?php
require 'koneksi.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: admin/dashboard.php');
    exit;
}

if (isset($_SESSION['pemilih_id'])) {
    header('Location: pemilih/kandidat.php');
    exit;
}

$baris  = $koneksi->query('SELECT status_pemilihan FROM pengaturan LIMIT 1')->fetch_row();
$status = $baris[0] ?? 'ditutup';
?>
<?php require_once __DIR__ . '/assets/ui.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>E-Voting Sekolah - Pilih Metode Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="portal-bungkus">
    <?= ui_gedung('') ?>
    <div class="portal-kontainer">
        <header class="portal-kepala">
            <div class="portal-logo">
                <?= ui_lambang('', 42) ?>
                <span class="merek-teks"><b>EVOTING OSIS</b><small>SMK PGRI 2 Ponorogo</small></span>
            </div>
            <h1>Pemilihan Ketua Organisasi</h1>
            <p>Pilih metode masuk di bawah ini untuk memverifikasi identitas Anda dan masuk ke bilik suara digital.</p>
            <?php if ($status === 'dibuka'): ?>
                <span class="badge badge-hijau"><?= ui_ikon('ok', 15) ?> Pemilihan Sedang Dibuka</span>
            <?php else: ?>
                <span class="badge badge-kuning"><?= ui_ikon('jam', 15) ?> Pemilihan Sedang Ditutup</span>
            <?php endif; ?>
        </header>

        <div class="grid-metode">
            <a href="login_pemilih.php" class="kartu-metode">
                <div class="ikon-bulat"><?= ikon('token', 26) ?></div>
                <h2>Login Token</h2>
                <p>Masuk menggunakan kode token unik yang diberikan oleh panitia pemilihan.</p>
                <span class="aksi-lanjut">Masuk dengan Token <?= ui_ikon('panah', 16) ?></span>
            </a>

            <a href="login_rfid.php" class="kartu-metode">
                <div class="ikon-bulat"><?= ikon('rfid', 26) ?></div>
                <h2>Login Kartu RFID</h2>
                <p>Tempelkan kartu RFID siswa pada reader (atau masukkan UID secara manual).</p>
                <span class="aksi-lanjut">Masuk dengan RFID <?= ui_ikon('panah', 16) ?></span>
            </a>
        </div>

        <div class="tautan-kecil" style="margin-top: 24px;">
            Panitia pemilihan? <a href="login_admin.php">Masuk Panel Admin (Manual / RFID)</a>
        </div>
    </div>
</main>
</body>
</html>
