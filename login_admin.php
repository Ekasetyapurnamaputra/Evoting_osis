<?php
// Langkah 5: Login admin (manual)
require 'koneksi.php';

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['admin_id'])) {
    header('Location: admin/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan kata sandi wajib diisi.';
    } else {
        $stmt = $koneksi->prepare('SELECT id, username, kata_sandi, role FROM admin WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // Pesan error sengaja dibuat sama agar tidak membocorkan username mana yang ada
        if ($admin && password_verify($password, $admin['kata_sandi'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']       = (int)$admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_role']     = $admin['role'] ?? 'admin';
            header('Location: admin/dashboard.php');
            exit;
        }
        $error = 'Username atau kata sandi salah.';
    }
}
?>
<?php require_once __DIR__ . '/assets/ui.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Admin - E-Voting</title>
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
            <p>Kelola kandidat, data pemilih, dan hasil pemilihan dari satu tempat.</p>
        </div>
    </section>

    <section class="login-form">
        <form method="post" autocomplete="off">
            <h1>Masuk sebagai Admin</h1>
            <p class="sub">Gunakan akun admin untuk mengelola pemilihan.</p>

            <?php if ($error): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>

            <label for="password">Kata sandi</label>
            <div class="kolom-sandi">
                <input type="password" id="password" name="password" required>
                <button type="button" id="lihat" aria-label="Tampilkan kata sandi"><?= ikon('mata', 20) ?></button>
            </div>

            <button type="submit" class="btn btn-utama btn-penuh">Masuk</button>

            <div class="tautan-kecil">
                Punya kartu RFID Admin? <a href="login_rfid.php">Tempelkan di Login RFID</a>
            </div>
        </form>
    </section>
</div>
<script>
    document.getElementById('lihat').addEventListener('click', function () {
        var kolom = document.getElementById('password');
        kolom.type = kolom.type === 'password' ? 'text' : 'password';
    });
</script>
</body>
</html>
