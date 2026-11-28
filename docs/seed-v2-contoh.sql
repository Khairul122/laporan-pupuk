-- =====================================================================
-- SEED DATA CONTOH v2: Skenario Selasa, 24 November 2026 - Day Shift
-- Menghasilkan angka persis seperti docs/format-laporan-contoh.pdf.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';

SET @admin_id := (SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1);
SET @satuan_ton_id := (SELECT id FROM satuan WHERE kode = 'Ton' LIMIT 1);
SET @npk_id := (SELECT id FROM jenis_pupuk WHERE kode = 'NPK' LIMIT 1);
SET @h2o2_id := (SELECT id FROM jenis_pupuk WHERE kode = 'H2O2' LIMIT 1);

-- 1. Pengaturan Kop 2 Logo & Judul 4 Baris
UPDATE pengaturan
SET nama_instansi = 'PT PUPUK ISKANDAR MUDA',
    sub_instansi = 'Departemen Pengantongan & Distribusi',
    alamat = 'Jl. Medan - Banda Aceh, Krueng Geukueh, Aceh Utara',
    kota_laporan = 'Lhokseumawe',
    prefix_nomor = 'LAP-PUPUK',
    logo_path = 'assets/img/logo-pim.jpg',
    logo_kanan_path = 'assets/img/logo-pi.jpg',
    judul_laporan_1 = 'DAILY STOCK',
    judul_laporan_2 = 'PENGELUARAN DAN PENJUALAN',
    judul_laporan_3 = 'PUPUK NPK - H2O2',
    dermaga_default = 'DERMAGA TUKS II PIM',
    pembuat_nama = 'Kepala Shift Gudang',
    pembuat_jabatan = 'Koordinator Pengantongan',
    mengetahui_nama = 'Kepala Bagian Distribusi',
    mengetahui_jabatan = 'VP Pergudangan & Pengapalan'
WHERE id = 1;

-- 2. Bersihkan transaksi & reset contoh agar idempoten
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE loading_kapal_muat;
TRUNCATE TABLE loading_kapal;
TRUNCATE TABLE pengeluaran;
TRUNCATE TABLE stok_masuk;
TRUNCATE TABLE akumulasi_awal_tahunan;
TRUNCATE TABLE laporan_cetak;
DELETE FROM lokasi WHERE kode IN ('BLK-A', 'BLK-B', 'BLK-C');
SET FOREIGN_KEY_CHECKS = 1;

-- 3. Master Lokasi sesuai wilayah & urutan contoh (ACEH, SUMUT, H2O2)
INSERT INTO lokasi (kode, nama, wilayah, jenis_pupuk_id, urutan_tampil, keterangan, is_active) VALUES
  ('ACH-TML', 'ACEH TAMIANG-LANGSA',   'ACEH',    @npk_id,  10, 'Gudang tujuan wilayah Aceh', 1),
  ('ACH-TGH', 'ACEH TENGAH',           'ACEH',    @npk_id,  20, 'Gudang tujuan wilayah Aceh', 1),
  ('ACH-BPD', 'BLANG PIDIE',           'ACEH',    @npk_id,  30, 'Gudang tujuan wilayah Aceh', 1),
  ('ACH-SGL', 'GPP SIGLI',             'ACEH',    @npk_id,  40, 'Gudang tujuan wilayah Aceh', 1),
  ('ACH-KTC', 'GUDANG KUTACANE',       'ACEH',    @npk_id,  50, 'Gudang tujuan wilayah Aceh', 1),
  ('SMT-DAR', 'DAIRI',                 'SUMUT',   @npk_id,  60, 'Gudang tujuan wilayah Sumut', 1),
  ('SMT-SB2', 'GD SERDANG BEDAGAI II', 'SUMUT',   @npk_id,  70, 'Gudang tujuan wilayah Sumut', 1),
  ('SMT-PSP', 'PADANG SIDEMPUAN II',   'SUMUT',   @npk_id,  80, 'Gudang tujuan wilayah Sumut', 1),
  ('SMT-PPS', 'PAYA PASIR',            'SUMUT',   @npk_id,  90, 'Gudang tujuan wilayah Sumut', 1),
  ('SMT-KBG', 'KOTA BANGUN',           'SUMUT',   @npk_id, 100, 'Gudang tujuan wilayah Sumut', 1),
  ('SMT-SBG', 'SIBOLGA II',            'SUMUT',   @npk_id, 110, 'Gudang tujuan wilayah Sumut', 1),
  ('H2O-LBN', 'LABAN',                 'LAINNYA', @h2o2_id, 120, 'Tujuan penjualan H2O2', 1)
