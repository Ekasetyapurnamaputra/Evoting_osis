<?php
// Langkah 16: Pengaturan buka/tutup pemilihan + Pendaftaran RFID Khusus Admin
require '_auth.php';

$sukses = '';
$error  = '';
$admin_id = (int)$_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? 'status';

    if ($aksi === 'simpan_rfid_admin') {
        $rfid_raw = strtoupper(trim($_POST['rfid_uid'] ?? ''));
        $rfid_uid = $rfid_raw === '' ? null : $rfid_raw;

        if ($rfid_uid !== null) {
            // Pastikan UID tidak dipakai oleh pemilih agar kartu admin dan pemilih terpisah
            $stmt = $koneksi->prepare('SELECT id FROM pemilih WHERE UPPER(rfid_uid) = ?');
            $stmt->bind_param('s', $rfid_uid);
            $stmt->execute();
            $dipakai_pemilih = $stmt->get_result()->fetch_row();
            $stmt->close();

            if ($dipakai_pemilih) {
                $error = 'UID RFID tersebut sudah terdaftar pada data pemilih. Gunakan kartu khusus untuk admin.';
            }
        }

        if ($error === '') {
            try {
                $stmt = $koneksi->prepare("UPDATE admin SET rfid_uid = ?, role = 'admin' WHERE id = ?");
                $stmt->bind_param('si', $rfid_uid, $admin_id);
                $stmt->execute();
                $stmt->close();
                $sukses = $rfid_uid !== null
                    ? 'Kartu RFID admin (' . $rfid_uid . ') berhasil didaftarkan dengan role admin.'
                    : 'Kartu RFID admin berhasil dihapus.';
            } catch (mysqli_sql_exception $ex) {
                if ((int)$ex->getCode() === 1062) {
                    $error = 'UID RFID tersebut sudah digunakan oleh akun admin lain.';
                } else {
                    $error = 'Gagal menyimpan UID RFID admin.';
                }
            }
        }
    } elseif ($aksi === 'simpan_batas_waktu') {
        $bw_raw = trim($_POST['batas_waktu'] ?? '');
        $batas_waktu = $bw_raw === '' ? null : str_replace('T', ' ', $bw_raw) . ':00';
        $cek = $koneksi->query('SELECT id FROM pengaturan LIMIT 1')->fetch_row();
        if ($cek) {
            $stmt = $koneksi->prepare('UPDATE pengaturan SET batas_waktu = ? WHERE id = ?');
            $stmt->bind_param('si', $batas_waktu, $cek[0]);
            $stmt->execute();
            $stmt->close();
        } else {
            $stmt = $koneksi->prepare("INSERT INTO pengaturan (status_pemilihan, batas_waktu) VALUES ('ditutup', ?)");
            $stmt->bind_param('s', $batas_waktu);
            $stmt->execute();
            $stmt->close();
        }
        $sukses = $batas_waktu !== null
            ? 'Tenggang waktu voting ditutup berhasil diatur ke ' . date('d/m/Y H:i', strtotime($batas_waktu)) . '.'
            : 'Tenggang waktu voting ditutup telah dihapus.';
    } else {
        $status_baru = $_POST['status_pemilihan'] ?? '';
        if (!in_array($status_baru, ['dibuka', 'ditutup'], true)) {
            $error = 'Status pemilihan tidak valid.';
        } else {
            $cek = $koneksi->query('SELECT id FROM pengaturan LIMIT 1')->fetch_row();
            if ($cek) {
                $stmt = $koneksi->prepare('UPDATE pengaturan SET status_pemilihan = ? WHERE id = ?');
                $stmt->bind_param('si', $status_baru, $cek[0]);
                $stmt->execute();
                $stmt->close();
            } else {
                $stmt = $koneksi->prepare('INSERT INTO pengaturan (status_pemilihan) VALUES (?)');
                $stmt->bind_param('s', $status_baru);
                $stmt->execute();
                $stmt->close();
            }
            $sukses = $status_baru === 'dibuka'
                ? 'Pemilihan telah DIBUKA. Pemilih sekarang dapat login dan memberikan suara.'
                : 'Pemilihan telah DITUTUP. Quick count sekarang dapat dilihat di menu Hasil.';
        }
    }
}

