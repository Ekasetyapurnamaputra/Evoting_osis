<?php
require '_auth.php';

// Statistik (Langkah 15)
$total_pemilih = (int)$koneksi->query('SELECT COUNT(*) FROM pemilih')->fetch_row()[0];
$sudah_memilih = (int)$koneksi->query('SELECT COUNT(*) FROM pemilih WHERE status_memilih = 1')->fetch_row()[0];
$belum_memilih = $total_pemilih - $sudah_memilih;
$total_suara   = (int)$koneksi->query('SELECT COUNT(*) FROM suara')->fetch_row()[0];
$partisipasi   = $total_pemilih > 0 ? round($sudah_memilih / $total_pemilih * 100, 1) : 0;

$baris  = $koneksi->query('SELECT status_pemilihan FROM pengaturan LIMIT 1')->fetch_row();
$status = $baris[0] ?? 'ditutup';

$judul    = 'Dashboard';
$subjudul = 'Ringkasan jalannya pemilihan.';
$menu     = 'dashboard';
require '_header.php';
?>

<?php if ($status === 'dibuka'): ?>
    <div class="banner buka">
        <span class="titik"></span>
        <div class="teks"><b>Pemilihan sedang dibuka</b>Siswa bisa login dan memberikan suara.</div>
        <a href="pengaturan.php" class="btn btn-garis">Atur pemilihan</a>
    </div>
<?php else: ?>
    <div class="banner tutup">
        <span class="titik"></span>
        <div class="teks"><b>Pemilihan ditutup</b>Siswa tidak bisa memberikan suara. Hasil sudah bisa dilihat.</div>
        <a href="hasil.php" class="btn btn-utama">Lihat quick count</a>
    </div>
<?php endif; ?>

<div class="baris dua-kolom">
    <section class="panel">
        <h2>Partisipasi pemilih</h2>
        <?php if ($total_pemilih === 0): ?>
            <p class="kosong">Belum ada data pemilih. Tambahkan siswa di menu Pemilih untuk mulai.</p>
        <?php else: ?>
            <div class="partisipasi">
                <div class="cincin" style="--p: <?= $partisipasi ?>"><span><?= number_format($partisipasi, 1, ',', '.') ?>%</span></div>
                <div>
                    <strong><?= $sudah_memilih ?> dari <?= $total_pemilih ?> pemilih</strong>
                    <p>sudah menggunakan hak pilihnya.</p>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <div class="grid-statistik">
        <div class="stat"><span class="lencana l-ink"><?= ikon('pemilih', 22) ?></span><div><span class="angka"><?= $total_pemilih ?></span><span class="label">Total pemilih</span></div></div>
        <div class="stat"><span class="lencana l-biru"><?= ikon('suara', 22) ?></span><div><span class="angka"><?= $total_suara ?></span><span class="label">Suara masuk</span></div></div>
        <div class="stat"><span class="lencana l-hijau"><?= ikon('sudah', 22) ?></span><div><span class="angka"><?= $sudah_memilih ?></span><span class="label">Sudah memilih</span></div></div>
        <div class="stat"><span class="lencana l-kuning"><?= ikon('belum', 22) ?></span><div><span class="angka"><?= $belum_memilih ?></span><span class="label">Belum memilih</span></div></div>
    </div>
</div>
<?php require '_footer.php'; ?>
