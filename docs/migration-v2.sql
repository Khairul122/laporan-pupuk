-- =====================================================================
-- MIGRASI v1 -> v2: DAILY STOCK PENGELUARAN & PENJUALAN PUPUK NPK - H2O2
-- Kompatibel dengan MySQL 8.4 (ONLY_FULL_GROUP_BY, STRICT_TRANS_TABLES)
-- Non-destruktif terhadap tabel users, activity_logs, dan pengaturan.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- 1. Tambah satuan Ton
INSERT INTO satuan (kode, nama)
SELECT 'Ton', 'Ton'
WHERE NOT EXISTS (SELECT 1 FROM satuan WHERE kode = 'Ton');

SET @satuan_ton_id := (SELECT id FROM satuan WHERE kode = 'Ton' LIMIT 1);

-- 2. Perbarui tabel jenis_pupuk
ALTER TABLE jenis_pupuk
  ADD COLUMN nama_laporan VARCHAR(150) NULL AFTER nama,
  ADD COLUMN tipe_stok VARCHAR(30) NOT NULL DEFAULT 'INBAG' AFTER nama_laporan,
  ADD COLUMN grup_stok_label VARCHAR(60) NULL AFTER tipe_stok,
  ADD COLUMN grup_keluar_label VARCHAR(60) NULL AFTER grup_stok_label;

UPDATE jenis_pupuk
SET nama_laporan = 'NPK PHONSKA 15-10-12 @50 KG',
    tipe_stok = 'INBAG',
    grup_stok_label = 'GUDANG LINI - I',
    grup_keluar_label = 'PENGELUARAN',
    satuan_id = @satuan_ton_id
WHERE kode = 'NPK';

UPDATE jenis_pupuk
SET nama_laporan = 'HIDROGEN PEROXIDE ( H2O2 )',
    tipe_stok = 'LIQUID',
    grup_stok_label = 'TANGKI H2O2',
    grup_keluar_label = 'PENJUALAN',
    satuan_id = @satuan_ton_id
WHERE kode = 'H2O2';

-- 3. Perbarui tabel lokasi
ALTER TABLE lokasi
  ADD COLUMN wilayah VARCHAR(50) NOT NULL DEFAULT 'LAINNYA' AFTER nama,
  ADD COLUMN jenis_pupuk_id INT UNSIGNED NULL AFTER wilayah,
  ADD COLUMN urutan_tampil INT UNSIGNED NOT NULL DEFAULT 100 AFTER jenis_pupuk_id,
  ADD KEY idx_lokasi_wilayah_urut (wilayah, urutan_tampil),
  ADD KEY idx_lokasi_jenis (jenis_pupuk_id),
  ADD CONSTRAINT fk_lokasi_jenis_pupuk FOREIGN KEY (jenis_pupuk_id) REFERENCES jenis_pupuk (id)
    ON UPDATE CASCADE ON DELETE SET NULL;

