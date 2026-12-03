<?php
// Helper TAMPILAN saja (ikon tambahan, logo, ilustrasi gedung).
// File ini tidak menyentuh database, session, maupun logika aplikasi.

/** Ikon SVG tambahan (gaya garis), melengkapi ikon() di koneksi.php */
function ui_ikon($nama, $ukuran = 20) {
    $path = [
        'centang' => '<polyline points="20 6 9 17 4 12"/>',
        'ok'      => '<circle cx="12" cy="12" r="10"/><polyline points="8 12.5 11 15.5 16.5 9"/>',
        'panah'   => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'turun'   => '<polyline points="6 9 12 15 18 9"/>',
        'perisai' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/>',
        'jam'     => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'info'    => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
    ][$nama] ?? '';
    return '<svg width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
         . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

/**
 * Lambang/logo sekolah.
 * Ganti logo dengan menaruh file assets/img/logo.png (atau .jpg/.webp) -> otomatis dipakai.
 * Bila tidak ada, dipakai assets/img/logo.svg bawaan.
 */
function ui_lambang($basis = '', $ukuran = 44) {
    foreach (['png', 'jpg', 'jpeg', 'webp', 'svg'] as $ext) {
        if (is_file(__DIR__ . '/img/logo.' . $ext)) {
            return '<img class="lambang" src="' . $basis . 'assets/img/logo.' . $ext . '" width="' . (int)$ukuran
                 . '" height="' . (int)$ukuran . '" alt="Logo sekolah">';
        }
    }
    return '';
}

/**
 * Latar gedung sekolah (dekoratif).
 * Ganti dengan foto asli: taruh assets/img/gedung.jpg (atau .png/.webp) -> otomatis dipakai.
 * Bila tidak ada, dipakai ilustrasi assets/img/gedung.svg bawaan.
 */
function ui_gedung($basis = '') {
    foreach (['jpg', 'jpeg', 'png', 'webp', 'svg'] as $ext) {
        if (is_file(__DIR__ . '/img/gedung.' . $ext)) {
            $kelas = $ext === 'svg' ? 'gedung gedung-svg' : 'gedung';
            return '<div class="' . $kelas . '" aria-hidden="true" style="background-image:url(\'' . $basis . 'assets/img/gedung.' . $ext . '\')"></div>';
        }
    }
    return '';
}

/** Dua huruf awal nama untuk avatar */
function ui_inisial($nama) {
    $nama = trim((string)$nama);
    if ($nama === '') return '?';
    $kata = preg_split('/\s+/', $nama);
    $hasil = mb_substr($kata[0], 0, 1, 'UTF-8');
    if (count($kata) > 1) {
        $hasil .= mb_substr($kata[count($kata) - 1], 0, 1, 'UTF-8');
    } else {
        $hasil = mb_substr($kata[0], 0, 2, 'UTF-8');
    }
    return mb_strtoupper($hasil, 'UTF-8');
}
