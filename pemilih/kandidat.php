<?php
// Langkah 11 & 12: Session pemilih + Bilik suara digital
require __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['pemilih_id'])) {
    header('Location: ../login_pemilih.php');
    exit;
}

$pemilih_id = (int)$_SESSION['pemilih_id'];

$baris       = $koneksi->query('SELECT status_pemilihan, batas_waktu FROM pengaturan LIMIT 1')->fetch_assoc();
$status      = $baris['status_pemilihan'] ?? 'ditutup';
$batas_waktu = $baris['batas_waktu'] ?? null;

$stmt = $koneksi->prepare('SELECT id, nama, kelas, status_memilih FROM pemilih WHERE id = ?');
$stmt->bind_param('i', $pemilih_id);
$stmt->execute();
$pemilih = $stmt->get_result()->fetch_assoc();
$stmt->close();

$blokir = '';
if (!$pemilih) {
    $blokir = 'Data pemilih tidak ditemukan.';
} elseif ($status !== 'dibuka' || ($batas_waktu && time() > strtotime($batas_waktu))) {
    $blokir = 'Pemilihan sedang ditutup atau tenggang waktu voting telah berakhir.';
} elseif ((int)$pemilih['status_memilih'] === 1) {
    $blokir = 'Anda sudah menggunakan hak pilih.';
}

$kandidat = [];
if ($blokir === '') {
    $res = $koneksi->query('SELECT id, nomor_urut, nama, kelas, foto, visi, misi FROM kandidat ORDER BY nomor_urut ASC');
    while ($row = $res->fetch_assoc()) {
        $kandidat[] = $row;
    }
}
?>
<?php require_once __DIR__ . '/../assets/ui.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bilik Suara Digital - E-Voting</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="halaman-bilik">
<header class="bilik-header">
    <div class="merek">
        <?= ui_lambang('../', 44) ?>
        <span class="merek-teks"><b>EVOTING OSIS</b><small>SMK PGRI 2 Ponorogo</small></span>
    </div>
    <div class="bilik-user">
        <div class="chip-pemilih">
            <span class="avatar"><?= e(ui_inisial($_SESSION['pemilih_nama'] ?? '')) ?></span>
            <span class="t"><b><?= e($_SESSION['pemilih_nama'] ?? '') ?></b><small><?= e($_SESSION['pemilih_kelas'] ?? '') ?></small></span>
        </div>
        <a href="../logout.php" class="btn btn-garis btn-kecil"><?= ikon('keluar', 15) ?> Keluar</a>
    </div>
</header>