-- 4. Buat tabel baru: stok_kompartemen
CREATE TABLE stok_kompartemen (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  jenis_pupuk_id INT UNSIGNED NOT NULL,
  kode           VARCHAR(30)  NOT NULL,
  grup_nama      VARCHAR(60)  NULL,
  nama           VARCHAR(60)  NOT NULL,
  urutan         TINYINT UNSIGNED NOT NULL DEFAULT 1,
  is_active      TINYINT(1)   NOT NULL DEFAULT 1,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kompartemen_jenis_kode (jenis_pupuk_id, kode),
  KEY idx_kompartemen_jenis_urut (jenis_pupuk_id, urutan),
  CONSTRAINT fk_kompartemen_jenis FOREIGN KEY (jenis_pupuk_id) REFERENCES jenis_pupuk (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

SET @npk_id := (SELECT id FROM jenis_pupuk WHERE kode = 'NPK' LIMIT 1);
SET @h2o2_id := (SELECT id FROM jenis_pupuk WHERE kode = 'H2O2' LIMIT 1);

INSERT INTO stok_kompartemen (jenis_pupuk_id, kode, grup_nama, nama, urutan, is_active) VALUES
  (@npk_id,  'TRUCKING',   'BAGGING STORAGE', 'TRUCKING',          1, 1),
  (@npk_id,  'COVERSLING', 'BAGGING STORAGE', 'COVERSLING',        2, 1),
  (@npk_id,  'RMS',        NULL,              'RMS',               3, 1),
  (@npk_id,  'NBS',        NULL,              'NBS',               4, 1),
  (@h2o2_id, 'READY',      NULL,              'READY TO SALE',     1, 1),
  (@h2o2_id, 'NOT_READY',  NULL,              'NOT READY TO SALE', 2, 1);

SET @komp_npk_default := (SELECT id FROM stok_kompartemen WHERE jenis_pupuk_id = @npk_id AND kode = 'TRUCKING' LIMIT 1);
SET @komp_h2o2_default := (SELECT id FROM stok_kompartemen WHERE jenis_pupuk_id = @h2o2_id AND kode = 'READY' LIMIT 1);

-- 5. Perbarui tabel stok_masuk (backfill kompartemen_id sebelum NOT NULL)
ALTER TABLE stok_masuk
  ADD COLUMN shift ENUM('DAY','NIGHT') NOT NULL DEFAULT 'DAY' AFTER tanggal,
  ADD COLUMN kompartemen_id INT UNSIGNED NULL AFTER jenis_pupuk_id;

UPDATE stok_masuk sm
JOIN stok_kompartemen sk ON sk.jenis_pupuk_id = sm.jenis_pupuk_id AND sk.urutan = 1
SET sm.kompartemen_id = sk.id
WHERE sm.kompartemen_id IS NULL;

ALTER TABLE stok_masuk
  MODIFY COLUMN kompartemen_id INT UNSIGNED NOT NULL,
  ADD KEY idx_stok_masuk_komp_tgl_shift (kompartemen_id, tanggal, shift),
  ADD CONSTRAINT fk_stok_masuk_kompartemen FOREIGN KEY (kompartemen_id) REFERENCES stok_kompartemen (id)
    ON UPDATE CASCADE ON DELETE RESTRICT;

-- 6. Perbarui tabel pengeluaran (backfill kompartemen_id sebelum NOT NULL)
ALTER TABLE pengeluaran
  ADD COLUMN shift ENUM('DAY','NIGHT') NOT NULL DEFAULT 'DAY' AFTER tanggal,
  ADD COLUMN kompartemen_id INT UNSIGNED NULL AFTER jenis_pupuk_id,
  ADD COLUMN kategori_pengeluaran ENUM('MITRA_BISNIS','PINDAH_STOK_TRUK','PINDAH_STOK_KAPAL','PROMOSI') NOT NULL DEFAULT 'PINDAH_STOK_TRUK' AFTER lokasi_id,
  ADD COLUMN jumlah_truk INT UNSIGNED NOT NULL DEFAULT 0 AFTER kategori_pengeluaran;

UPDATE pengeluaran p
JOIN stok_kompartemen sk ON sk.jenis_pupuk_id = p.jenis_pupuk_id AND sk.urutan = 1
SET p.kompartemen_id = sk.id
WHERE p.kompartemen_id IS NULL;

UPDATE pengeluaran p
JOIN jenis_pupuk jp ON jp.id = p.jenis_pupuk_id
SET p.kategori_pengeluaran = 'MITRA_BISNIS'
WHERE jp.kode = 'H2O2';

ALTER TABLE pengeluaran
  MODIFY COLUMN kompartemen_id INT UNSIGNED NOT NULL,
  ADD KEY idx_pengeluaran_tgl_shift (tanggal, shift),
  ADD KEY idx_pengeluaran_komp_tgl_shift (kompartemen_id, tanggal, shift),
  ADD KEY idx_pengeluaran_kat_tgl (kategori_pengeluaran, tanggal),
  ADD CONSTRAINT fk_pengeluaran_kompartemen FOREIGN KEY (kompartemen_id) REFERENCES stok_kompartemen (id)
    ON UPDATE CASCADE ON DELETE RESTRICT;

-- 7. Perbarui tabel pengaturan
ALTER TABLE pengaturan
  ADD COLUMN logo_kanan_path VARCHAR(255) NULL AFTER logo_path,
  ADD COLUMN judul_laporan_1 VARCHAR(100) NOT NULL DEFAULT 'DAILY STOCK' AFTER prefix_nomor,
  ADD COLUMN judul_laporan_2 VARCHAR(100) NOT NULL DEFAULT 'PENGELUARAN DAN PENJUALAN' AFTER judul_laporan_1,
  ADD COLUMN judul_laporan_3 VARCHAR(100) NOT NULL DEFAULT 'PUPUK NPK - H2O2' AFTER judul_laporan_2,
  ADD COLUMN dermaga_default VARCHAR(100) NOT NULL DEFAULT 'DERMAGA TUKS II PIM' AFTER judul_laporan_3;

-- 8. Perbarui tabel laporan_cetak
ALTER TABLE laporan_cetak
  ADD COLUMN shift ENUM('DAY','NIGHT','ALL') NOT NULL DEFAULT 'ALL' AFTER jenis,
  DROP INDEX uq_laporan_periode,
  ADD UNIQUE KEY uq_laporan_periode (jenis, shift, periode_mulai, periode_selesai, revisi);

-- 9. Buat tabel baru: akumulasi_awal_tahunan
CREATE TABLE akumulasi_awal_tahunan (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tahun                SMALLINT UNSIGNED NOT NULL,
  jenis_pupuk_id       INT UNSIGNED NOT NULL,
  kategori_pengeluaran ENUM('MITRA_BISNIS','PINDAH_STOK_TRUK','PINDAH_STOK_KAPAL','PROMOSI') NOT NULL,
  jumlah_awal          DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  cutoff_tanggal       DATE NULL,
  cutoff_shift         ENUM('DAY','NIGHT') NOT NULL DEFAULT 'NIGHT',
  keterangan           VARCHAR(255) NULL,
  updated_by           INT UNSIGNED NULL,
  created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_akumulasi_tahun_jenis_kat (tahun, jenis_pupuk_id, kategori_pengeluaran),
  KEY idx_akumulasi_updated_by (updated_by),
  CONSTRAINT fk_akumulasi_jenis FOREIGN KEY (jenis_pupuk_id) REFERENCES jenis_pupuk (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_akumulasi_updated_by FOREIGN KEY (updated_by) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_akumulasi_awal CHECK (jumlah_awal >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 10. Buat tabel baru: loading_kapal & loading_kapal_muat
CREATE TABLE loading_kapal (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  jenis_pupuk_id  INT UNSIGNED NOT NULL,
  nama_kapal      VARCHAR(100) NOT NULL,
  party_ton       DECIMAL(12,2) NOT NULL,
  gudang_tujuan   VARCHAR(150) NOT NULL,
  dermaga         VARCHAR(100) NOT NULL DEFAULT 'DERMAGA TUKS II PIM',
  tanggal_mulai   DATE NOT NULL,
  muat_awal_ton   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  tanggal_selesai DATE NULL,
  status          ENUM('CONTINUED','FINISHED') NOT NULL DEFAULT 'CONTINUED',
  keterangan      VARCHAR(255) NULL,
  created_by      INT UNSIGNED NOT NULL,
  updated_by      INT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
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
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  loading_kapal_id INT UNSIGNED NOT NULL,
  tanggal          DATE NOT NULL,
  shift            ENUM('DAY','NIGHT') NOT NULL DEFAULT 'DAY',
  kompartemen_id   INT UNSIGNED NOT NULL,
  muat_ton         DECIMAL(12,2) NOT NULL,
  petugas          VARCHAR(100) NOT NULL,
  keterangan       VARCHAR(255) NULL,
  created_by       INT UNSIGNED NOT NULL,
  updated_by       INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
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

-- 11. View v_stok_kompartemen & v_stok_pupuk
DROP VIEW IF EXISTS v_stok_kompartemen;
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

DROP VIEW IF EXISTS v_stok_pupuk;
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
