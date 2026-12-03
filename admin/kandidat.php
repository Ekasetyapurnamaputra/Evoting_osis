<?php
// Langkah 6: Manajemen kandidat (CRUD + upload foto)
require '_auth.php';

$sukses = '';
$error  = '';
$folder_upload = __DIR__ . '/../uploads/kandidat/';
if (!is_dir($folder_upload)) {
    mkdir($folder_upload, 0777, true);
}

function unggah_foto_kandidat($field, $folder_upload, &$error) {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        $error = 'Gagal mengunggah file foto.';
        return false;
    }
    $ekstensi_valid = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $ekstensi_valid, true)) {
        $error = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';
        return false;
    }
    if ($_FILES[$field]['size'] > 2 * 1024 * 1024) {
        $error = 'Ukuran foto maksimal 2 MB.';
        return false;
    }
    $nama_baru = 'kandidat_' . uniqid('', true) . '.' . $ext;
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $folder_upload . $nama_baru)) {
        $error = 'Tidak dapat menyimpan file foto ke server.';
        return false;
    }
    return $nama_baru;
}

// Proses POST (tambah, ubah, hapus)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $koneksi->prepare('SELECT foto FROM kandidat WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $lama = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $stmt = $koneksi->prepare('DELETE FROM kandidat WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();

            if (!empty($lama['foto']) && is_file($folder_upload . $lama['foto'])) {
                unlink($folder_upload . $lama['foto']);
            }
            $sukses = 'Kandidat berhasil dihapus.';
        } catch (mysqli_sql_exception $ex) {
            if ((int)$ex->getCode() === 1451) {
                $error = 'Kandidat tidak dapat dihapus karena sudah memiliki suara.';
            } else {
                $error = 'Gagal menghapus kandidat.';
            }
        }
    } elseif ($aksi === 'simpan') {
        $id         = (int)($_POST['id'] ?? 0);
        $nomor_urut = (int)($_POST['nomor_urut'] ?? 0);
        $nama       = trim($_POST['nama'] ?? '');
        $kelas      = trim($_POST['kelas'] ?? '');
        $visi       = trim($_POST['visi'] ?? '');
        $misi       = trim($_POST['misi'] ?? '');

        if ($nomor_urut <= 0 || $nama === '' || $kelas === '') {
            $error = 'Nomor urut, nama, dan kelas wajib diisi.';
        } else {
            $foto_baru = unggah_foto_kandidat('foto', $folder_upload, $error);
            if ($foto_baru !== false) {
                try {
                    if ($id > 0) {
                        if ($foto_baru !== null) {
                            $stmt = $koneksi->prepare('SELECT foto FROM kandidat WHERE id = ?');
                            $stmt->bind_param('i', $id);
                            $stmt->execute();
                            $lama = $stmt->get_result()->fetch_assoc();
                            $stmt->close();

                            $stmt = $koneksi->prepare('UPDATE kandidat SET nomor_urut = ?, nama = ?, kelas = ?, foto = ?, visi = ?, misi = ? WHERE id = ?');
                            $stmt->bind_param('isssssi', $nomor_urut, $nama, $kelas, $foto_baru, $visi, $misi, $id);
                            $stmt->execute();
                            $stmt->close();

                            if (!empty($lama['foto']) && is_file($folder_upload . $lama['foto'])) {
                                unlink($folder_upload . $lama['foto']);
                            }
                        } else {
                            $stmt = $koneksi->prepare('UPDATE kandidat SET nomor_urut = ?, nama = ?, kelas = ?, visi = ?, misi = ? WHERE id = ?');
                            $stmt->bind_param('issssi', $nomor_urut, $nama, $kelas, $visi, $misi, $id);
                            $stmt->execute();
                            $stmt->close();
                        }
                        $sukses = 'Data kandidat berhasil diperbarui.';
                    } else {
                        $stmt = $koneksi->prepare('INSERT INTO kandidat (nomor_urut, nama, kelas, foto, visi, misi) VALUES (?, ?, ?, ?, ?, ?)');
                        $stmt->bind_param('isssss', $nomor_urut, $nama, $kelas, $foto_baru, $visi, $misi);
                        $stmt->execute();
                        $stmt->close();
                        $sukses = 'Kandidat baru berhasil ditambahkan.';
                    }
                } catch (mysqli_sql_exception $ex) {
                    if ($foto_baru !== null && is_file($folder_upload . $foto_baru)) {
                        unlink($folder_upload . $foto_baru);
                    }
                    if ((int)$ex->getCode() === 1062) {
                        $error = 'Nomor urut sudah digunakan oleh kandidat lain.';
                    } else {
                        $error = 'Gagal menyimpan data kandidat.';
                    }
                }
            }
        }
    }
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $koneksi->prepare('SELECT * FROM kandidat WHERE id = ?');
    $stmt->bind_param('i', $edit_id);
    $stmt->execute();
    $edit_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$daftar_kandidat = [];
