<?php
// Langkah 17: Quick Count dan Grafik Hasil Pemilihan
require '_auth.php';

$baris  = $koneksi->query('SELECT status_pemilihan FROM pengaturan LIMIT 1')->fetch_row();
$status = $baris[0] ?? 'ditutup';

$total_suara = (int)$koneksi->query('SELECT COUNT(*) FROM suara')->fetch_row()[0];
$hasil = [];

$sql = 'SELECT k.id, k.nomor_urut, k.nama, k.kelas, k.foto, COUNT(s.id) AS jumlah_suara
        FROM kandidat k
        LEFT JOIN suara s ON s.id_kandidat = k.id
        GROUP BY k.id
        ORDER BY jumlah_suara DESC, k.nomor_urut ASC';
$res = $koneksi->query($sql);
while ($row = $res->fetch_assoc()) {
    $row['jumlah_suara'] = (int)$row['jumlah_suara'];
    $row['persen'] = $total_suara > 0 ? round($row['jumlah_suara'] * 100 / $total_suara, 2) : 0;
    $hasil[] = $row;
}

$judul    = 'Hasil Pemilihan';
$subjudul = 'Rekapitulasi perolehan suara dan grafik hasil pemilihan secara real-time.';
$menu     = 'hasil';
require '_header.php';
?>

<?php if ($status === 'dibuka'): ?>
    <div class="banner buka">
        <span class="titik"></span>
        <div class="teks">
            <b>Pemilihan Masih Berlangsung (Real-Time)</b>
            Data di bawah menampilkan perolehan suara sementara secara langsung tanpa harus menutup pemilihan.
        </div>
        <a href="pengaturan.php" class="btn btn-garis">Atur Pemilihan</a>
    </div>
<?php endif; ?>

<?php if (empty($hasil)): ?>
    <div class="panel">
        <p class="kosong">Belum ada data kandidat untuk ditampilkan.</p>
    </div>
<?php else:
    $suara_tertinggi = $hasil[0]['jumlah_suara'];
    $pemenang = array_filter($hasil, fn($k) => $k['jumlah_suara'] === $suara_tertinggi && $suara_tertinggi > 0);
?>
    <?php if ($total_suara > 0 && !empty($pemenang)): ?>
        <div class="pemenang-card">
            <div class="piala"><?= ikon('piala', 28) ?></div>
            <div>
                <small><?= count($pemenang) > 1 ? 'Perolehan Suara Tertinggi (Seri)' : 'Kandidat dengan Suara Terbanyak' ?></small>
                <h2>
                    <?= e(implode(' & ', array_map(fn($k) => 'No. ' . $k['nomor_urut'] . ' — ' . $k['nama'], $pemenang))) ?>
                </h2>
                <small><?= $suara_tertinggi ?> suara (<?= number_format($hasil[0]['persen'], 2, ',', '.') ?>%) dari <?= $total_suara ?> total suara masuk</small>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-error">Belum ada suara yang masuk pada pemilihan ini.</div>
    <?php endif; ?>

    <div class="baris dua-kolom" style="align-items: start;">
        <section class="panel">
            <h2>Grafik Hasil Pemilihan</h2>
            <canvas id="grafikSuara" height="220" style="width: 100%; max-height: 260px;"></canvas>
            <div class="grafik-baris" style="margin-top: 18px;">
                <?php foreach ($hasil as $k): ?>
                    <div class="grafik-item">
                        <div class="grafik-info">
                            <span><strong>No. <?= (int)$k['nomor_urut'] ?></strong> <?= e($k['nama']) ?></span>
                            <span><strong><?= $k['jumlah_suara'] ?></strong> suara (<?= number_format($k['persen'], 1, ',', '.') ?>%)</span>
                        </div>
                        <div class="grafik-rel">
                            <div class="grafik-isi" style="width: <?= $k['persen'] ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="panel">
            <h2>Rincian Perolehan Suara</h2>
            <div class="bungkus-tabel">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Foto</th>
                            <th>Kandidat</th>
                            <th>Suara</th>
                            <th>Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                        $folder_upload = __DIR__ . '/../uploads/kandidat/';
                        foreach ($hasil as $k):
                            $ada_foto = !empty($k['foto']) && is_file($folder_upload . $k['foto']);
                            $inisial  = strtoupper(substr(trim($k['nama']), 0, 2));
                    ?>
                        <tr>
                            <td><strong><?= (int)$k['nomor_urut'] ?></strong></td>
                            <td>
                                <?php if ($ada_foto): ?>
                                    <img class="foto-thumb" src="../uploads/kandidat/<?= e($k['foto']) ?>" alt="<?= e($k['nama']) ?>">
                                <?php else: ?>
                                    <div class="avatar-inisial"><?= e($inisial) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= e($k['nama']) ?></strong><br>
                                <small class="kosong"><?= e($k['kelas']) ?></small>
                            </td>
                            <td><strong><?= $k['jumlah_suara'] ?></strong></td>
                            <td><?= number_format($k['persen'], 2, ',', '.') ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <script>
        (function () {
            var canvas = document.getElementById('grafikSuara');
            if (!canvas || !canvas.getContext) return;
            var data = <?= json_encode(array_map(fn($k) => [
                'label' => 'No. ' . $k['nomor_urut'] . ' ' . $k['nama'],
                'suara' => $k['jumlah_suara'],
            ], $hasil), JSON_UNESCAPED_UNICODE) ?>;

            var dpr = window.devicePixelRatio || 1;
            var w = canvas.clientWidth || 440;
            var h = 220;
            canvas.width = w * dpr;
            canvas.height = h * dpr;

            var ctx = canvas.getContext('2d');
            ctx.scale(dpr, dpr);

            var padL = 36, padR = 16, padT = 22, padB = 42;
            var plotW = w - padL - padR;
            var plotH = h - padT - padB;
            var maxVal = Math.max(1, ...data.map(function (d) { return d.suara; }));

            ctx.strokeStyle = '#f0e4c4';
            ctx.lineWidth = 1;
            for (var g = 0; g <= 4; g++) {
                var y = padT + (plotH * g / 4);
                ctx.beginPath();
                ctx.moveTo(padL, y);
                ctx.lineTo(w - padR, y);
                ctx.stroke();
            }

            var warna = ['#e0a912', '#d8d6e8', '#1d1a14', '#1f9d5a', '#b8860b'];
            var slot = plotW / data.length;
            var barW = Math.min(56, slot * 0.56);

            ctx.font = '600 12px "Plus Jakarta Sans", "Segoe UI", system-ui, sans-serif';
            ctx.textAlign = 'center';

            data.forEach(function (d, i) {
                var barH = (d.suara / maxVal) * plotH;
                var x = padL + i * slot + (slot - barW) / 2;
                var y = padT + plotH - barH;

                ctx.fillStyle = warna[i % warna.length];
                ctx.beginPath();
                ctx.roundRect ? ctx.roundRect(x, y, barW, barH, [6, 6, 0, 0]) : ctx.rect(x, y, barW, barH);
                ctx.fill();

                ctx.fillStyle = '#1f1b13';
                ctx.fillText(String(d.suara), x + barW / 2, y - 6);

                ctx.fillStyle = '#6f6759';
                var teks = d.label.length > 14 ? d.label.slice(0, 13) + '…' : d.label;
                ctx.fillText(teks, x + barW / 2, h - 18);
            });
        })();
    </script>
<?php endif; ?>
<?php require '_footer.php'; ?>
