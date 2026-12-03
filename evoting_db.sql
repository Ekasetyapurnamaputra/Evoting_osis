-- =====================================================
-- DATABASE E-VOTING (XII RPL 1) - versi nama berbahasa Indonesia
-- Nama database : evoting_db
-- Tabel         : admin, kandidat, pemilih, suara, pengaturan
-- Import via phpMyAdmin (XAMPP) atau: mysql -u root < evoting_db.sql
-- =====================================================

DROP DATABASE IF EXISTS evoting_db;
CREATE DATABASE evoting_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE evoting_db;

-- -----------------------------------------------------
-- 1. Tabel admin
-- -----------------------------------------------------
CREATE TABLE admin (
  id         INT          NOT NULL AUTO_INCREMENT,
  username   VARCHAR(50)  NOT NULL,
  kata_sandi VARCHAR(255) NOT NULL,  -- simpan dengan password_hash()
  role       VARCHAR(20)  NOT NULL DEFAULT 'admin',
  rfid_uid   VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_username (username),
  UNIQUE KEY uq_admin_rfid_uid (rfid_uid)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 2. Tabel kandidat
-- -----------------------------------------------------
CREATE TABLE kandidat (
  id         INT          NOT NULL AUTO_INCREMENT,
  nomor_urut INT          NOT NULL,
  nama       VARCHAR(100) NOT NULL,
  kelas      VARCHAR(30)  NOT NULL,
  foto       VARCHAR(255) DEFAULT NULL,  -- nama file di uploads/kandidat/
  visi       TEXT,
  misi       TEXT,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kandidat_nomor_urut (nomor_urut)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 3. Tabel pemilih
-- status_memilih: 0 = Belum memilih, 1 = Sudah memilih
-- rfid_uid boleh kosong (NULL) jika siswa hanya pakai token.
-- PENTING: isi NULL (bukan string kosong '') agar UNIQUE tidak bentrok.
-- -----------------------------------------------------
CREATE TABLE pemilih (
  id             INT          NOT NULL AUTO_INCREMENT,
  nama           VARCHAR(100) NOT NULL,
  kelas          VARCHAR(30)  NOT NULL,
  token          VARCHAR(50)  NOT NULL,
  rfid_uid       VARCHAR(100) DEFAULT NULL,
  status_memilih TINYINT      NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pemilih_token (token),
  UNIQUE KEY uq_pemilih_rfid_uid (rfid_uid)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 4. Tabel suara
-- id_pemilih UNIQUE -> satu pemilih hanya bisa punya satu suara
-- (pencegahan pemilihan ganda di level database)
-- -----------------------------------------------------
CREATE TABLE suara (
  id          INT      NOT NULL AUTO_INCREMENT,
  id_pemilih  INT      NOT NULL,
  id_kandidat INT      NOT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_suara_pemilih (id_pemilih),
  KEY idx_suara_kandidat (id_kandidat),
  CONSTRAINT fk_suara_pemilih
    FOREIGN KEY (id_pemilih) REFERENCES pemilih (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_suara_kandidat
    FOREIGN KEY (id_kandidat) REFERENCES kandidat (id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 5. Tabel pengaturan
-- -----------------------------------------------------
CREATE TABLE pengaturan (
  id               INT                      NOT NULL AUTO_INCREMENT,
  status_pemilihan ENUM('dibuka','ditutup') NOT NULL DEFAULT 'ditutup',
  batas_waktu      DATETIME                 DEFAULT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

-- =====================================================
-- DATA AWAL
-- =====================================================

-- Pengaturan awal: pemilihan dibuka (ubah ke 'ditutup' jika perlu)
INSERT INTO pengaturan (status_pemilihan) VALUES ('dibuka');

-- Admin awal: username = admin, kata sandi = admin123, role = admin, rfid_uid = ADMIN001
-- (hash bcrypt, cocok dengan password_verify() di PHP). Segera ganti!
INSERT INTO admin (username, kata_sandi, role, rfid_uid) VALUES
('admin', '$2b$12$cVivxebdJew/9sBC.Ban7uEcwM4VeOc35l0OF9TqmPd8HrA8WQq32', 'admin', 'ADMIN001');

-- Kandidat contoh (minimal 3)
INSERT INTO kandidat (nomor_urut, nama, kelas, foto, visi, misi) VALUES
(1, 'Ahmad Fadhil',   'XII RPL 1', NULL, 'Mewujudkan OSIS SMK PGRI 2 Ponorogo yang aktif, inovatif, dan berprestasi.', "1. Mengoptimalkan program kerja ekstrakurikuler.\n2. Meningkatkan literasi digital dan kedisiplinan siswa."),
(2, 'Siti Nurhaliza', 'XI TKJ 1',  NULL, 'Menjadikan OSIS sebagai wadah aspirasi siswa yang kreatif dan peduli sesama.', "1. Membuka forum aspirasi siswa bulanan.\n2. Mengadakan kegiatan sosial dan kewirausahaan siswa."),
(3, 'Rizky Pratama',  'XI MM 1',   NULL, 'Membangun solidaritas antarjurusan demi kemajuan SMK PGRI 2 Ponorogo.', "1. Menyelenggarakan pekan kreativitas dan olahraga.\n2. Mempererat kolaborasi antar organisasi sekolah.");

-- Pemilih contoh (data uji, sesuai contoh jobsheet)
INSERT INTO pemilih (nama, kelas, token, rfid_uid, status_memilih) VALUES
('Ahmad', 'XII RPL 1', 'EV001A', 'A1B2C3D4', 0),
('Budi',  'XII RPL 1', 'EV002B', 'B2C3D4E5', 0),
('Citra', 'XII RPL 1', 'EV003C', 'C3D4E5F6', 0),
('Dina',  'XII RPL 1', 'EV004D', NULL,       0);  -- hanya token, tanpa RFID

-- =====================================================
-- CONTOH QUERY PENTING (untuk dipakai di PHP)
-- =====================================================

-- Simpan suara dengan transaksi (jalankan dalam satu transaksi di PHP):
--   START TRANSACTION;
--   INSERT INTO suara (id_pemilih, id_kandidat) VALUES (?, ?);   -- gagal jika sudah memilih (UNIQUE)
--   UPDATE pemilih SET status_memilih = 1 WHERE id = ? AND status_memilih = 0;
--   COMMIT;   -- atau ROLLBACK jika ada error

-- Quick count:
--   SELECT k.nomor_urut, k.nama, k.foto, COUNT(s.id) AS jumlah_suara,
--          ROUND(COUNT(s.id) * 100 / NULLIF((SELECT COUNT(*) FROM suara), 0), 2) AS persen
--   FROM kandidat k
--   LEFT JOIN suara s ON s.id_kandidat = k.id
--   GROUP BY k.id
--   ORDER BY jumlah_suara DESC;
