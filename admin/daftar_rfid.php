<?php
// Langkah 8: Pendaftaran UID RFID untuk pemilih
require '_auth.php';

$sukses = '';
$error  = '';
$terpilih_id = (int)($_GET['id'] ?? $_POST['pemilih_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pemilih_id = (int)($_POST['pemilih_id'] ?? 0);
    $rfid_uid   = strtoupper(trim($_POST['rfid_uid'] ?? ''));

    if ($pemilih_id <= 0 || $rfid_uid === '') {
        $error = 'Pilih siswa dan tempelkan kartu RFID (atau masukkan UID).';
    } else {
        try {
            $stmt = $koneksi->prepare('UPDATE pemilih SET rfid_uid = ? WHERE id = ?');
            $stmt->bind_param('si', $rfid_uid, $pemilih_id);
            $stmt->execute();
            $stmt->close();
            $sukses = 'UID RFID ' . $rfid_uid . ' berhasil didaftarkan.';
        } catch (mysqli_sql_exception $ex) {
            if ((int)$ex->getCode() === 1062) {
                $error = 'UID RFID tersebut sudah digunakan oleh siswa lain. Satu kartu hanya untuk satu siswa.';
            } else {
                $error = 'Gagal mendaftarkan UID RFID.';
            }
        }
    }
}

$daftar_pemilih = [];
$res = $koneksi->query('SELECT id, nama, kelas, rfid_uid FROM pemilih ORDER BY rfid_uid IS NOT NULL, nama ASC');
while ($row = $res->fetch_assoc()) {
    $daftar_pemilih[] = $row;
}

$judul    = 'Pendaftaran UID RFID';
$subjudul = 'Hubungkan kartu RFID siswa dengan akun pemilih di database.';
$menu     = 'pemilih';
require '_header.php';
?>

<?php if ($sukses): ?><div class="alert alert-sukses"><?= e($sukses) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<section class="panel" style="max-width: 620px;">
    <div class="kepala-aksi">
        <h2>Daftarkan Kartu RFID</h2>
        <a href="pemilih.php" class="btn btn-garis btn-kecil">Kembali ke Pemilih</a>
    </div>

    <div class="kotak-rfid">
        <strong>Mode Pembacaan RFID Reader</strong>
        Pilih nama siswa, klik kolom UID RFID, lalu tempelkan kartu ke RFID Reader USB (atau ketik UID secara manual).
    </div>

    <form method="post" autocomplete="off">
        <label for="pemilih_id">Pilih Siswa</label>
        <select id="pemilih_id" name="pemilih_id" required>
            <option value="">-- Pilih siswa --</option>
            <?php foreach ($daftar_pemilih as $p): ?>
                <option value="<?= (int)$p['id'] ?>" <?= $terpilih_id === (int)$p['id'] ? 'selected' : '' ?>>
                    <?= e($p['nama']) ?> (<?= e($p['kelas']) ?>) <?= $p['rfid_uid'] ? '— UID: ' . e($p['rfid_uid']) : '— Belum ada RFID' ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="rfid_uid">UID Kartu RFID</label>
        <input type="text" id="rfid_uid" name="rfid_uid" placeholder="Tempelkan kartu RFID..." required autofocus>

        <button type="submit" class="btn btn-utama" style="margin-top: 16px;"><?= ikon('rfid', 18) ?> Simpan UID RFID</button>
    </form>
</section>
<?php require '_footer.php'; ?>