ON DUPLICATE KEY UPDATE
  nama = VALUES(nama),
  wilayah = VALUES(wilayah),
  jenis_pupuk_id = VALUES(jenis_pupuk_id),
  urutan_tampil = VALUES(urutan_tampil),
  is_active = 1;

-- 4. Akumulasi Awal Tahunan 2026 (cutoff: 2026-11-23 NIGHT)
INSERT INTO akumulasi_awal_tahunan (tahun, jenis_pupuk_id, kategori_pengeluaran, jumlah_awal, cutoff_tanggal, cutoff_shift, keterangan, updated_by) VALUES
  (2026, @npk_id,  'MITRA_BISNIS',      0.00,      '2026-11-23', 'NIGHT', 'Saldo awal periode 2026 sebelum 24 Nov 2026 Day Shift', @admin_id),
  (2026, @npk_id,  'PINDAH_STOK_TRUK',  288110.20, '2026-11-23', 'NIGHT', 'Akumulasi pindah stok truk s.d. 23 Nov 2026 Night Shift', @admin_id),
  (2026, @npk_id,  'PINDAH_STOK_KAPAL', 85212.45,  '2026-11-23', 'NIGHT', 'Akumulasi pindah stok kapal s.d. 23 Nov 2026 Night Shift', @admin_id),
  (2026, @npk_id,  'PROMOSI',           0.00,      '2026-11-23', 'NIGHT', 'Saldo awal periode 2026 sebelum 24 Nov 2026 Day Shift', @admin_id),
  (2026, @h2o2_id, 'MITRA_BISNIS',      3561.73,   '2026-11-23', 'NIGHT', 'Akumulasi penjualan H2O2 s.d. 23 Nov 2026 Night Shift', @admin_id),
  (2026, @h2o2_id, 'PROMOSI',           0.00,      '2026-11-23', 'NIGHT', 'Saldo awal periode 2026 sebelum 24 Nov 2026 Day Shift', @admin_id);

-- 5. Stok Masuk Awal Kompartemen (2026-11-23 NIGHT)
SET @komp_trucking   := (SELECT id FROM stok_kompartemen WHERE jenis_pupuk_id = @npk_id  AND kode = 'TRUCKING'   LIMIT 1);
SET @komp_coversling := (SELECT id FROM stok_kompartemen WHERE jenis_pupuk_id = @npk_id  AND kode = 'COVERSLING' LIMIT 1);
SET @komp_ready      := (SELECT id FROM stok_kompartemen WHERE jenis_pupuk_id = @h2o2_id AND kode = 'READY'      LIMIT 1);

INSERT INTO stok_masuk (tanggal, shift, nomor_bukti, jenis_pupuk_id, kompartemen_id, jumlah, sumber, keterangan, created_by) VALUES
  ('2026-11-23', 'NIGHT', 'SALDO-NPK-TRK',  @npk_id,  @komp_trucking,   7038.20, 'Saldo Awal Lini I', 'Saldo awal kompartemen Trucking', @admin_id),
  ('2026-11-23', 'NIGHT', 'SALDO-NPK-CVS',  @npk_id,  @komp_coversling, 2869.00, 'Saldo Awal Lini I', 'Saldo awal kompartemen Coversling', @admin_id),
  ('2026-11-23', 'NIGHT', 'SALDO-H2O2-RDY', @h2o2_id, @komp_ready,      428.59,  'Saldo Awal Tangki', 'Saldo awal tangki H2O2 Ready to Sale', @admin_id);

