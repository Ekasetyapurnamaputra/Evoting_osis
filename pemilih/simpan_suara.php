<?php
// Langkah 13 & 14: Simpan suara + popup animasi terima kasih (tanpa ranking kandidat)
require __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['pemilih_id'])) {
    header('Location: ../login_pemilih.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: kandidat.php');
    exit;
}

$pemilih_id   = (int)$_SESSION['pemilih_id'];
$kandidat_id  = (int)($_POST['id_kandidat'] ?? 0);
$nama_pemilih = $_SESSION['pemilih_nama'] ?? 'Pemilih';

$sukses = false;
$pesan  = '';

$baris       = $koneksi->query('SELECT status_pemilihan, batas_waktu FROM pengaturan LIMIT 1')->fetch_assoc();
$status      = $baris['status_pemilihan'] ?? 'ditutup';
$batas_waktu = $baris['batas_waktu'] ?? null;

if ($status !== 'dibuka' || ($batas_waktu && time() > strtotime($batas_waktu))) {
    $pesan = 'Pemilihan sudah ditutup atau tenggang waktu telah berakhir. Suara tidak dapat disimpan.';
} elseif ($kandidat_id <= 0) {
    $pesan = 'Kandidat yang dipilih tidak valid.';
} else {
    try {
        $koneksi->begin_transaction();

        // Kunci baris pemilih agar permintaan bersamaan tidak lolos (race condition)
        $stmt = $koneksi->prepare('SELECT status_memilih FROM pemilih WHERE id = ? FOR UPDATE');
        $stmt->bind_param('i', $pemilih_id);
        $stmt->execute();
        $pemilih = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$pemilih) {
            throw new RuntimeException('Data pemilih tidak ditemukan.');
        }
        if ((int)$pemilih['status_memilih'] !== 0) {
            throw new RuntimeException('Anda sudah menggunakan hak pilih.');
        }

        // Pastikan kandidat ada
        $stmt = $koneksi->prepare('SELECT id FROM kandidat WHERE id = ?');
        $stmt->bind_param('i', $kandidat_id);
        $stmt->execute();
        $ada_kandidat = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$ada_kandidat) {
            throw new RuntimeException('Kandidat tidak ditemukan.');
        }

        // Simpan suara (kolom id_pemilih memiliki UNIQUE constraint di database)
        $stmt = $koneksi->prepare('INSERT INTO suara (id_pemilih, id_kandidat) VALUES (?, ?)');
        $stmt->bind_param('ii', $pemilih_id, $kandidat_id);
        $stmt->execute();
        $stmt->close();

        // Kunci status pemilih
        $stmt = $koneksi->prepare('UPDATE pemilih SET status_memilih = 1 WHERE id = ? AND status_memilih = 0');
        $stmt->bind_param('i', $pemilih_id);
        $stmt->execute();
        $terubah = $stmt->affected_rows;
        $stmt->close();

        if ($terubah !== 1) {
            throw new RuntimeException('Anda sudah menggunakan hak pilih.');
        }

        $koneksi->commit();
        $sukses = true;
        $pesan  = 'Terima kasih sudah memilih, ' . $nama_pemilih . '! Suara Anda telah berhasil direkam dengan aman dan hak pilih Anda telah dikunci.';

        // Logout otomatis setelah berhasil memilih
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    } catch (mysqli_sql_exception $ex) {
        $koneksi->rollback();
        if ((int)$ex->getCode() === 1062) {
            $pesan = 'Anda sudah menggunakan hak pilih.';
        } else {
            $pesan = 'Terjadi kesalahan database saat menyimpan suara.';
        }
    } catch (RuntimeException $ex) {
        $koneksi->rollback();
        $pesan = $ex->getMessage();
    }
}
?>
<?php require_once __DIR__ . '/../assets/ui.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $sukses ? 'Terima Kasih Sudah Memilih' : 'Status Pemilihan' ?> - E-Voting</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        @keyframes popupMasuk {
            0% { opacity: 0; transform: scale(0.82) translateY(18px); }
            65% { opacity: 1; transform: scale(1.03) translateY(-2px); }
            100% { opacity: 1; transform: scale(1) translateY(0); }
        }
        .popup-terimakasih {
            animation: popupMasuk .55s cubic-bezier(.22, 1, .36, 1) forwards;
        }
    </style>
</head>
<body class="halaman-bilik">
<header class="bilik-header">
    <div class="merek">
        <?= ui_lambang('../', 44) ?>
        <span class="merek-teks"><b>EVOTING OSIS</b><small>SMK PGRI 2 Ponorogo</small></span>
    </div>
    <div class="bilik-user">
        <a href="../index.php" class="btn btn-garis btn-kecil">Kembali ke Beranda</a>
    </div>
</header>

<?php if ($sukses): ?>
    <div class="modal-latar tampil" role="dialog" aria-modal="true" aria-labelledby="judulTerimaKasih">
        <section class="kartu-sukses popup-terimakasih" style="max-width: 460px; width: 100%; margin: 0;">
            <div class="konfeti" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
            <div class="bulat-ok"><?= ui_ikon('centang', 44) ?></div>
            <h1 id="judulTerimaKasih">Terima Kasih Sudah Memilih!</h1>
            <p><?= e($pesan) ?></p>
            <a href="../index.php" class="btn btn-utama"><?= ikon('dashboard', 18) ?> Kembali ke Beranda</a>
        </section>
    </div>
<?php else: ?>
    <main class="bilik-konten" style="max-width: 560px; padding-top: 32px;">
        <div class="panel">
            <h1>Suara Tidak Dapat Disimpan</h1>
            <div class="alert alert-error"><?= e($pesan) ?></div>
            <div class="aksi-baris">
                <a href="kandidat.php" class="btn btn-garis">Kembali ke Bilik Suara</a>
                <a href="../logout.php" class="btn btn-utama">Keluar</a>
            </div>
        </div>
    </main>
<?php endif; ?>
</body>
</html>
