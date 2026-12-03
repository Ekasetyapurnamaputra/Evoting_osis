<?php
// Langkah 9: Login pemilih menggunakan token unik
require 'koneksi.php';

if (isset($_SESSION['pemilih_id'])) {
    header('Location: pemilih/kandidat.php');
    exit;
}

$baris  = $koneksi->query('SELECT status_pemilihan FROM pengaturan LIMIT 1')->fetch_row();
$status = $baris[0] ?? 'ditutup';
$error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = strtoupper(trim($_POST['token'] ?? ''));

    if ($status !== 'dibuka') {
        $error = 'Pemilihan sedang ditutup. Anda tidak dapat memberikan suara saat ini.';
    } elseif ($token === '') {
        $error = 'Kode token wajib diisi.';
    } else {
        $stmt = $koneksi->prepare('SELECT id, nama, kelas, status_memilih FROM pemilih WHERE UPPER(token) = ?');
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $pemilih = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$pemilih) {
            $error = 'Token tidak terdaftar. Periksa kembali kode unik Anda.';
        } elseif ((int)$pemilih['status_memilih'] === 1) {
            $error = 'Anda sudah menggunakan hak pilih.';
        } else {
            session_regenerate_id(true);
            $_SESSION['pemilih_id']    = (int)$pemilih['id'];
            $_SESSION['pemilih_nama']  = $pemilih['nama'];
            $_SESSION['pemilih_kelas'] = $pemilih['kelas'];
            header('Location: pemilih/kandidat.php');
            exit;
        }
    }
}
?>
<?php require_once __DIR__ . '/assets/ui.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Pemilih (Token) - E-Voting</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login">
    <section class="login-merek">
        <?= ui_gedung('') ?>
        <a href="index.php" class="merek">
            <?= ui_lambang('', 52) ?>
            <span class="merek-teks"><b>EVOTING OSIS</b><small>SMK PGRI 2 Ponorogo</small></span>
        </a>
        <div>
            <h2>Satu siswa, satu suara.</h2>
            <p>Masuk menggunakan kode token atau kartu RFID untuk memilih kandidat pilihanmu.</p>
        </div>
    </section>

    <section class="login-form">
        <form method="post" autocomplete="off">
            <h1>Masuk Pemilih</h1>
            <p class="sub">Pilih metode login untuk masuk ke bilik suara.</p>

            <div class="tab-login">
                <a href="login_pemilih.php" class="aktif"><?= ikon('token', 16) ?> Login Token</a>
                <a href="login_rfid.php"><?= ikon('rfid', 16) ?> Login RFID</a>
            </div>

            <?php if ($status !== 'dibuka'): ?>
                <div class="alert alert-error" role="alert">Pemilihan sedang ditutup. Pemilih tidak dapat memberikan suara.</div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <label for="token">Kode Token Pemilih</label>
            <input type="text" id="token" name="token" placeholder="Contoh: EV001A" value="<?= e($_POST['token'] ?? '') ?>" required autofocus>

            <button type="submit" class="btn btn-utama btn-penuh" <?= $status !== 'dibuka' ? 'disabled' : '' ?>><?= ikon('coblos', 18) ?> Masuk ke Bilik Suara</button>

            <div class="tautan-kecil">
                Panitia pemilihan? <a href="login_admin.php">Masuk sebagai Admin</a>
            </div>
        </form>
    </section>
</div>
</body>
</html>
