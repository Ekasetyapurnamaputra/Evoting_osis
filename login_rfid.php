<?php
// Langkah 10: Login menggunakan kartu RFID (mendukung Pemilih & Admin ber-role admin)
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
$error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = strtoupper(trim($_POST['rfid_uid'] ?? ''));

    if ($uid === '') {
        $error = 'Tempelkan kartu RFID atau masukkan UID kartu.';
    } else {
        // 1. Cek apakah UID terdaftar sebagai admin dengan role 'admin'
        $stmt = $koneksi->prepare("SELECT id, username, role FROM admin WHERE UPPER(rfid_uid) = ? AND role = 'admin'");
        $stmt->bind_param('s', $uid);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($admin) {
            session_regenerate_id(true);
            $_SESSION['admin_id']       = (int)$admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_role']     = $admin['role'];
            header('Location: admin/dashboard.php');
            exit;
        }

        // 2. Jika bukan admin, cek sebagai pemilih
        if ($status !== 'dibuka') {
            $error = 'Pemilihan sedang ditutup. Pemilih tidak dapat memberikan suara saat ini.';
        } else {
            $stmt = $koneksi->prepare('SELECT id, nama, kelas, status_memilih FROM pemilih WHERE UPPER(rfid_uid) = ?');
            $stmt->bind_param('s', $uid);
            $stmt->execute();
            $pemilih = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$pemilih) {
                $error = 'UID kartu RFID tidak terdaftar.';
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
}
?>
<?php require_once __DIR__ . '/assets/ui.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk RFID - E-Voting</title>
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
            <p>Tempelkan kartu RFID pada reader untuk memverifikasi identitas secara otomatis.</p>
        </div>
    </section>

    <section class="login-form">
        <form method="post" autocomplete="off">
            <h1>Masuk dengan RFID</h1>
            <p class="sub">Pilih metode login untuk masuk ke sistem.</p>

            <div class="tab-login">
                <a href="login_pemilih.php"><?= ikon('token', 16) ?> Login Token</a>
                <a href="login_rfid.php" class="aktif"><?= ikon('rfid', 16) ?> Login RFID</a>
            </div>

            <?php if ($status !== 'dibuka'): ?>
                <div class="alert alert-error" role="alert">Pemilihan sedang ditutup. Pemilih tidak dapat memberikan suara (admin tetap dapat login dengan kartu RFID admin).</div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <label for="rfid_uid">UID Kartu RFID</label>
            <input type="text" id="rfid_uid" name="rfid_uid" placeholder="Tempelkan kartu RFID..." value="<?= e($_POST['rfid_uid'] ?? '') ?>" required autofocus>

            <button type="submit" class="btn btn-utama btn-penuh"><?= ikon('rfid', 18) ?> Masuk dengan RFID</button>

            <div class="tautan-kecil">
                Panitia pemilihan? <a href="login_admin.php">Masuk Manual sebagai Admin</a>
            </div>
        </form>
    </section>
</div>
</body>
</html>
