<?php
require '_auth.php';

function ambil_data_realtime($koneksi) {
    $total_pemilih = (int)$koneksi->query('SELECT COUNT(*) FROM pemilih')->fetch_row()[0];
    $sudah_memilih = (int)$koneksi->query('SELECT COUNT(*) FROM pemilih WHERE status_memilih = 1')->fetch_row()[0];
    $belum_memilih = $total_pemilih - $sudah_memilih;
    $total_suara   = (int)$koneksi->query('SELECT COUNT(*) FROM suara')->fetch_row()[0];
    $partisipasi   = $total_pemilih > 0 ? round($sudah_memilih / $total_pemilih * 100, 1) : 0;

    $kandidat = [];
    $sql = 'SELECT k.id, k.nomor_urut, k.nama, k.kelas, COUNT(s.id) AS jumlah_suara
            FROM kandidat k
            LEFT JOIN suara s ON s.id_kandidat = k.id
            GROUP BY k.id
            ORDER BY jumlah_suara DESC, k.nomor_urut ASC';
    $res = $koneksi->query($sql);
    while ($row = $res->fetch_assoc()) {
        $suara = (int)$row['jumlah_suara'];
        $kandidat[] = [
            'id'           => (int)$row['id'],
            'nomor_urut'   => (int)$row['nomor_urut'],
            'nama'         => $row['nama'],
            'kelas'        => $row['kelas'],
            'jumlah_suara' => $suara,
            'persen'       => $total_suara > 0 ? round($suara * 100 / $total_suara, 1) : 0,
        ];
    }

    return [
        'total_pemilih' => $total_pemilih,
        'sudah_memilih' => $sudah_memilih,
        'belum_memilih' => $belum_memilih,
        'total_suara'   => $total_suara,
        'partisipasi'   => $partisipasi,
        'kandidat'      => $kandidat,
    ];
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'realtime') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(ambil_data_realtime($koneksi), JSON_UNESCAPED_UNICODE);
    exit;
}

$data          = ambil_data_realtime($koneksi);
$total_pemilih = $data['total_pemilih'];
$sudah_memilih = $data['sudah_memilih'];
$belum_memilih = $data['belum_memilih'];
$total_suara   = $data['total_suara'];
$partisipasi   = $data['partisipasi'];
$kandidat      = $data['kandidat'];

$baris  = $koneksi->query('SELECT status_pemilihan FROM pengaturan LIMIT 1')->fetch_row();
$status = $baris[0] ?? 'ditutup';

$judul    = 'Dashboard';
$subjudul = 'Kelola sistem e-voting OSIS dengan mudah dan efisien.';
$menu     = 'dashboard';
$sapa     = 'Selamat Datang, ' . ucfirst($_SESSION['admin_username'] ?? 'Admin');
require '_header.php';
?>

<?php if ($status === 'dibuka'): ?>
    <div class="banner buka">
        <span class="titik"></span>
        <div class="teks"><b>Pemilihan sedang berlangsung</b>Siswa bisa login dan memberikan suara. Data perolehan suara di bawah diperbarui secara real-time.</div>
        <a href="pengaturan.php" class="btn btn-garis">Atur pemilihan</a>
    </div>
<?php else: ?>
    <div class="banner tutup">
        <span class="titik"></span>
        <div class="teks"><b>Pemilihan ditutup</b>Siswa tidak bisa memberikan suara. Hasil sudah bisa dilihat.</div>
        <a href="hasil.php" class="btn btn-utama">Lihat hasil pemilihan</a>
    </div>
<?php endif; ?>

<div class="grid-statistik">
    <div class="stat">
        <span class="lencana l-ink"><?= ikon('pemilih', 24) ?></span>
        <div><span class="label">Total pemilih</span><span class="angka" id="rtTotalPemilih"><?= $total_pemilih ?></span><span class="catatan">siswa terdaftar</span></div>
    </div>
    <div class="stat">
        <span class="lencana l-biru"><?= ikon('suara', 24) ?></span>
        <div><span class="label">Suara masuk</span><span class="angka" id="rtTotalSuara"><?= $total_suara ?></span><span class="catatan">tercatat di sistem</span></div>
    </div>
    <div class="stat">
        <span class="lencana l-hijau"><?= ikon('sudah', 24) ?></span>
        <div><span class="label">Sudah memilih</span><span class="angka" id="rtSudahMemilih"><?= $sudah_memilih ?></span><span class="catatan" id="rtPartisipasiTeks">partisipasi <?= number_format($partisipasi, 1, ',', '.') ?>%</span></div>
    </div>
    <div class="stat">
        <span class="lencana l-kuning"><?= ikon('belum', 24) ?></span>
        <div><span class="label">Belum memilih</span><span class="angka" id="rtBelumMemilih"><?= $belum_memilih ?></span><span class="catatan">masih menunggu</span></div>
    </div>
</div>