$baris       = $koneksi->query('SELECT status_pemilihan, batas_waktu FROM pengaturan LIMIT 1')->fetch_assoc();
$status      = $baris['status_pemilihan'] ?? 'ditutup';
$batas_waktu = $baris['batas_waktu'] ?? null;
$batas_input = $batas_waktu ? date('Y-m-d\TH:i', strtotime($batas_waktu)) : '';

$stmt = $koneksi->prepare('SELECT username, role, rfid_uid FROM admin WHERE id = ?');
$stmt->bind_param('i', $admin_id);
$stmt->execute();
$info_admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

$judul    = 'Pengaturan Pemilihan';
$subjudul = 'Buka/tutup akses pemilihan dan kelola kartu RFID khusus admin.';
$menu     = 'pengaturan';
require '_header.php';
?>

<?php if ($sukses): ?><div class="alert alert-sukses"><?= e($sukses) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<?php if ($status === 'dibuka'): ?>
    <div class="banner buka">
        <span class="titik"></span>
        <div class="teks"><b>Status Saat Ini: Pemilihan Dibuka</b>Siswa dapat login menggunakan token atau RFID dan memberikan suara.</div>
    </div>
<?php else: ?>
    <div class="banner tutup">
        <span class="titik"></span>
        <div class="teks"><b>Status Saat Ini: Pemilihan Ditutup</b>Siswa tidak dapat memberikan suara. Hasil quick count sudah tersedia untuk admin.</div>
    </div>
<?php endif; ?>

<div class="baris dua-kolom" style="align-items: start;">
    <section class="panel">
        <h2>Kontrol Status Pemilihan</h2>
        <p class="kosong">Gunakan tombol di bawah ini untuk mengubah status pemilihan secara langsung.</p>
        <form method="post" class="aksi-baris">
            <input type="hidden" name="aksi" value="status">
            <?php if ($status === 'dibuka'): ?>
                <button type="submit" name="status_pemilihan" value="ditutup" class="btn btn-bahaya" onclick="return confirm('Tutup pemilihan sekarang? Pemilih tidak akan bisa memberikan suara lagi.');">
                    Tutup Pemilihan
                </button>
            <?php else: ?>
                <button type="submit" name="status_pemilihan" value="dibuka" class="btn btn-utama" onclick="return confirm('Buka pemilihan sekarang?');">
                    Buka Pemilihan
                </button>
            <?php endif; ?>
            <a href="hasil.php" class="btn btn-garis">Lihat Quick Count</a>
        </form>

        <hr class="pisah">

        <form method="post">
            <input type="hidden" name="aksi" value="simpan_batas_waktu">
            <label for="batas_waktu">Tenggang Waktu Voting Ditutup (opsional)</label>
            <input type="datetime-local" id="batas_waktu" name="batas_waktu" value="<?= e($batas_input) ?>">
            <div class="aksi-baris" style="margin-top: 12px;">
                <button type="submit" class="btn btn-utama btn-kecil">Simpan Tenggang Waktu</button>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="kepala-aksi">
            <h2>Kartu RFID Khusus Admin</h2>
            <span class="badge badge-hijau">Role: <?= e($info_admin['role'] ?? 'admin') ?></span>
        </div>
        <p class="kosong">Daftarkan UID kartu RFID agar akun <strong><?= e($info_admin['username'] ?? 'admin') ?></strong> bisa langsung terdeteksi sebagai admin di halaman <em>Login RFID</em>.</p>

        <form method="post" autocomplete="off">
            <input type="hidden" name="aksi" value="simpan_rfid_admin">

            <label for="rfid_uid">UID Kartu RFID Admin</label>
            <input type="text" id="rfid_uid" name="rfid_uid" placeholder="Tempelkan kartu RFID atau ketik UID (misal: ADMIN001)" value="<?= e($info_admin['rfid_uid'] ?? '') ?>">

            <div class="aksi-baris" style="margin-top: 14px;">
                <button type="submit" class="btn btn-utama"><?= ikon('rfid', 18) ?> Simpan RFID Admin</button>
            </div>
        </form>
    </section>
</div>
<?php require '_footer.php'; ?>