<main class="bilik-konten">
    <?php if ($blokir !== ''): ?>
        <div class="panel" style="margin-top: 32px;">
            <div class="alert alert-error"><?= e($blokir) ?></div>
            <a href="../logout.php" class="btn btn-utama">Kembali ke Halaman Login</a>
        </div>
    <?php elseif (empty($kandidat)): ?>
        <div class="panel" style="margin-top: 32px;">
            <p class="kosong">Belum ada kandidat yang terdaftar. Silakan hubungi panitia pemilihan.</p>
        </div>
    <?php else: ?>
        <section class="sapaan-bilik">
            <?= ui_gedung('../') ?>
            <div class="sapaan-teks">
                <h1>Halo, <?= e($_SESSION['pemilih_nama'] ?? '') ?>!</h1>
                <p>Anda hanya dapat memilih <strong>satu kandidat</strong>. Pilihan bersifat rahasia dan tidak dapat diubah setelah dikonfirmasi.</p>
            </div>
            <?php if ($batas_waktu): ?>
                <div class="hitung-mundur" id="hitungMundur" role="timer" aria-live="off">
                    <span class="hm-label" id="hmLabel">Waktu pemilihan berakhir dalam</span>
                    <div class="hm-angka">
                        <div><b id="hmJam">--</b><small>Jam</small></div>
                        <i>:</i>
                        <div><b id="hmMenit">--</b><small>Menit</small></div>
                        <i>:</i>
                        <div><b id="hmDetik">--</b><small>Detik</small></div>
                    </div>
                    <span class="hm-batas">Ditutup: <?= e(date('d/m/Y H:i', strtotime($batas_waktu))) ?></span>
                </div>
                <script>
                    (function () {
                        var target = new Date(<?= json_encode(date('c', strtotime($batas_waktu))) ?>).getTime();
                        var wadah = document.getElementById('hitungMundur');
                        var label = document.getElementById('hmLabel');
                        var jam = document.getElementById('hmJam');
                        var menit = document.getElementById('hmMenit');
                        var detik = document.getElementById('hmDetik');
                        var timer;
                        function dua(n) { return n < 10 ? '0' + n : String(n); }
                        function update() {
                            var diff = target - Date.now();
                            if (diff <= 0) {
                                jam.textContent = menit.textContent = detik.textContent = '00';
                                label.textContent = 'Waktu pemilihan telah berakhir';
                                wadah.classList.add('habis');
                                clearInterval(timer);
                                return;
                            }
                            jam.textContent = dua(Math.floor(diff / 3600000));
                            menit.textContent = dua(Math.floor((diff % 3600000) / 60000));
                            detik.textContent = dua(Math.floor((diff % 60000) / 1000));
                        }
                        update();
                        timer = setInterval(update, 1000);
                    })();
                </script>
            <?php endif; ?>
        </section>

        <div class="status-ganda">
            <div class="kartu-status">
                <span class="bulat hijau"><?= ui_ikon('ok', 28) ?></span>
                <div>
                    <small>Status pemilihan</small>
                    <strong class="hijau">Sedang Berlangsung</strong>
                    <span class="ket">Ayo gunakan hak suara kamu sekarang!</span>
                </div>
            </div>
            <div class="kartu-status">
                <span class="bulat emas"><?= ikon('pemilih', 28) ?></span>
                <div>
                    <small>Status suara Anda</small>
                    <strong class="merah">Belum Memilih</strong>
                    <span class="ket">Hak pilih Anda hanya dapat digunakan satu kali.</span>
                </div>
            </div>
        </div>

        <div class="bilik-judul">
            <h2>Pilih Kandidat Ketua Organisasi</h2>
            <p>Pilih salah satu kandidat di bawah ini. Anda akan diminta konfirmasi sebelum suara dikirim.</p>
        </div>

        <div class="grid-kandidat">
            <?php foreach ($kandidat as $k):
                $foto_path = __DIR__ . '/../uploads/kandidat/' . ($k['foto'] ?? '');
                $ada_foto  = !empty($k['foto']) && is_file($foto_path);
                $inisial   = strtoupper(substr(trim($k['nama']), 0, 2));
                $ada_vm    = trim((string)($k['visi'] ?? '')) !== '' || trim((string)($k['misi'] ?? '')) !== '';
            ?>
                <article class="kartu-kandidat">
                    <div class="kartu-foto">
                        <span class="nomor-urut"><?= sprintf('%02d', (int)$k['nomor_urut']) ?></span>
                        <?php if ($ada_foto): ?>
                            <img src="../uploads/kandidat/<?= e($k['foto']) ?>" alt="Foto <?= e($k['nama']) ?>">
                        <?php else: ?>
                            <span class="inisial-besar"><?= e($inisial) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="kartu-isi">
                        <h3><?= e($k['nama']) ?></h3>
                        <div class="kelas"><?= e($k['kelas']) ?></div>

                        <?php if (trim((string)($k['visi'] ?? '')) !== ''): ?>
                            <p class="slogan">“<?= e($k['visi']) ?>”</p>
                        <?php endif; ?>

                        <?php if ($ada_vm): ?>
                            <details class="vm-rinci">
                                <summary>Lihat visi &amp; misi</summary>
                                <div class="vm-label">Visi</div>
                                <p class="vm-teks"><?= e($k['visi'] ?: '-') ?></p>
                                <div class="vm-label">Misi</div>
                                <p class="vm-teks"><?= e($k['misi'] ?: '-') ?></p>
                            </details>
                        <?php endif; ?>
                    </div>
                    <div class="kartu-aksi">
                        <button type="button"
                                class="btn btn-utama btn-penuh btn-pilih"
                                data-id="<?= (int)$k['id'] ?>"
                                data-nomor="<?= (int)$k['nomor_urut'] ?>"
                                data-nama="<?= e($k['nama']) ?>"
                                aria-label="Pilih kandidat nomor <?= (int)$k['nomor_urut'] ?>, <?= e($k['nama']) ?>">
                            <?= ikon('coblos', 18) ?> Pilih Kandidat
                        </button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<div class="modal-latar" id="modalKonfirmasi" role="dialog" aria-modal="true" aria-labelledby="modalJudul">
    <div class="modal-kotak">
        <div class="modal-ikon"><?= ikon('coblos', 30) ?></div>
        <h3 id="modalJudul">Konfirmasi Pilihan Anda</h3>
        <p id="modalPesan">Apakah Anda yakin memilih kandidat ini? Hak pilih hanya dapat digunakan satu kali.</p>
        <form method="post" action="simpan_suara.php" id="formSuara">
            <input type="hidden" name="id_kandidat" id="inputKandidatId" value="">
            <div class="modal-aksi">
                <button type="button" class="btn btn-garis" id="btnBatal">Batal</button>
                <button type="submit" class="btn btn-utama">Ya, Kirim Suara</button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        var modal = document.getElementById('modalKonfirmasi');
        var pesan = document.getElementById('modalPesan');
        var inputId = document.getElementById('inputKandidatId');
        var btnBatal = document.getElementById('btnBatal');

        document.querySelectorAll('.btn-pilih').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                bukaKonfirmasi(this);
            });
        });

        document.querySelectorAll('.kartu-kandidat').forEach(function (kartu) {
            kartu.addEventListener('click', function (e) {
                // Rincian visi & misi boleh dibuka tanpa memicu konfirmasi
                if (e.target.closest('details')) return;
                var btn = this.querySelector('.btn-pilih');
                if (btn) bukaKonfirmasi(btn);
            });
        });

        function bukaKonfirmasi(btn) {
            document.querySelectorAll('.kartu-kandidat').forEach(function (k) { k.classList.remove('terpilih'); });
            var kartu = btn.closest('.kartu-kandidat');
            if (kartu) kartu.classList.add('terpilih');
            inputId.value = btn.dataset.id;
            pesan.textContent = 'Anda akan memilih Kandidat Nomor ' + btn.dataset.nomor + ' (' + btn.dataset.nama + '). Hak pilih hanya dapat digunakan satu kali. Lanjutkan?';
            modal.classList.add('tampil');
        }

        btnBatal.addEventListener('click', function () {
            modal.classList.remove('tampil');
        });

        modal.addEventListener('click', function (e) {
            if (e.target === modal) modal.classList.remove('tampil');
        });
    })();
</script>
</body>
</html>
