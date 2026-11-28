# Laporan Harian dan Bulanan Pengeluaran Pupuk NPK & H2O2

Aplikasi web pencatatan stok masuk, pengeluaran, serta pelaporan harian, bulanan, dan tahunan pupuk NPK & H2O2.

## URL Resmi Aplikasi
- **URL Utama:** `http://localhost/laporan-pupuk/`
- Akses langsung ke direktori sensitif (seperti `/config/.env` dan `/vendor/`) diblokir (HTTP 403).

## Kredensial Default
- **Username:** `admin`
- **Password:** `Admin#2026`
- Pada login pertama, pengguna wajib mengganti password melalui halaman `/profil/password`.

## Konfigurasi & Database
- Salin/sesuaikan `config/.env` (`APP_URL=http://localhost/laporan-pupuk`, `DB_NAME=db_laporan_pupuk`).
- Impor skema awal dari `docs/database.sql` ke database `db_laporan_pupuk`.
- Contoh keluaran PDF (harian, bulanan, tahunan) dan Excel (`.xlsx`) tersedia di `docs/contoh-pdf/`.
- Aturan nomor laporan tahunan: bulan romawi pada nomor laporan mengikuti bulan terakhir periode (`XII`).

## Pengujian Backend
Jalankan pengujian idempoten menggunakan database terpisah `db_laporan_pupuk_test` (tidak mengubah `db_laporan_pupuk`):

```bash
php tests/test_backend.php
```
