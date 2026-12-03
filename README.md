# Aplikasi E-Voting Pemilihan Ketua Organisasi (Web & RFID)

Aplikasi web **E-Voting** berbasis **PHP Native** dan **MySQL/MariaDB** untuk pemilihan ketua organisasi sekolah, dilengkapi dukungan login **Token Unik**, **Kartu RFID**, pencegahan *double voting* di level aplikasi dan database, serta pemantauan hasil **real-time** di panel admin.

## Fitur Utama

- **Portal & Multi-Metode Login**
  - **Login Token** (`login_pemilih.php`): Pemilih masuk menggunakan kode token unik.
  - **Login RFID** (`login_rfid.php`): Mendukung pembacaan UID kartu RFID (USB *keyboard-wedge* maupun input manual) untuk **pemilih** sekaligus deteksi otomatis kartu RFID khusus **admin** (`role = 'admin'`).
  - **Login Admin Manual** (`login_admin.php`): Autentikasi dengan `password_hash()` dan `password_verify()`.
- **Bilik Suara Digital**
  - Menampilkan daftar kandidat (nomor urut, foto/inisial, nama, kelas, visi, misi) beserta hitung mundur tenggang waktu pemilihan.
  - Konfirmasi pilihan sebelum suara dikirim, lalu menampilkan **popup animasi terima kasih** tanpa membocorkan peringkat kandidat ke pemilih.
- **Pencegahan Double Voting**
  - Pemeriksaan status memilih (`status_memilih`) di PHP + transaksi database (`FOR UPDATE`) + `UNIQUE KEY` pada `suara.id_pemilih`.
  - Sesi pemilih otomatis diakhiri setelah suara tersimpan.
- **Panel Admin**
  - **Dashboard Real-Time** (`admin/dashboard.php`): Statistik pemilih, suara masuk, partisipasi, dan grafik perolehan suara kandidat yang diperbarui otomatis setiap 5 detik.
  - **Kelola Pemilih** (`admin/pemilih.php`, `admin/buat_token.php`, `admin/daftar_rfid.php`): CRUD data siswa, pembuatan token unik, dan pendaftaran UID kartu RFID.
  - **Kelola Kandidat** (`admin/kandidat.php`): Tampilan card kandidat dengan modal tambah/ubah dan unggah foto ke `uploads/kandidat/`.
  - **Hasil Pemilihan** (`admin/hasil.php`): Grafik batang dan rincian perolehan suara kandidat secara real-time.
  - **Pengaturan** (`admin/pengaturan.php`): Buka/tutup pemilihan, atur tenggang waktu penutupan (`batas_waktu`), serta daftarkan kartu RFID khusus admin.

## Struktur Folder

```text
evoting/
├── index.php               # Portal pilih metode login
├── koneksi.php             # Koneksi MySQLi, session, helper XSS & ikon
├── login_admin.php         # Login manual admin
├── login_pemilih.php       # Login pemilih dengan token
├── login_rfid.php          # Login RFID (pemilih & admin)
├── logout.php              # Hapus session & keluar
├── evoting_db.sql          # Skema database & data contoh
├── admin/
│   ├── _auth.php           # Proteksi session admin
│   ├── _header.php         # Kerangka header & sidebar admin
│   ├── _footer.php         # Penutup kerangka admin
│   ├── dashboard.php       # Dashboard & perolehan suara real-time
│   ├── kandidat.php        # CRUD kandidat (card & modal)
│   ├── pemilih.php         # CRUD pemilih (tabel & modal)
│   ├── buat_token.php      # Generator token unik pemilih
│   ├── daftar_rfid.php     # Pendaftaran UID RFID pemilih
│   ├── pengaturan.php      # Status pemilihan, batas waktu, & RFID admin
│   └── hasil.php           # Grafik & rekapitulasi hasil pemilihan
├── pemilih/
│   ├── kandidat.php        # Bilik suara digital
│   └── simpan_suara.php    # Simpan suara + transaksi + popup terima kasih
├── assets/
│   ├── css/style.css       # Stylesheet utama
│   ├── js/
│   └── img/
└── uploads/
    └── kandidat/           # Foto kandidat yang diunggah
```

## Cara Menjalankan di XAMPP

1. Pastikan folder project berada di `htdocs/evoting`.
2. Jalankan **Apache** dan **MySQL** melalui **XAMPP Control Panel**.
3. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), buat atau import file `evoting_db.sql` untuk membuat database `evoting_db` beserta tabel (`admin`, `kandidat`, `pemilih`, `suara`, `pengaturan`).
4. Akses aplikasi melalui browser:
   - **Portal Pemilih**: `http://localhost/evoting/`
   - **Login Admin**: `http://localhost/evoting/login_admin.php`

## Akun & Data Contoh (`evoting_db.sql`)

- **Admin**:
  - Username: `admin`
  - Kata sandi: `admin123`
  - UID RFID Admin: `ADMIN001`
- **Pemilih Contoh**:
  - Ahmad (`EV001A` / RFID `A1B2C3D4`)
  - Budi (`EV002B` / RFID `B2C3D4E5`)
  - Citra (`EV003C` / RFID `C3D4E5F6`)
  - Dina (`EV004D` / tanpa RFID)
# Evoting_osis
