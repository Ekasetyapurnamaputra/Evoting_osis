-- =====================================================
-- DATABASE E-VOTING OSIS SMK PGRI 2 PONOROGO
-- Nama Database : db_evoting_osis
-- =====================================================

DROP DATABASE IF EXISTS db_evoting_osis;
CREATE DATABASE db_evoting_osis
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE db_evoting_osis;

-- -----------------------------------------------------
-- 1. Tabel admin
-- -----------------------------------------------------
CREATE TABLE admin (
  id         INT          NOT NULL AUTO_INCREMENT,
  nama       VARCHAR(100) NOT NULL,
  username   VARCHAR(50)  NOT NULL,
  password   VARCHAR(255) NOT NULL,
  dibuat_pada DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 2. Tabel pemilih
-- -----------------------------------------------------
CREATE TABLE pemilih (
  id            INT          NOT NULL AUTO_INCREMENT,
  nis           VARCHAR(30)  NOT NULL,
  nama          VARCHAR(100) NOT NULL,
  kelas         VARCHAR(30)  NOT NULL,
  password      VARCHAR(255) NOT NULL,
  sudah_memilih TINYINT(1)   NOT NULL DEFAULT 0,
  dibuat_pada   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pemilih_nis (nis)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 3. Tabel kandidat
-- -----------------------------------------------------
CREATE TABLE kandidat (
  id         INT          NOT NULL AUTO_INCREMENT,
  no_urut    INT          NOT NULL,
  nama       VARCHAR(100) NOT NULL,
  kelas      VARCHAR(30)  NOT NULL,
  foto       VARCHAR(255) DEFAULT NULL,
  slogan     VARCHAR(255) DEFAULT NULL,
  visi_misi  TEXT,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kandidat_no_urut (no_urut)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 4. Tabel pemilihan
-- -----------------------------------------------------
CREATE TABLE pemilihan (
  id            INT                                    NOT NULL AUTO_INCREMENT,
  judul         VARCHAR(150)                           NOT NULL,
  periode       VARCHAR(50)                            NOT NULL,
  waktu_mulai   DATETIME                               NOT NULL,
  waktu_selesai DATETIME                               NOT NULL,
  status        ENUM('Berlangsung','Ditutup','Belum Mulai') NOT NULL DEFAULT 'Berlangsung',
  PRIMARY KEY (id)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 5. Tabel suara
-- id_pemilih UNIQUE menjamin satu pemilih hanya satu suara
-- -----------------------------------------------------
CREATE TABLE suara (
  id          INT      NOT NULL AUTO_INCREMENT,
  id_pemilih  INT      NOT NULL,
  id_kandidat INT      NOT NULL,
  waktu       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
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
-- 6. Tabel aktivitas
-- -----------------------------------------------------
CREATE TABLE aktivitas (
  id         INT          NOT NULL AUTO_INCREMENT,
  keterangan VARCHAR(255) NOT NULL,
  waktu      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

-- =====================================================
-- DATA CONTOH AWAL
-- =====================================================

-- Admin awal: username = admin, password = admin123
INSERT INTO admin (nama, username, password) VALUES
('Super Admin', 'admin', '$2b$12$cVivxebdJew/9sBC.Ban7uEcwM4VeOc35l0OF9TqmPd8HrA8WQq32');

-- Pemilih contoh (password semua contoh: admin123, atau ubah sesuai kebutuhan)
INSERT INTO pemilih (nis, nama, kelas, password, sudah_memilih) VALUES
('12345', 'Rizky Pratama',   'XI MM 1',  '$2b$12$cVivxebdJew/9sBC.Ban7uEcwM4VeOc35l0OF9TqmPd8HrA8WQq32', 0),
('12346', 'Ahmad Fadhil',    'XI RPL 1', '$2b$12$cVivxebdJew/9sBC.Ban7uEcwM4VeOc35l0OF9TqmPd8HrA8WQq32', 0),
('12347', 'Siti Nurhaliza',  'XI TKJ 1', '$2b$12$cVivxebdJew/9sBC.Ban7uEcwM4VeOc35l0OF9TqmPd8HrA8WQq32', 0),
('12348', 'Dewi Lestari',    'X RPL 2',  '$2b$12$cVivxebdJew/9sBC.Ban7uEcwM4VeOc35l0OF9TqmPd8HrA8WQq32', 0);

-- 3 Kandidat contoh sesuai referensi desain
INSERT INTO kandidat (no_urut, nama, kelas, foto, slogan, visi_misi) VALUES
(1, 'Ahmad Fadhil',   'XI RPL 1', NULL, 'Bersama Membangun OSIS yang Lebih Baik', "Visi:\nMewujudkan OSIS SMK PGRI 2 Ponorogo yang aktif, inovatif, dan berprestasi.\n\nMisi:\n1. Mengoptimalkan program kerja ekstrakurikuler.\n2. Meningkatkan literasi digital dan kedisiplinan siswa."),
(2, 'Siti Nurhaliza', 'XI TKJ 1', NULL, 'Aktif, Kreatif, dan Peduli',                "Visi:\nMenjadikan OSIS sebagai wadah aspirasi siswa yang kreatif dan peduli sesama.\n\nMisi:\n1. Membuka forum aspirasi siswa bulanan.\n2. Mengadakan kegiatan sosial dan kewirausahaan siswa."),
(3, 'Rizky Pratama',  'XI MM 1',  NULL, 'OSIS Solid, Sekolah Maju',                 "Visi:\nMembangun solidaritas antarjurusan demi kemajuan SMK PGRI 2 Ponorogo.\n\nMisi:\n1. Menyelenggarakan pekan kreativitas dan olahraga.\n2. Mempererat kolaborasi antar organisasi sekolah.");

-- Jadwal pemilihan aktif
INSERT INTO pemilihan (judul, periode, waktu_mulai, waktu_selesai, status) VALUES
('Pemilihan Ketua OSIS', '2026 - 2027', DATE_SUB(NOW(), INTERVAL 1 HOUR), DATE_ADD(NOW(), INTERVAL 6 HOUR), 'Berlangsung');

-- Aktivitas awal
INSERT INTO aktivitas (keterangan, waktu) VALUES
('Pemilihan OSIS dimulai', DATE_SUB(NOW(), INTERVAL 10 MINUTE)),
('Data kandidat diperbarui', DATE_SUB(NOW(), INTERVAL 1 HOUR));