-- 6. Pengeluaran 2026-11-24 DAY SHIFT (NPK = 1.749,10 Ton / 101 Truk; H2O2 = 47,12 Ton)
INSERT INTO pengeluaran (tanggal, shift, jenis_pupuk_id, kompartemen_id, jumlah, satuan_id, lokasi_id, kategori_pengeluaran, jumlah_truk, keperluan, petugas, keterangan, created_by)
SELECT '2026-11-24', 'DAY', @npk_id, @komp_trucking, 60.00, @satuan_ton_id, id, 'PINDAH_STOK_TRUK', 5, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Aceh', @admin_id FROM lokasi WHERE kode = 'ACH-TML'
UNION ALL
SELECT '2026-11-24', 'DAY', @npk_id, @komp_trucking, 61.60, @satuan_ton_id, id, 'PINDAH_STOK_TRUK', 5, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Aceh', @admin_id FROM lokasi WHERE kode = 'ACH-TGH'
UNION ALL
SELECT '2026-11-24', 'DAY', @npk_id, @komp_trucking, 105.00, @satuan_ton_id, id, 'PINDAH_STOK_TRUK', 9, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Aceh', @admin_id FROM lokasi WHERE kode = 'ACH-BPD'
UNION ALL
SELECT '2026-11-24', 'DAY', @npk_id, @komp_trucking, 180.00, @satuan_ton_id, id, 'PINDAH_STOK_TRUK', 17, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Aceh', @admin_id FROM lokasi WHERE kode = 'ACH-SGL'
UNION ALL
SELECT '2026-11-24', 'DAY', @npk_id, @komp_trucking, 60.00, @satuan_ton_id, id, 'PINDAH_STOK_TRUK', 5, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Aceh', @admin_id FROM lokasi WHERE kode = 'ACH-KTC'
UNION ALL
SELECT '2026-11-24', 'DAY', @npk_id, @komp_trucking, 15.00, @satuan_ton_id, id, 'PINDAH_STOK_TRUK', 1, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Sumut', @admin_id FROM lokasi WHERE kode = 'SMT-DAR'
UNION ALL
SELECT '2026-11-24', 'DAY', @npk_id, @komp_trucking, 75.00, @satuan_ton_id, id, 'PINDAH_STOK_TRUK', 4, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Sumut', @admin_id FROM lokasi WHERE kode = 'SMT-SB2'
UNION ALL
SELECT '2026-11-24', 'DAY', @npk_id, @komp_trucking, 112.50, @satuan_ton_id, id, 'PINDAH_STOK_TRUK', 5, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Sumut', @admin_id FROM lokasi WHERE kode = 'SMT-PSP'
UNION ALL
SELECT '2026-11-24', 'DAY', @npk_id, @komp_trucking, 645.00, @satuan_ton_id, id, 'PINDAH_STOK_TRUK', 30, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Sumut', @admin_id FROM lokasi WHERE kode = 'SMT-PPS'
UNION ALL
SELECT '2026-11-24', 'DAY', @npk_id, @komp_trucking, 390.00, @satuan_ton_id, id, 'PINDAH_STOK_TRUK', 18, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Sumut', @admin_id FROM lokasi WHERE kode = 'SMT-KBG'
UNION ALL
SELECT '2026-11-24', 'DAY', @npk_id, @komp_trucking, 45.00, @satuan_ton_id, id, 'PINDAH_STOK_TRUK', 2, 'Pengeluaran Lini I - Pindah Stok Truk', 'Administrator', 'Distribusi Sumut', @admin_id FROM lokasi WHERE kode = 'SMT-SBG'
UNION ALL
SELECT '2026-11-24', 'DAY', @h2o2_id, @komp_ready, 47.12, @satuan_ton_id, id, 'MITRA_BISNIS', 0, 'Penjualan H2O2 Mitra Bisnis', 'Administrator', 'Pengiriman Laban', @admin_id FROM lokasi WHERE kode = 'H2O-LBN';

-- 7. Loading Kapal KM. SAHABAT SEJATI 8 & Muat 2026-11-24 DAY SHIFT
INSERT INTO loading_kapal (jenis_pupuk_id, nama_kapal, party_ton, gudang_tujuan, dermaga, tanggal_mulai, muat_awal_ton, tanggal_selesai, status, keterangan, created_by)
VALUES (@npk_id, 'KM. SAHABAT SEJATI 8', 4200.00, 'TELUK BAYUR - SUMATERA BARAT', 'DERMAGA TUKS II PIM', '2026-11-23', 512.45, NULL, 'CONTINUED', 'Pengapalan NPK Subsidi', @admin_id);

SET @kapal_id := LAST_INSERT_ID();

INSERT INTO loading_kapal_muat (loading_kapal_id, tanggal, shift, kompartemen_id, muat_ton, petugas, keterangan, created_by)
VALUES (@kapal_id, '2026-11-24', 'DAY', @komp_trucking, 920.75, 'Administrator', 'Muat Day Shift 24 Nov 2026', @admin_id);
