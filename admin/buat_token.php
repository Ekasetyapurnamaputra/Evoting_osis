<?php
// Pembuatan token unik untuk pemilih
require '_auth.php';

$sukses = '';
$error  = '';

function generate_token_unik($koneksi) {
    $karakter = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for ($i = 0; $i < 25; $i++) {
        $kode = 'EV';
        for ($j = 0; $j < 4; $j++) {
            $kode .= $karakter[random_int(0, strlen($karakter) - 1)];
        }
        $stmt = $koneksi->prepare('SELECT id FROM pemilih WHERE token = ?');
        $stmt->bind_param('s', $kode);
        $stmt->execute();
        $ada = $stmt->get_result()->fetch_row();
        $stmt->close();
        if (!$ada) {
            return $kode;
        }
    }
    return 'EV' . strtoupper(substr(uniqid(), -5));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pemilih_id = (int)($_POST['pemilih_id'] ?? 0);
    if ($pemilih_id <= 0) {
        $error = 'Pilih siswa terlebih dahulu.';
    } else {
        $token_baru = generate_token_unik($koneksi);
        $stmt = $koneksi->prepare('UPDATE pemilih SET token = ? WHERE id = ?');
        $stmt->bind_param('si', $token_baru, $pemilih_id);
        $stmt->execute();
        $stmt->close();
        $sukses = 'Token baru berhasil dibuat: ' . $token_baru;
    }
}

$daftar_pemilih = [];
$res = $koneksi->query('SELECT id, nama, kelas, token, status_memilih FROM pemilih ORDER BY nama ASC');
while ($row = $res->fetch_assoc()) {
    $daftar_pemilih[] = $row;
}

$judul    = 'Buat Token Unik';
$subjudul = 'Generate atau perbarui kode token unik untuk siswa pemilih.';
$menu     = 'pemilih';
require '_header.php';
?>

<?php if ($sukses): ?><div class="alert alert-sukses"><?= e($sukses) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<section class="panel" style="max-width: 620px;">
    <div class="kepala-aksi">
        <h2>Generate Token Siswa</h2>
        <a href="pemilih.php" class="btn btn-garis btn-kecil">Kembali ke Pemilih</a>
    </div>

    <form method="post">
        <label for="pemilih_id">Pilih Siswa</label>
        <select id="pemilih_id" name="pemilih_id" required>
            <option value="">-- Pilih siswa --</option>
            <?php foreach ($daftar_pemilih as $p): ?>
                <option value="<?= (int)$p['id'] ?>">
                    <?= e($p['nama']) ?> (<?= e($p['kelas']) ?>) — Token saat ini: <?= e($p['token']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-utama" style="margin-top: 16px;"><?= ikon('token', 18) ?> Buat Token Unik Baru</button>
    </form>
</section>
<?php require '_footer.php'; ?>
