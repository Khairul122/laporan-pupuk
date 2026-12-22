# Laporan Pupuk NPK & H2O2 (v2 — Daily Stock)

Aplikasi web manajemen stok masuk, pengeluaran, loading kapal, serta pelaporan harian (*Daily Stock*), bulanan, dan tahunan untuk **NPK Phonska 15-10-12 @50 KG** dan **Hidrogen Peroksida (H2O2)**. Dibangun menggunakan PHP murni tanpa framework dengan antarmuka modern dan output cetak PDF/Excel siap pakai.

## Tech Stack

- **Backend:** PHP 8.2+ (murni, tanpa framework, arsitektur MVC/Service-Repository)
- **Database:** MySQL 8.0+ / MariaDB
- **Frontend UI:** Tabler UI, Bootstrap 5, ApexCharts
- **Ekspor Dokumen:** mPDF (`^8.2`) untuk PDF & PhpSpreadsheet (`^2.0`) untuk Excel (`.xlsx`)
- **Lingkungan Uji:** Laragon / Apache (`mod_rewrite` aktif)

## Fitur Utama (v2)

- **Stok Masuk & Pengeluaran per Shift (`DAY` / `NIGHT`)** — Pencatatan transaksi berdasarkan shift kerja dan kompartemen penyimpanan (**Bagging Storage**, **RMS**, **NBS**, **Tangki H2O2**).
- **Rincian Wilayah & Jumlah Truk** — Pelacakan distribusi per wilayah tujuan lengkap dengan pencatatan jumlah armada truk dan jenis kegiatan (*Pindah Stok Truk*, *Penjualan Mitra Bisnis*, *Loading Kapal*, dll.).
- **Loading Kapal** — Manajemen muat kapal dengan perhitungan otomatis total muat kumulatif dan sisa *balance* terhadap *party* kapal.
- **Akumulasi Awal Tahunan** — Pengaturan saldo/akumulasi awal tahun per jenis pupuk dan kompartemen oleh Admin.
- **Pengaturan Kop Surat Dual Logo** — Kustomisasi header laporan (logo kiri & logo kanan, nama perusahaan, judul laporan, serta informasi penandatangan).
- **Cetak PDF Laporan** — Format **Daily Stock A4 Portrait**, **Laporan Bulanan**, dan **Laporan Tahunan** melalui mPDF.
- **Export Excel 3 Sheet** — Ekspor laporan terstruktur dalam format `.xlsx` (Ringkasan, Rincian Transaksi, dan Loading Kapal).
- **RBAC (Admin & Karyawan)** — Pemisahan hak akses: Admin mengelola penuh master data, stok masuk, kapal, akumulasi, pengaturan kop, pengguna, dan log; Karyawan fokus pada input pengeluaran dan laporan harian.
- **Log Aktivitas** — Audit trail otomatis untuk setiap aksi login, perubahan data, ekspor laporan, dan manajemen akun.

## Pratinjau Tampilan

| Halaman Login | Dashboard Utama |
| :---: | :---: |
| ![Halaman Login](docs/ss/01-login.png) | ![Dashboard Utama](docs/ss/03-dashboard-atas.png) |

| Detail Loading Kapal | Output PDF Daily Stock (A4 Portrait) |
| :---: | :---: |
| ![Detail Loading Kapal](docs/ss/09c-kapal-detail.png) | ![PDF Daily Stock](docs/ss/18-pdf-daily-stock.png) |

## Prasyarat & Panduan Instalasi

### Prasyarat
- PHP `>= 8.2` dengan ekstensi `pdo_mysql`, `mbstring`, `gd`, `zip`, `xml`, dan `intl` aktif
- MySQL `8.0+` (atau MariaDB yang kompatibel)
- Composer
- Web server Apache dengan `mod_rewrite` aktif (mis. Laragon)

### Langkah Instalasi

1. **Masuk ke direktori proyek dan pasang dependensi Composer:**
   ```bash
   cd D:\Alternatif_D\laragon\www\laporan-pupuk
   composer install
   ```

2. **Salin dan sesuaikan file konfigurasi environment:**
   ```bash
   cp config/.env.example config/.env
   ```
   Sesuaikan nilai `APP_URL`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASS` di `config/.env`.

3. **Buat database dan impor skema:**
   Buat database baru bernama `db_laporan_pupuk`, lalu impor skema utama:
   ```bash
   mysql -u root -p db_laporan_pupuk < docs/database.sql
   mysql -u root -p db_laporan_pupuk < docs/migrasi-excel-2026.sql
   ```
   *(Opsional)* Jika ingin mengisi data contoh v2 tambahan, impor juga:
   ```bash
   mysql -u root -p db_laporan_pupuk < docs/seed-v2-contoh.sql
   ```

4. **Atur permission direktori tulis (khusus Linux/macOS atau server produksi):**
   Pastikan web server memiliki izin tulis ke folder `storage/` (beserta subfolder `logs/`, `mpdf/`, `sessions/`, `tmp/`) dan `public/uploads/`:
   ```bash
   chmod -R 775 storage public/uploads
   ```

5. **Akses aplikasi melalui browser:**
   Buka `http://localhost/laporan-pupuk/`.

## Kredensial Default

Dari `docs/database.sql`, akun Admin bawaan adalah:
- **Username:** `admin`
- **Password:** `Admin#2026`

> **Catatan Keamanan:** Pada login pertama, sistem akan mewajibkan pengguna mengganti password melalui halaman `/profil/password`.

## Struktur Folder Proyek

```text
laporan-pupuk/
├── app/
│   ├── Controllers/     # Handler permintaan HTTP (Auth, Dashboard, Transaksi, Kapal, Laporan, Admin)
│   ├── Core/            # Router, Database, Auth, Session, CSRF, Validator, Helpers
│   ├── Domain/          # Aturan bisnis & konstanta domain
│   ├── Repositories/    # Query & akses data MySQL
│   ├── Services/        # Logika layanan (perhitungan stok, PDF, Excel, log)
│   └── Views/           # Template tampilan Tabler UI & layout cetak PDF
├── config/              # Konfigurasi aplikasi (.env.example, app.php, routes.php)
├── docs/                # Dokumentasi, skema SQL, contoh PDF, dan screenshot (docs/ss/)
├── public/              # Entry point web (index.php), aset statis, dan uploads/
├── storage/             # File runtime (logs/, mpdf/, sessions/, tmp/)
├── tests/               # Skrip pengujian backend & HTTP login
├── vendor/              # Dependensi Composer (mPDF, PhpSpreadsheet)
├── .gitignore
├── composer.json
├── LICENSE
└── README.md
```

## Pengujian Backend

Jalankan pengujian backend idempoten (menggunakan database terpisah `db_laporan_pupuk_test` sehingga tidak mengubah `db_laporan_pupuk`):

```bash
php tests/test_backend.php
```

## Dokumentasi Tambahan

- [Dokumentasi Web Lengkap (PDF)](docs/dokumentasi-web.pdf)
- [Dokumentasi Screenshot Antarmuka (PDF)](docs/dokumentasi-screenshot.pdf)
- [Spesifikasi Teknis v2 (SPEC-V2)](docs/SPEC-V2.md)

## Lisensi

Proyek ini dilisensikan di bawah **MIT License** — lihat file [LICENSE](LICENSE) untuk detail lengkap.