$res = $koneksi->query('SELECT * FROM kandidat ORDER BY nomor_urut ASC');
while ($row = $res->fetch_assoc()) {
    $daftar_kandidat[] = $row;
}

$judul    = 'Kelola Kandidat';
$subjudul = 'Tambah, ubah, atau hapus data kandidat ketua organisasi (minimal 3 kandidat).';
$menu     = 'kandidat';
require '_header.php';
?>

<?php if ($sukses): ?><div class="alert alert-sukses"><?= e($sukses) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<section class="panel">
    <div class="kepala-aksi">
        <div class="aksi-baris">
            <h2>Daftar Kandidat (<?= count($daftar_kandidat) ?>)</h2>
            <?php if (count($daftar_kandidat) < 3): ?>
                <span class="badge badge-kuning">Minimal 3 kandidat</span>
            <?php else: ?>
                <span class="badge badge-hijau">Siap pemilihan</span>
            <?php endif; ?>
        </div>
        <button type="button" class="btn btn-utama" id="btnTambahKandidat">
            <?= ikon('tambah', 18) ?> Tambah Kandidat
        </button>
    </div>

    <?php if (empty($daftar_kandidat)): ?>
        <p class="kosong">Belum ada kandidat. Klik tombol <strong>Tambah Kandidat</strong> untuk menambahkan.</p>
    <?php else: ?>
        <div class="grid-kandidat grid-kandidat-admin">
            <?php foreach ($daftar_kandidat as $k):
                $ada_foto = !empty($k['foto']) && is_file($folder_upload . $k['foto']);
                $inisial  = strtoupper(substr(trim($k['nama']), 0, 2));
            ?>
                <article class="kartu-kandidat" style="cursor: default;">
                    <div class="kartu-foto" style="aspect-ratio: auto; height: 150px;">
                        <span class="nomor-urut" style="min-width: 36px; height: 36px; font-size: 15px; border-radius: 11px;"><?= (int)$k['nomor_urut'] ?></span>
                        <?php if ($ada_foto): ?>
                            <img src="../uploads/kandidat/<?= e($k['foto']) ?>" alt="Foto <?= e($k['nama']) ?>">
                        <?php else: ?>
                            <span class="inisial-besar" style="font-size: 44px;"><?= e($inisial) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="kartu-isi" style="padding: 14px 16px 6px;">
                        <h3 style="font-size: 17px;"><?= e($k['nama']) ?></h3>
                        <div class="kelas" style="font-size: 13px; margin-bottom: 8px;"><?= e($k['kelas']) ?></div>

                        <details class="vm-rinci">
                            <summary>Lihat Visi &amp; Misi</summary>
                            <div class="vm-label">Visi</div>
                            <p class="vm-teks" style="font-size: 13px;"><?= e($k['visi'] ?: '-') ?></p>

                            <div class="vm-label">Misi</div>
                            <p class="vm-teks" style="font-size: 13px;"><?= e($k['misi'] ?: '-') ?></p>
                        </details>
                    </div>
                    <div class="kartu-aksi" style="padding: 6px 16px 16px;">
                        <div class="aksi-baris" style="width: 100%;">
                            <button type="button"
                                    class="btn btn-garis btn-kecil btn-ubah-kandidat"
                                    style="flex: 1;"
                                    data-id="<?= (int)$k['id'] ?>"
                                    data-nomor="<?= (int)$k['nomor_urut'] ?>"
                                    data-nama="<?= e($k['nama']) ?>"
                                    data-kelas="<?= e($k['kelas']) ?>"
                                    data-visi="<?= e($k['visi'] ?? '') ?>"
                                    data-misi="<?= e($k['misi'] ?? '') ?>">
                                <?= ikon('edit', 14) ?> Ubah
                            </button>
                            <form method="post" style="flex: 1;" onsubmit="return confirm('Hapus kandidat ini?');">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                                <button type="submit" class="btn btn-bahaya btn-kecil btn-penuh">
                                    <?= ikon('hapus', 14) ?> Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<div class="modal-latar <?= $edit_data ? 'tampil' : '' ?>" id="modalKandidat" role="dialog" aria-modal="true" aria-labelledby="judulModalKandidat">
    <div class="modal-kotak" style="max-width: 520px; max-height: 90vh; overflow-y: auto;">
        <div class="kepala-aksi" style="margin-bottom: 10px;">
            <h3 id="judulModalKandidat" style="margin: 0;"><?= $edit_data ? 'Ubah Kandidat' : 'Tambah Kandidat' ?></h3>
            <button type="button" class="btn btn-garis btn-kecil" id="btnTutupModal" aria-label="Tutup">&times;</button>
        </div>

        <form method="post" enctype="multipart/form-data" id="formKandidat">
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id" id="kandidat_id" value="<?= (int)($edit_data['id'] ?? 0) ?>">

            <label for="nomor_urut">Nomor Urut</label>
            <input type="number" id="nomor_urut" name="nomor_urut" min="1" value="<?= e($edit_data['nomor_urut'] ?? (count($daftar_kandidat) + 1)) ?>" required>

            <label for="nama">Nama Kandidat</label>
            <input type="text" id="nama" name="nama" value="<?= e($edit_data['nama'] ?? '') ?>" required>

            <label for="kelas">Kelas</label>
            <input type="text" id="kelas" name="kelas" placeholder="Contoh: XII RPL 1" value="<?= e($edit_data['kelas'] ?? '') ?>" required>

            <label for="foto" id="labelFoto">Foto Kandidat <?= $edit_data ? '(kosongkan jika tidak diganti)' : '(opsional)' ?></label>
            <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp">

            <label for="visi">Visi</label>
            <textarea id="visi" name="visi" rows="2"><?= e($edit_data['visi'] ?? '') ?></textarea>

            <label for="misi">Misi</label>
            <textarea id="misi" name="misi" rows="3"><?= e($edit_data['misi'] ?? '') ?></textarea>

            <div class="modal-aksi" style="margin-top: 18px;">
                <button type="button" class="btn btn-garis" id="btnBatalModal">Batal</button>
                <button type="submit" class="btn btn-utama" id="btnSimpanKandidat"><?= $edit_data ? 'Simpan Perubahan' : 'Tambah Kandidat' ?></button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        var modal = document.getElementById('modalKandidat');
        var judul = document.getElementById('judulModalKandidat');
        var btnSimpan = document.getElementById('btnSimpanKandidat');
        var labelFoto = document.getElementById('labelFoto');
        var inputId = document.getElementById('kandidat_id');
        var inputNomor = document.getElementById('nomor_urut');
        var inputNama = document.getElementById('nama');
        var inputKelas = document.getElementById('kelas');
        var inputFoto = document.getElementById('foto');
        var inputVisi = document.getElementById('visi');
        var inputMisi = document.getElementById('misi');
        var nomorBerikutnya = <?= count($daftar_kandidat) + 1 ?>;

        function bukaModal() {
            modal.classList.add('tampil');
        }
        function tutupModal() {
            modal.classList.remove('tampil');
        }

        document.getElementById('btnTambahKandidat').addEventListener('click', function () {
            judul.textContent = 'Tambah Kandidat';
            btnSimpan.textContent = 'Tambah Kandidat';
            labelFoto.textContent = 'Foto Kandidat (opsional)';
            inputId.value = '0';
            inputNomor.value = nomorBerikutnya;
            inputNama.value = '';
            inputKelas.value = '';
            inputFoto.value = '';
            inputVisi.value = '';
            inputMisi.value = '';
            bukaModal();
        });

        document.querySelectorAll('.btn-ubah-kandidat').forEach(function (btn) {
            btn.addEventListener('click', function () {
                judul.textContent = 'Ubah Kandidat';
                btnSimpan.textContent = 'Simpan Perubahan';
                labelFoto.textContent = 'Foto Kandidat (kosongkan jika tidak diganti)';
                inputId.value = this.dataset.id;
                inputNomor.value = this.dataset.nomor;
                inputNama.value = this.dataset.nama;
                inputKelas.value = this.dataset.kelas;
                inputFoto.value = '';
                inputVisi.value = this.dataset.visi;
                inputMisi.value = this.dataset.misi;
                bukaModal();
            });
        });

        document.getElementById('btnTutupModal').addEventListener('click', tutupModal);
        document.getElementById('btnBatalModal').addEventListener('click', tutupModal);
        modal.addEventListener('click', function (e) {
            if (e.target === modal) tutupModal();
        });
    })();
</script>
<?php require '_footer.php'; ?>
