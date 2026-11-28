-- Migrasi: Hapus fitur QR verifikasi (keputusan user, 27 Nov 2026)
-- Aman dijalankan pada db_laporan_pupuk maupun db_laporan_pupuk_test tanpa menghapus data lain.

ALTER TABLE pengaturan
  DROP COLUMN tampilkan_qr;

ALTER TABLE laporan_cetak
  DROP INDEX uq_laporan_token,
  DROP COLUMN token_verifikasi;
