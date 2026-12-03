<?php
// Langkah 4: Koneksi database + session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli('localhost', 'root', '', 'evoting_db');
    $koneksi->set_charset('utf8mb4');

    // Pastikan kolom role dan rfid_uid tersedia di tabel admin (untuk DB yang sudah terlanjur di-import sebelumnya)
    if ($koneksi->query("SHOW COLUMNS FROM admin LIKE 'role'")->num_rows === 0) {
        $koneksi->query("ALTER TABLE admin ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'admin' AFTER kata_sandi");
    }
    if ($koneksi->query("SHOW COLUMNS FROM admin LIKE 'rfid_uid'")->num_rows === 0) {
        $koneksi->query("ALTER TABLE admin ADD COLUMN rfid_uid VARCHAR(100) DEFAULT NULL AFTER role, ADD UNIQUE KEY uq_admin_rfid_uid (rfid_uid)");
        $koneksi->query("UPDATE admin SET rfid_uid = 'ADMIN001' WHERE username = 'admin' AND rfid_uid IS NULL");
    }
    if ($koneksi->query("SHOW COLUMNS FROM pengaturan LIKE 'batas_waktu'")->num_rows === 0) {
        $koneksi->query("ALTER TABLE pengaturan ADD COLUMN batas_waktu DATETIME DEFAULT NULL AFTER status_pemilihan");
    }

    // Lengkapi data 3 kandidat contoh jika masih memakai nama placeholder awal
    $koneksi->query("UPDATE kandidat SET nama = 'Ahmad Fadhil', kelas = 'XII RPL 1', visi = 'Mewujudkan OSIS SMK PGRI 2 Ponorogo yang aktif, inovatif, dan berprestasi.', misi = '1. Mengoptimalkan program kerja ekstrakurikuler.\n2. Meningkatkan literasi digital dan kedisiplinan siswa.' WHERE nomor_urut = 1 AND nama = 'Kandidat Satu'");
    $koneksi->query("UPDATE kandidat SET nama = 'Siti Nurhaliza', kelas = 'XI TKJ 1', visi = 'Menjadikan OSIS sebagai wadah aspirasi siswa yang kreatif dan peduli sesama.', misi = '1. Membuka forum aspirasi siswa bulanan.\n2. Mengadakan kegiatan sosial dan kewirausahaan siswa.' WHERE nomor_urut = 2 AND nama = 'Kandidat Dua'");
    $koneksi->query("UPDATE kandidat SET nama = 'Rizky Pratama', kelas = 'XI MM 1', visi = 'Membangun solidaritas antarjurusan demi kemajuan SMK PGRI 2 Ponorogo.', misi = '1. Menyelenggarakan pekan kreativitas dan olahraga.\n2. Mempererat kolaborasi antar organisasi sekolah.' WHERE nomor_urut = 3 AND nama = 'Kandidat Tiga'");
} catch (mysqli_sql_exception $ex) {
    die('Koneksi database gagal. Pastikan MySQL di XAMPP aktif dan database evoting_db sudah diimport.');
}

// Fungsi bantu: amankan output dari serangan XSS
function e($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// Fungsi bantu: ikon SVG (gaya garis) yang dipakai di seluruh aplikasi
function ikon($nama, $ukuran = 20) {
    $path = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
        'kandidat'  => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
        'pemilih'   => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'pengaturan'=> '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'hasil'     => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'keluar'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'sudah'     => '<polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
        'belum'     => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'suara'     => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
        'menu'      => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'mata'      => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'coblos'    => '<rect x="3" y="3" width="18" height="18" rx="4"/><polyline points="8 12.5 11 15.5 16.5 9"/>',
        'token'     => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'rfid'      => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M7 15h.01"/><path d="M11 15h4"/>',
        'tambah'    => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'edit'      => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'hapus'     => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'piala'     => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2z"/>',
    ][$nama] ?? '';
    return '<svg width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
         . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}
