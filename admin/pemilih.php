<?php
// Langkah 7: Manajemen pemilih dan RFID
require '_auth.php';

$sukses = '';
$error  = '';

function buat_token_acak($koneksi) {
    $karakter = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for ($i = 0; $i < 20; $i++) {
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
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $koneksi->prepare('DELETE FROM pemilih WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $sukses = 'Data pemilih berhasil dihapus.';
        } catch (mysqli_sql_exception $ex) {
            if ((int)$ex->getCode() === 1451) {
                $error = 'Pemilih tidak dapat dihapus karena sudah memberikan suara.';
            } else {
                $error = 'Gagal menghapus pemilih.';
            }
        }
    } elseif ($aksi === 'simpan') {
        $id       = (int)($_POST['id'] ?? 0);
        $nama     = trim($_POST['nama'] ?? '');
        $kelas    = trim($_POST['kelas'] ?? '');
        $token    = strtoupper(trim($_POST['token'] ?? ''));
        $rfid_raw = strtoupper(trim($_POST['rfid_uid'] ?? ''));
        $rfid_uid = $rfid_raw === '' ? null : $rfid_raw;

        if ($token === '') {
            $token = buat_token_acak($koneksi);
        }

        if ($nama === '' || $kelas === '') {
            $error = 'Nama dan kelas siswa wajib diisi.';
        } else {
            try {
                if ($id > 0) {
                    $stmt = $koneksi->prepare('UPDATE pemilih SET nama = ?, kelas = ?, token = ?, rfid_uid = ? WHERE id = ?');
                    $stmt->bind_param('ssssi', $nama, $kelas, $token, $rfid_uid, $id);
                    $stmt->execute();
                    $stmt->close();
                    $sukses = 'Data pemilih berhasil diperbarui.';
                } else {
                    $stmt = $koneksi->prepare('INSERT INTO pemilih (nama, kelas, token, rfid_uid, status_memilih) VALUES (?, ?, ?, ?, 0)');
                    $stmt->bind_param('ssss', $nama, $kelas, $token, $rfid_uid);
                    $stmt->execute();
                    $stmt->close();
                    $sukses = 'Pemilih baru berhasil ditambahkan dengan token ' . $token . '.';
                }
            } catch (mysqli_sql_exception $ex) {
                if ((int)$ex->getCode() === 1062) {
                    $error = 'Token atau UID RFID sudah terdaftar pada siswa lain.';
                } else {
                    $error = 'Gagal menyimpan data pemilih.';
                }
            }
        }
    }
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $koneksi->prepare('SELECT * FROM pemilih WHERE id = ?');
    $stmt->bind_param('i', $edit_id);
    $stmt->execute();
    $edit_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$daftar_pemilih = [];
$res = $koneksi->query('SELECT * FROM pemilih ORDER BY id DESC');
while ($row = $res->fetch_assoc()) {
    $daftar_pemilih[] = $row;
}

$judul    = 'Kelola Pemilih';
$subjudul = 'Kelola data siswa, token unik, UID kartu RFID, dan pantau status memilih.';
$menu     = 'pemilih';
require '_header.php';
?>

<?php if ($sukses): ?><div class="alert alert-sukses"><?= e($sukses) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<section class="panel">
    <div class="kepala-aksi">
        <h2>Daftar Pemilih (<?= count($daftar_pemilih) ?>)</h2>
        <div class="aksi-baris">
            <a href="buat_token.php" class="btn btn-garis btn-kecil"><?= ikon('token', 15) ?> Buat Token</a>
            <a href="daftar_rfid.php" class="btn btn-garis btn-kecil"><?= ikon('rfid', 15) ?> Daftar RFID</a>
            <button type="button" class="btn btn-utama btn-kecil" id="btnTambahPemilih">
                <?= ikon('tambah', 15) ?> Tambah Pemilih
            </button>
        </div>
    </div>

    <div class="bungkus-tabel">
        <table class="tabel">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Kelas</th>
                    <th>Token</th>
                    <th>UID RFID</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($daftar_pemilih)): ?>
                <tr><td colspan="7" class="kosong">Belum ada data pemilih.</td></tr>
            <?php else: ?>
                <?php $no = 1; foreach ($daftar_pemilih as $p): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><strong><?= e($p['nama']) ?></strong></td>
                        <td><?= e($p['kelas']) ?></td>
                        <td><span class="kode-mono"><?= e($p['token']) ?></span></td>
                        <td>
                            <?php if (!empty($p['rfid_uid'])): ?>
                                <span class="kode-mono"><?= e($p['rfid_uid']) ?></span>
                            <?php else: ?>
                                <span class="kosong">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ((int)$p['status_memilih'] === 1): ?>
                                <span class="badge badge-hijau">Sudah Memilih</span>
                            <?php else: ?>
                                <span class="badge badge-kuning">Belum Memilih</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="aksi-baris">
                                <button type="button"
                                        class="btn btn-garis btn-kecil btn-ubah-pemilih"
                                        data-id="<?= (int)$p['id'] ?>"
                                        data-nama="<?= e($p['nama']) ?>"
                                        data-kelas="<?= e($p['kelas']) ?>"
                                        data-token="<?= e($p['token']) ?>"
                                        data-rfid="<?= e($p['rfid_uid'] ?? '') ?>">
                                    <?= ikon('edit', 14) ?> Ubah
                                </button>
                                <a href="daftar_rfid.php?id=<?= (int)$p['id'] ?>" class="btn btn-garis btn-kecil">RFID</a>
                                <form method="post" onsubmit="return confirm('Hapus pemilih ini?');">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                    <button type="submit" class="btn btn-bahaya btn-kecil">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal-latar <?= $edit_data ? 'tampil' : '' ?>" id="modalPemilih" role="dialog" aria-modal="true" aria-labelledby="judulModalPemilih">
    <div class="modal-kotak" style="max-width: 480px; max-height: 90vh; overflow-y: auto;">
        <div class="kepala-aksi" style="margin-bottom: 10px;">
            <h3 id="judulModalPemilih" style="margin: 0;"><?= $edit_data ? 'Ubah Data Pemilih' : 'Tambah Pemilih' ?></h3>
            <button type="button" class="btn btn-garis btn-kecil" id="btnTutupModalPemilih" aria-label="Tutup">&times;</button>
        </div>

        <form method="post" autocomplete="off">
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id" id="pemilih_id" value="<?= (int)($edit_data['id'] ?? 0) ?>">

            <label for="nama">Nama Siswa</label>
            <input type="text" id="nama" name="nama" value="<?= e($edit_data['nama'] ?? '') ?>" required>

            <label for="kelas">Kelas</label>
            <input type="text" id="kelas" name="kelas" placeholder="Contoh: XII RPL 1" value="<?= e($edit_data['kelas'] ?? '') ?>" required>

            <label for="token">Token Unik (kosongkan untuk buat otomatis)</label>
            <input type="text" id="token" name="token" placeholder="Contoh: EV001A" value="<?= e($edit_data['token'] ?? '') ?>">

            <label for="rfid_uid">UID RFID (opsional)</label>
            <input type="text" id="rfid_uid" name="rfid_uid" placeholder="Tempelkan kartu atau kosongkan" value="<?= e($edit_data['rfid_uid'] ?? '') ?>">

            <div class="modal-aksi" style="margin-top: 18px;">
                <button type="button" class="btn btn-garis" id="btnBatalModalPemilih">Batal</button>
                <button type="submit" class="btn btn-utama" id="btnSimpanPemilih"><?= $edit_data ? 'Simpan Perubahan' : 'Tambah Pemilih' ?></button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        var modal = document.getElementById('modalPemilih');
        var judul = document.getElementById('judulModalPemilih');
        var btnSimpan = document.getElementById('btnSimpanPemilih');
        var inputId = document.getElementById('pemilih_id');
        var inputNama = document.getElementById('nama');
        var inputKelas = document.getElementById('kelas');
        var inputToken = document.getElementById('token');
        var inputRfid = document.getElementById('rfid_uid');

        function bukaModal() {
            modal.classList.add('tampil');
        }
        function tutupModal() {
            modal.classList.remove('tampil');
        }

        document.getElementById('btnTambahPemilih').addEventListener('click', function () {
            judul.textContent = 'Tambah Pemilih';
            btnSimpan.textContent = 'Tambah Pemilih';
            inputId.value = '0';
            inputNama.value = '';
            inputKelas.value = '';
            inputToken.value = '';
            inputRfid.value = '';
            bukaModal();
        });

        document.querySelectorAll('.btn-ubah-pemilih').forEach(function (btn) {
            btn.addEventListener('click', function () {
                judul.textContent = 'Ubah Data Pemilih';
                btnSimpan.textContent = 'Simpan Perubahan';
                inputId.value = this.dataset.id;
                inputNama.value = this.dataset.nama;
                inputKelas.value = this.dataset.kelas;
                inputToken.value = this.dataset.token;
                inputRfid.value = this.dataset.rfid;
                bukaModal();
            });
        });

        document.getElementById('btnTutupModalPemilih').addEventListener('click', tutupModal);
        document.getElementById('btnBatalModalPemilih').addEventListener('click', tutupModal);
        modal.addEventListener('click', function (e) {
            if (e.target === modal) tutupModal();
        });
    })();
</script>
<?php require '_footer.php'; ?>