<section class="panel" style="margin-bottom: 18px;">
    <div class="kepala-aksi">
        <h2>Perolehan Suara Kandidat (Real-Time)</h2>
        <span class="badge badge-hijau">Live setiap 5 detik</span>
    </div>
    <div class="grafik-baris" id="rtDaftarKandidat">
        <?php if (empty($kandidat)): ?>
            <p class="kosong">Belum ada data kandidat.</p>
        <?php else: ?>
            <?php foreach ($kandidat as $k): ?>
                <div class="grafik-item">
                    <div class="grafik-info">
                        <span><strong>No. <?= (int)$k['nomor_urut'] ?></strong> <?= e($k['nama']) ?> <small class="kosong">(<?= e($k['kelas']) ?>)</small></span>
                        <span><strong><?= $k['jumlah_suara'] ?></strong> suara (<?= number_format($k['persen'], 1, ',', '.') ?>%)</span>
                    </div>
                    <div class="grafik-rel">
                        <div class="grafik-isi" style="width: <?= $k['persen'] ?>%"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<div class="baris dua-kolom">
    <section class="panel">
        <h2>Partisipasi pemilih</h2>
        <?php if ($total_pemilih === 0): ?>
            <p class="kosong">Belum ada data pemilih. Tambahkan siswa di menu Kelola Pemilih untuk mulai.</p>
        <?php else: ?>
            <div class="partisipasi">
                <div class="cincin" id="rtCincin" style="--p: <?= $partisipasi ?>"><span id="rtCincinPersen"><?= number_format($partisipasi, 1, ',', '.') ?>%</span></div>
                <div>
                    <strong id="rtPartisipasiJudul"><?= $sudah_memilih ?> dari <?= $total_pemilih ?> pemilih</strong>
                    <p>sudah menggunakan hak pilihnya.</p>
                    <div class="legenda">
                        <span><i></i><span id="rtLegendaSudah">Sudah memilih (<?= $sudah_memilih ?>)</span></span>
                        <span><i class="abu"></i><span id="rtLegendaBelum">Belum memilih (<?= $belum_memilih ?>)</span></span>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Akses cepat</h2>
        <nav class="pintasan" aria-label="Akses cepat">
            <a href="pemilih.php"><span class="ikon-kecil"><?= ikon('pemilih', 20) ?></span><span>Kelola pemilih<small>Data siswa, token, dan kartu RFID</small></span><span class="panah"><?= ui_ikon('panah', 18) ?></span></a>
            <a href="kandidat.php"><span class="ikon-kecil"><?= ikon('kandidat', 20) ?></span><span>Kelola kandidat<small>Foto, visi, dan misi kandidat</small></span><span class="panah"><?= ui_ikon('panah', 18) ?></span></a>
            <a href="pengaturan.php"><span class="ikon-kecil"><?= ikon('pengaturan', 20) ?></span><span>Pengaturan pemilihan<small>Buka, tutup, dan batas waktu</small></span><span class="panah"><?= ui_ikon('panah', 18) ?></span></a>
        </nav>
    </section>
</div>

<script>
    (function () {
        function esc(str) {
            var d = document.createElement('div');
            d.textContent = str;
            return d.innerHTML;
        }
        function fmtPersen(val) {
            return Number(val).toFixed(1).replace('.', ',') + '%';
        }
        function segarkan() {
            fetch('dashboard.php?ajax=realtime', { cache: 'no-store' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (d) {
                    if (!d) return;
                    document.getElementById('rtTotalPemilih').textContent = d.total_pemilih;
                    document.getElementById('rtTotalSuara').textContent = d.total_suara;
                    document.getElementById('rtSudahMemilih').textContent = d.sudah_memilih;
                    document.getElementById('rtBelumMemilih').textContent = d.belum_memilih;
                    document.getElementById('rtPartisipasiTeks').textContent = 'partisipasi ' + fmtPersen(d.partisipasi);

                    var cincin = document.getElementById('rtCincin');
                    if (cincin) {
                        cincin.style.setProperty('--p', d.partisipasi);
                        document.getElementById('rtCincinPersen').textContent = fmtPersen(d.partisipasi);
                        document.getElementById('rtPartisipasiJudul').textContent = d.sudah_memilih + ' dari ' + d.total_pemilih + ' pemilih';
                        document.getElementById('rtLegendaSudah').textContent = 'Sudah memilih (' + d.sudah_memilih + ')';
                        document.getElementById('rtLegendaBelum').textContent = 'Belum memilih (' + d.belum_memilih + ')';
                    }

                    var wadah = document.getElementById('rtDaftarKandidat');
                    if (wadah && Array.isArray(d.kandidat)) {
                        if (d.kandidat.length === 0) {
                            wadah.innerHTML = '<p class="kosong">Belum ada data kandidat.</p>';
                        } else {
                            wadah.innerHTML = d.kandidat.map(function (k) {
                                return '<div class="grafik-item">' +
                                    '<div class="grafik-info">' +
                                        '<span><strong>No. ' + k.nomor_urut + '</strong> ' + esc(k.nama) + ' <small class="kosong">(' + esc(k.kelas) + ')</small></span>' +
                                        '<span><strong>' + k.jumlah_suara + '</strong> suara (' + fmtPersen(k.persen) + ')</span>' +
                                    '</div>' +
                                    '<div class="grafik-rel"><div class="grafik-isi" style="width:' + k.persen + '%"></div></div>' +
                                '</div>';
                            }).join('');
                        }
                    }
                })
                .catch(function () {});
        }
        setInterval(segarkan, 5000);
    })();
</script>
<?php require '_footer.php'; ?>
