-- =====================================================================
-- LAPORAN DAILY STOCK PENGELUARAN DAN PENJUALAN PUPUK NPK - H2O2 (v2)
-- Skema database MySQL 8.4 (ONLY_FULL_GROUP_BY, STRICT_TRANS_TABLES)
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';

CREATE DATABASE IF NOT EXISTS db_laporan_pupuk
  CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE db_laporan_pupuk;

SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW  IF EXISTS v_stok_pupuk, v_stok_kompartemen;
DROP TABLE IF EXISTS activity_logs, login_attempts, laporan_cetak,
                     loading_kapal_muat, loading_kapal, akumulasi_awal_tahunan,
                     pengeluaran, stok_masuk, stok_kompartemen,
                     pengaturan, lokasi, jenis_pupuk, satuan, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Pengguna (role: admin | karyawan)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama                 VARCHAR(100) NOT NULL,
  username             VARCHAR(50)  NOT NULL,
  email                VARCHAR(100) NULL,
  nip                  VARCHAR(30)  NULL,
  jabatan              VARCHAR(100) NULL,
  role                 ENUM('admin','karyawan') NOT NULL DEFAULT 'karyawan',
  password_hash        VARCHAR(255) NOT NULL,
  is_active            TINYINT(1)   NOT NULL DEFAULT 1,
  must_change_password TINYINT(1)   NOT NULL DEFAULT 0,
  last_login_at        DATETIME     NULL,
  created_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role_active (role, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- Master: satuan (Ton, kg, liter)
-- ---------------------------------------------------------------------
CREATE TABLE satuan (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode       VARCHAR(10)  NOT NULL,
  nama       VARCHAR(30)  NOT NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_satuan_kode (kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- Master: jenis pupuk
-- ---------------------------------------------------------------------
CREATE TABLE jenis_pupuk (
  id                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  kode              VARCHAR(20)   NOT NULL,
  nama              VARCHAR(100)  NOT NULL,
  nama_laporan      VARCHAR(150)  NULL,
  tipe_stok         VARCHAR(30)   NOT NULL DEFAULT 'INBAG',
  grup_stok_label   VARCHAR(60)   NULL,
  grup_keluar_label VARCHAR(60)   NULL,
  satuan_id         INT UNSIGNED  NOT NULL,
  stok_minimum      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  warna             VARCHAR(20)   NULL COMMENT 'warna grafik, mis. #206bc4',
  keterangan        VARCHAR(255)  NULL,
  is_active         TINYINT(1)    NOT NULL DEFAULT 1,
  created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_jenis_pupuk_kode (kode),
  KEY idx_jenis_pupuk_satuan (satuan_id),
  CONSTRAINT fk_jenis_pupuk_satuan FOREIGN KEY (satuan_id) REFERENCES satuan (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_jenis_pupuk_stokmin CHECK (stok_minimum >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- Master: kompartemen / sub-lokasi stok per jenis pupuk
-- ---------------------------------------------------------------------
CREATE TABLE stok_kompartemen (
  id             INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  jenis_pupuk_id INT UNSIGNED     NOT NULL,
  kode           VARCHAR(30)      NOT NULL,
  grup_nama      VARCHAR(60)      NULL,
  nama           VARCHAR(60)      NOT NULL,
  urutan         TINYINT UNSIGNED NOT NULL DEFAULT 1,
  is_active      TINYINT(1)       NOT NULL DEFAULT 1,
  created_at     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kompartemen_jenis_kode (jenis_pupuk_id, kode),
  KEY idx_kompartemen_jenis_urut (jenis_pupuk_id, urutan),
  CONSTRAINT fk_kompartemen_jenis FOREIGN KEY (jenis_pupuk_id) REFERENCES jenis_pupuk (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- Master: lokasi / gudang tujuan
-- ---------------------------------------------------------------------
CREATE TABLE lokasi (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode           VARCHAR(20)  NOT NULL,
  nama           VARCHAR(100) NOT NULL,
  wilayah        VARCHAR(50)  NOT NULL DEFAULT 'LAINNYA',
  jenis_pupuk_id INT UNSIGNED NULL,
  urutan_tampil  INT UNSIGNED NOT NULL DEFAULT 100,
  keterangan     VARCHAR(255) NULL,
  is_active      TINYINT(1)   NOT NULL DEFAULT 1,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_lokasi_kode (kode),
  KEY idx_lokasi_active (is_active),
  KEY idx_lokasi_wilayah_urut (wilayah, urutan_tampil),
  KEY idx_lokasi_jenis (jenis_pupuk_id),
  CONSTRAINT fk_lokasi_jenis_pupuk FOREIGN KEY (jenis_pupuk_id) REFERENCES jenis_pupuk (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- Stok masuk (penerimaan / bagging / saldo awal kompartemen)
-- ---------------------------------------------------------------------
CREATE TABLE stok_masuk (
  id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  tanggal        DATE          NOT NULL,
  shift          ENUM('DAY','NIGHT') NOT NULL DEFAULT 'DAY',
  nomor_bukti    VARCHAR(50)   NULL COMMENT 'no. surat jalan / faktur',
  jenis_pupuk_id INT UNSIGNED  NOT NULL,
  kompartemen_id INT UNSIGNED  NOT NULL,
  jumlah         DECIMAL(12,2) NOT NULL,
  sumber         VARCHAR(150)  NULL COMMENT 'pemasok / asal',
  keterangan     VARCHAR(255)  NULL,
  created_by     INT UNSIGNED  NOT NULL,
  updated_by     INT UNSIGNED  NULL,
  created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_stok_masuk_tanggal (tanggal),
  KEY idx_stok_masuk_jenis_tanggal (jenis_pupuk_id, tanggal),
  KEY idx_stok_masuk_komp_tgl_shift (kompartemen_id, tanggal, shift),
  KEY idx_stok_masuk_created_by (created_by),
  KEY idx_stok_masuk_updated_by (updated_by),
  CONSTRAINT fk_stok_masuk_jenis FOREIGN KEY (jenis_pupuk_id) REFERENCES jenis_pupuk (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_stok_masuk_kompartemen FOREIGN KEY (kompartemen_id) REFERENCES stok_kompartemen (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_stok_masuk_created_by FOREIGN KEY (created_by) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_stok_masuk_updated_by FOREIGN KEY (updated_by) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_stok_masuk_jumlah CHECK (jumlah > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- Pengeluaran pupuk
-- ---------------------------------------------------------------------
CREATE TABLE pengeluaran (
  id                   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  tanggal              DATE          NOT NULL,
  shift                ENUM('DAY','NIGHT') NOT NULL DEFAULT 'DAY',
  jenis_pupuk_id       INT UNSIGNED  NOT NULL,
  kompartemen_id       INT UNSIGNED  NOT NULL,
  jumlah               DECIMAL(12,2) NOT NULL,
  satuan_id            INT UNSIGNED  NOT NULL,
  lokasi_id            INT UNSIGNED  NOT NULL,
  kategori_pengeluaran ENUM('MITRA_BISNIS','PINDAH_STOK_TRUK','PINDAH_STOK_KAPAL','PROMOSI') NOT NULL DEFAULT 'PINDAH_STOK_TRUK',
  jumlah_truk          INT UNSIGNED  NOT NULL DEFAULT 0,
  keperluan            VARCHAR(255)  NOT NULL,
  petugas              VARCHAR(100)  NOT NULL,
  keterangan           VARCHAR(500)  NULL,
  created_by           INT UNSIGNED  NOT NULL,
  updated_by           INT UNSIGNED  NULL,
  created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pengeluaran_tanggal (tanggal),
  KEY idx_pengeluaran_tgl_shift (tanggal, shift),
  KEY idx_pengeluaran_jenis_tanggal (jenis_pupuk_id, tanggal),
  KEY idx_pengeluaran_komp_tgl_shift (kompartemen_id, tanggal, shift),
  KEY idx_pengeluaran_kat_tgl (kategori_pengeluaran, tanggal),
  KEY idx_pengeluaran_lokasi_tanggal (lokasi_id, tanggal),
  KEY idx_pengeluaran_owner (created_by, created_at),
  KEY idx_pengeluaran_satuan (satuan_id),
  KEY idx_pengeluaran_updated_by (updated_by),
  CONSTRAINT fk_pengeluaran_jenis FOREIGN KEY (jenis_pupuk_id) REFERENCES jenis_pupuk (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pengeluaran_kompartemen FOREIGN KEY (kompartemen_id) REFERENCES stok_kompartemen (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pengeluaran_satuan FOREIGN KEY (satuan_id) REFERENCES satuan (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pengeluaran_lokasi FOREIGN KEY (lokasi_id) REFERENCES lokasi (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pengeluaran_created_by FOREIGN KEY (created_by) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pengeluaran_updated_by FOREIGN KEY (updated_by) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_pengeluaran_jumlah CHECK (jumlah > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- Akumulasi awal tahunan (saldo cut-off periode sebelum sistem)
-- ---------------------------------------------------------------------
CREATE TABLE akumulasi_awal_tahunan (
  id                   INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  tahun                SMALLINT UNSIGNED NOT NULL,
  jenis_pupuk_id       INT UNSIGNED      NOT NULL,
  kategori_pengeluaran ENUM('MITRA_BISNIS','PINDAH_STOK_TRUK','PINDAH_STOK_KAPAL','PROMOSI') NOT NULL,
  jumlah_awal          DECIMAL(14,2)     NOT NULL DEFAULT 0.00,
  cutoff_tanggal       DATE              NULL,
  cutoff_shift         ENUM('DAY','NIGHT') NOT NULL DEFAULT 'NIGHT',
  keterangan           VARCHAR(255)      NULL,
  updated_by           INT UNSIGNED      NULL,
  created_at           DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_akumulasi_tahun_jenis_kat (tahun, jenis_pupuk_id, kategori_pengeluaran),
  KEY idx_akumulasi_updated_by (updated_by),
  CONSTRAINT fk_akumulasi_jenis FOREIGN KEY (jenis_pupuk_id) REFERENCES jenis_pupuk (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_akumulasi_updated_by FOREIGN KEY (updated_by) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_akumulasi_awal CHECK (jumlah_awal >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- Loading Kapal & Sesi Muat Harian/Shift
-- ---------------------------------------------------------------------
CREATE TABLE loading_kapal (
  id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  jenis_pupuk_id  INT UNSIGNED  NOT NULL,
  nama_kapal      VARCHAR(100)  NOT NULL,
  party_ton       DECIMAL(12,2) NOT NULL,
  gudang_tujuan   VARCHAR(150)  NOT NULL,
  dermaga         VARCHAR(100)  NOT NULL DEFAULT 'DERMAGA TUKS II PIM',
  tanggal_mulai   DATE          NOT NULL,
  muat_awal_ton   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  tanggal_selesai DATE          NULL,
  status          ENUM('CONTINUED','FINISHED') NOT NULL DEFAULT 'CONTINUED',
  keterangan      VARCHAR(255)  NULL,
  created_by      INT UNSIGNED  NOT NULL,
  updated_by      INT UNSIGNED  NULL,
  created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_kapal_status_tgl (status, tanggal_mulai),
  KEY idx_kapal_jenis (jenis_pupuk_id),
  KEY idx_kapal_created_by (created_by),
  KEY idx_kapal_updated_by (updated_by),
  CONSTRAINT fk_kapal_jenis FOREIGN KEY (jenis_pupuk_id) REFERENCES jenis_pupuk (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_kapal_created_by FOREIGN KEY (created_by) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_kapal_updated_by FOREIGN KEY (updated_by) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_kapal_party CHECK (party_ton > 0),
  CONSTRAINT chk_kapal_muat_awal CHECK (muat_awal_ton >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE loading_kapal_muat (
  id               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  loading_kapal_id INT UNSIGNED  NOT NULL,
  tanggal          DATE          NOT NULL,
  shift            ENUM('DAY','NIGHT') NOT NULL DEFAULT 'DAY',
  kompartemen_id   INT UNSIGNED  NOT NULL,
  muat_ton         DECIMAL(12,2) NOT NULL,
  petugas          VARCHAR(100)  NOT NULL,
  keterangan       VARCHAR(255)  NULL,
  created_by       INT UNSIGNED  NOT NULL,
  updated_by       INT UNSIGNED  NULL,
  created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_muat_tgl_shift (tanggal, shift),
  KEY idx_muat_kapal_tgl (loading_kapal_id, tanggal, shift),
  KEY idx_muat_kompartemen (kompartemen_id),
  KEY idx_muat_created_by (created_by),
  KEY idx_muat_updated_by (updated_by),
  CONSTRAINT fk_muat_kapal FOREIGN KEY (loading_kapal_id) REFERENCES loading_kapal (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_muat_kompartemen FOREIGN KEY (kompartemen_id) REFERENCES stok_kompartemen (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_muat_created_by FOREIGN KEY (created_by) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_muat_updated_by FOREIGN KEY (updated_by) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_muat_ton CHECK (muat_ton > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- Pengaturan (satu baris, id = 1): kop surat 2 logo & penanda tangan
-- ---------------------------------------------------------------------
CREATE TABLE pengaturan (
  id                 TINYINT UNSIGNED NOT NULL DEFAULT 1,
  nama_instansi      VARCHAR(150) NOT NULL,
  sub_instansi       VARCHAR(150) NULL COMMENT 'baris kedua kop, mis. unit/divisi',
  alamat             VARCHAR(255) NOT NULL,
  telepon            VARCHAR(50)  NULL,
  email              VARCHAR(100) NULL,
  website            VARCHAR(100) NULL,
  logo_path          VARCHAR(255) NULL COMMENT 'logo kiri relatif terhadap public/',
  logo_kanan_path    VARCHAR(255) NULL COMMENT 'logo kanan relatif terhadap public/',
  kota_laporan       VARCHAR(100) NOT NULL COMMENT 'tempat pada blok tanda tangan',
  prefix_nomor       VARCHAR(30)  NOT NULL DEFAULT 'LAP-PUPUK',
  judul_laporan_1    VARCHAR(100) NOT NULL DEFAULT 'DAILY STOCK',
  judul_laporan_2    VARCHAR(100) NOT NULL DEFAULT 'PENGELUARAN DAN PENJUALAN',
  judul_laporan_3    VARCHAR(100) NOT NULL DEFAULT 'PUPUK NPK - H2O2',
  dermaga_default    VARCHAR(100) NOT NULL DEFAULT 'DERMAGA TUKS II PIM',
  pembuat_nama       VARCHAR(100) NULL,
  pembuat_jabatan    VARCHAR(100) NULL,
  pembuat_nip        VARCHAR(30)  NULL,
  mengetahui_nama    VARCHAR(100) NULL,
  mengetahui_jabatan VARCHAR(100) NULL,
  mengetahui_nip     VARCHAR(30)  NULL,
  updated_by         INT UNSIGNED NULL,
  updated_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pengaturan_updated_by (updated_by),
  CONSTRAINT fk_pengaturan_updated_by FOREIGN KEY (updated_by) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_pengaturan_single_row CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- Register laporan PDF yang dicetak (nomor otomatis)
-- ---------------------------------------------------------------------
CREATE TABLE laporan_cetak (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tahun            SMALLINT UNSIGNED NOT NULL COMMENT 'tahun penerbitan nomor',
  nomor_urut       INT UNSIGNED NOT NULL,
  revisi           TINYINT UNSIGNED NOT NULL DEFAULT 0,
  nomor_laporan    VARCHAR(100) NOT NULL,
  jenis            ENUM('harian','bulanan','tahunan') NOT NULL,
  shift            ENUM('DAY','NIGHT','ALL') NOT NULL DEFAULT 'ALL',
  periode_mulai    DATE NOT NULL,
  periode_selesai  DATE NOT NULL,
  data_hash        CHAR(64) NOT NULL COMMENT 'sha256 isi laporan saat diterbitkan',
  ringkasan_json   JSON NOT NULL COMMENT 'total per jenis pupuk saat diterbitkan',
  jumlah_cetak     INT UNSIGNED NOT NULL DEFAULT 1,
  dicetak_oleh     INT UNSIGNED NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_printed_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_laporan_nomor (nomor_laporan),
  UNIQUE KEY uq_laporan_urut (tahun, nomor_urut, revisi),
  UNIQUE KEY uq_laporan_periode (jenis, shift, periode_mulai, periode_selesai, revisi),
  KEY idx_laporan_dicetak_oleh (dicetak_oleh),
  CONSTRAINT fk_laporan_dicetak_oleh FOREIGN KEY (dicetak_oleh) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_laporan_periode CHECK (periode_selesai >= periode_mulai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- Rate limit login & Log aktivitas
-- ---------------------------------------------------------------------
CREATE TABLE login_attempts (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  username     VARCHAR(50) NOT NULL,
  ip_address   VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  berhasil     TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_attempts_lookup (username, ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE activity_logs (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NULL,
  aksi        VARCHAR(50)  NOT NULL,
  modul       VARCHAR(50)  NOT NULL,
  entitas_id  INT UNSIGNED NULL,
  deskripsi   VARCHAR(255) NOT NULL,
  data_lama   JSON         NULL,
  data_baru   JSON         NULL,
  ip_address  VARCHAR(45)  NULL,
  user_agent  VARCHAR(255) NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_log_created (created_at),
  KEY idx_log_user_created (user_id, created_at),
  KEY idx_log_modul_entitas (modul, entitas_id),
  CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- Views sisa stok per kompartemen dan per jenis pupuk
-- ---------------------------------------------------------------------
CREATE VIEW v_stok_kompartemen AS
SELECT
  sk.id              AS kompartemen_id,
  sk.jenis_pupuk_id  AS jenis_pupuk_id,
  jp.kode            AS jenis_kode,
  sk.kode            AS kode,
  sk.grup_nama       AS grup_nama,
  sk.nama            AS nama,
  sk.urutan          AS urutan,
  sk.is_active       AS is_active,
  COALESCE(m.total, 0)                                          AS total_masuk,
  COALESCE(k.total, 0)                                          AS total_keluar_pengeluaran,
  COALESCE(l.total, 0)                                          AS total_keluar_kapal,
  COALESCE(k.total, 0) + COALESCE(l.total, 0)                   AS total_keluar,
  COALESCE(m.total, 0) - (COALESCE(k.total, 0) + COALESCE(l.total, 0)) AS sisa
FROM stok_kompartemen sk
JOIN jenis_pupuk jp ON jp.id = sk.jenis_pupuk_id
LEFT JOIN (SELECT kompartemen_id, SUM(jumlah) AS total FROM stok_masuk GROUP BY kompartemen_id) m
       ON m.kompartemen_id = sk.id
LEFT JOIN (SELECT kompartemen_id, SUM(jumlah) AS total FROM pengeluaran GROUP BY kompartemen_id) k
       ON k.kompartemen_id = sk.id
LEFT JOIN (SELECT kompartemen_id, SUM(muat_ton) AS total FROM loading_kapal_muat GROUP BY kompartemen_id) l
       ON l.kompartemen_id = sk.id;

CREATE VIEW v_stok_pupuk AS
SELECT
  jp.id            AS jenis_pupuk_id,
  jp.kode,
  jp.nama,
  s.kode           AS satuan,
  jp.stok_minimum,
  jp.is_active,
  COALESCE(m.total, 0)                                          AS total_masuk,
  COALESCE(k.total, 0) + COALESCE(l.total, 0)                   AS total_keluar,
  COALESCE(m.total, 0) - (COALESCE(k.total, 0) + COALESCE(l.total, 0)) AS sisa
FROM jenis_pupuk jp
JOIN satuan s ON s.id = jp.satuan_id
LEFT JOIN (SELECT jenis_pupuk_id, SUM(jumlah) AS total FROM stok_masuk GROUP BY jenis_pupuk_id) m
       ON m.jenis_pupuk_id = jp.id
LEFT JOIN (SELECT jenis_pupuk_id, SUM(jumlah) AS total FROM pengeluaran GROUP BY jenis_pupuk_id) k
       ON k.jenis_pupuk_id = jp.id
LEFT JOIN (
  SELECT lk.jenis_pupuk_id, SUM(lkm.muat_ton) AS total
  FROM loading_kapal_muat lkm
  JOIN loading_kapal lk ON lk.id = lkm.loading_kapal_id
  GROUP BY lk.jenis_pupuk_id
) l ON l.jenis_pupuk_id = jp.id;

-- =====================================================================
-- DATA AWAL v2 (Skenario 24 November 2026 - Day Shift)
-- =====================================================================

-- Admin default. Username: admin  | Password: Admin#2026
INSERT INTO users (id, nama, username, email, role, password_hash, is_active, must_change_password)
VALUES (1, 'Administrator', 'admin', NULL, 'admin',
        '$2y$10$dQftiyU1Nd0V/SEscr8XpenHDyGm3ybVVvJY1vR.cQeGF6pXYRK.S', 1, 1);

INSERT INTO satuan (id, kode, nama) VALUES
  (1, 'kg',    'Kilogram'),
  (2, 'liter', 'Liter'),
  (3, 'Ton',   'Ton');

INSERT INTO jenis_pupuk (id, kode, nama, nama_laporan, tipe_stok, grup_stok_label, grup_keluar_label, satuan_id, stok_minimum, warna, keterangan) VALUES
  (1, 'NPK',  'Pupuk NPK 15-10-12 @50 KG', 'NPK PHONSKA 15-10-12 @50 KG', 'INBAG',  'GUDANG LINI - I', 'PENGELUARAN', 3, 500.00, '#206bc4', 'Pupuk majemuk Nitrogen-Fosfor-Kalium'),
  (2, 'H2O2', 'Hidrogen Peroksida (H2O2)', 'HIDROGEN PEROXIDE ( H2O2 )',  'LIQUID', 'TANGKI H2O2',     'PENJUALAN',   3,  50.00, '#2fb344', 'Cairan H2O2');

INSERT INTO stok_kompartemen (id, jenis_pupuk_id, kode, grup_nama, nama, urutan, is_active) VALUES
  (1, 1, 'TRUCKING',   'BAGGING STORAGE', 'TRUCKING',          1, 1),
  (2, 1, 'COVERSLING', 'BAGGING STORAGE', 'COVERSLING',        2, 1),
  (3, 1, 'RMS',        NULL,              'RMS',               3, 1),
  (4, 1, 'NBS',        NULL,              'NBS',               4, 1),
  (5, 2, 'READY',      NULL,              'READY TO SALE',     1, 1),
  (6, 2, 'NOT_READY',  NULL,              'NOT READY TO SALE', 2, 1);

INSERT INTO pengaturan (
  id, nama_instansi, sub_instansi, alamat, logo_path, logo_kanan_path,
  kota_laporan, prefix_nomor, judul_laporan_1, judul_laporan_2, judul_laporan_3, dermaga_default,
  pembuat_nama, pembuat_jabatan, mengetahui_nama, mengetahui_jabatan
) VALUES (
  1, 'PT PUPUK ISKANDAR MUDA', 'Departemen Pengantongan & Distribusi',
  'Jl. Medan - Banda Aceh, Krueng Geukueh, Aceh Utara',
  'assets/img/logo-pim.jpg', 'assets/img/logo-pi.jpg',
  'Lhokseumawe', 'LAP-PUPUK', 'DAILY STOCK', 'PENGELUARAN DAN PENJUALAN', 'PUPUK NPK - H2O2', 'DERMAGA TUKS II PIM',
  'Kepala Shift Gudang', 'Koordinator Pengantongan', 'Kepala Bagian Distribusi', 'VP Pergudangan & Pengapalan'
);

INSERT INTO lokasi (kode, nama, wilayah, jenis_pupuk_id, urutan_tampil, keterangan, is_active) VALUES
  ('ACH-TML', 'ACEH TAMIANG-LANGSA',   'ACEH',    1,  10, 'Gudang tujuan wilayah Aceh', 1),
  ('ACH-TGH', 'ACEH TENGAH',           'ACEH',    1,  20, 'Gudang tujuan wilayah Aceh', 1),
  ('ACH-BPD', 'BLANG PIDIE',           'ACEH',    1,  30, 'Gudang tujuan wilayah Aceh', 1),
  ('ACH-SGL', 'GPP SIGLI',             'ACEH',    1,  40, 'Gudang tujuan wilayah Aceh', 1),
  ('ACH-KTC', 'GUDANG KUTACANE',       'ACEH',    1,  50, 'Gudang tujuan wilayah Aceh', 1),
  ('SMT-DAR', 'DAIRI',                 'SUMUT',   1,  60, 'Gudang tujuan wilayah Sumut', 1),
  ('SMT-SB2', 'GD SERDANG BEDAGAI II', 'SUMUT',   1,  70, 'Gudang tujuan wilayah Sumut', 1),
  ('SMT-PSP', 'PADANG SIDEMPUAN II',   'SUMUT',   1,  80, 'Gudang tujuan wilayah Sumut', 1),
  ('SMT-PPS', 'PAYA PASIR',            'SUMUT',   1,  90, 'Gudang tujuan wilayah Sumut', 1),
  ('SMT-KBG', 'KOTA BANGUN',           'SUMUT',   1, 100, 'Gudang tujuan wilayah Sumut', 1),
  ('SMT-SBG', 'SIBOLGA II',            'SUMUT',   1, 110, 'Gudang tujuan wilayah Sumut', 1),
  ('H2O-LBN', 'LABAN',                 'LAINNYA', 2, 120, 'Tujuan penjualan H2O2', 1);

INSERT INTO akumulasi_awal_tahunan (tahun, jenis_pupuk_id, kategori_pengeluaran, jumlah_awal, cutoff_tanggal, cutoff_shift, keterangan, updated_by) VALUES
  (2026, 1, 'MITRA_BISNIS',      0.00,      '2026-11-23', 'NIGHT', 'Saldo awal periode 2026 sebelum 24 Nov 2026 Day Shift', 1),
  (2026, 1, 'PINDAH_STOK_TRUK',  288110.20, '2026-11-23', 'NIGHT', 'Akumulasi pindah stok truk s.d. 23 Nov 2026 Night Shift', 1),
  (2026, 1, 'PINDAH_STOK_KAPAL', 85212.45,  '2026-11-23', 'NIGHT', 'Akumulasi pindah stok kapal s.d. 23 Nov 2026 Night Shift', 1),
  (2026, 1, 'PROMOSI',           0.00,      '2026-11-23', 'NIGHT', 'Saldo awal periode 2026 sebelum 24 Nov 2026 Day Shift', 1),
  (2026, 2, 'MITRA_BISNIS',      3561.73,   '2026-11-23', 'NIGHT', 'Akumulasi penjualan H2O2 s.d. 23 Nov 2026 Night Shift', 1),
  (2026, 2, 'PROMOSI',           0.00,      '2026-11-23', 'NIGHT', 'Saldo awal periode 2026 sebelum 24 Nov 2026 Day Shift', 1);

INSERT INTO stok_masuk (tanggal, shift, nomor_bukti, jenis_pupuk_id, kompartemen_id, jumlah, sumber, keterangan, created_by) VALUES
  ('2026-11-23', 'NIGHT', 'SALDO-NPK-TRK',  1, 1, 7038.20, 'Saldo Awal Lini I', 'Saldo awal kompartemen Trucking', 1),
  ('2026-11-23', 'NIGHT', 'SALDO-NPK-CVS',  1, 2, 2869.00, 'Saldo Awal Lini I', 'Saldo awal kompartemen Coversling', 1),
  ('2026-11-23', 'NIGHT', 'SALDO-H2O2-RDY', 2, 5, 428.59,  'Saldo Awal Tangki', 'Saldo awal tangki H2O2 Ready to Sale', 1);

INSERT INTO pengeluaran (tanggal, shift, jenis_pupuk_id, kompartemen_id, jumlah, satuan_id, lokasi_id, kategori_pengeluaran, jumlah_truk, keperluan, petugas, keterangan, created_by) VALUES
  ('2026-11-24', 'DAY', 1, 1,  60.00, 3,  1, 'PINDAH_STOK_TRUK',  5, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Aceh', 1),
  ('2026-11-24', 'DAY', 1, 1,  61.60, 3,  2, 'PINDAH_STOK_TRUK',  5, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Aceh', 1),
  ('2026-11-24', 'DAY', 1, 1, 105.00, 3,  3, 'PINDAH_STOK_TRUK',  9, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Aceh', 1),
  ('2026-11-24', 'DAY', 1, 1, 180.00, 3,  4, 'PINDAH_STOK_TRUK', 17, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Aceh', 1),
  ('2026-11-24', 'DAY', 1, 1,  60.00, 3,  5, 'PINDAH_STOK_TRUK',  5, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Aceh', 1),
  ('2026-11-24', 'DAY', 1, 1,  15.00, 3,  6, 'PINDAH_STOK_TRUK',  1, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Sumut', 1),
  ('2026-11-24', 'DAY', 1, 1,  75.00, 3,  7, 'PINDAH_STOK_TRUK',  4, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Sumut', 1),
  ('2026-11-24', 'DAY', 1, 1, 112.50, 3,  8, 'PINDAH_STOK_TRUK',  5, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Sumut', 1),
  ('2026-11-24', 'DAY', 1, 1, 645.00, 3,  9, 'PINDAH_STOK_TRUK', 30, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Sumut', 1),
  ('2026-11-24', 'DAY', 1, 1, 390.00, 3, 10, 'PINDAH_STOK_TRUK', 18, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Sumut', 1),
  ('2026-11-24', 'DAY', 1, 1,  45.00, 3, 11, 'PINDAH_STOK_TRUK',  2, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Sumut', 1),
  ('2026-11-24', 'DAY', 2, 5,  47.12, 3, 12, 'MITRA_BISNIS',      0, 'Penjualan H2O2 Mitra Bisnis', 'Administrator', 'Pengiriman Laban', 1);

INSERT INTO loading_kapal (id, jenis_pupuk_id, nama_kapal, party_ton, gudang_tujuan, dermaga, tanggal_mulai, muat_awal_ton, tanggal_selesai, status, keterangan, created_by)
VALUES (1, 1, 'KM. SAHABAT SEJATI 8', 4200.00, 'TELUK BAYUR - SUMATERA BARAT', 'DERMAGA TUKS II PIM', '2026-11-23', 512.45, NULL, 'CONTINUED', 'Pengapalan NPK Subsidi', 1);

INSERT INTO loading_kapal_muat (id, loading_kapal_id, tanggal, shift, kompartemen_id, muat_ton, petugas, keterangan, created_by)
VALUES (1, 1, '2026-11-24', 'DAY', 1, 920.75, 'Administrator', 'Muat Day Shift 24 Nov 2026', 1);
