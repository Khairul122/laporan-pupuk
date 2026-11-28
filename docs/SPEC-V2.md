# SPEC-V2 — Pembaruan Format Laporan Daily Stock, Pengeluaran, Penjualan & Loading Kapal

Versi rancangan 2.0 · 28 November 2026 · Status: **Siap diimplementasikan**
Dokumen rujukan: `docs/SPEC.md` (v1), `docs/ARSITEKTUR.md`, `docs/format-laporan-contoh.pdf` (contoh: *Selasa, 24 November 2026 - Day Shift*).

---

## 1. Ringkasan Perubahan v1 → v2

Pembaruan v2 menyelaraskan seluruh alur input data, perhitungan stok, pengapalan, akumulasi tahunan, pengaturan kop surat, dan cetakan PDF agar **sama persis** dengan format laporan resmi `DAILY STOCK PENGELUARAN DAN PENJUALAN PUPUK NPK - H2O2`.

Perubahan inti dari v1 ke v2:
1. **Satuan standar menjadi `Ton`:** Produk `NPK PHONSKA 15-10-12 @50 KG` dan `HIDROGEN PEROXIDE ( H2O2 )` sama-sama dicatat dan dilaporkan dalam satuan `Ton` (menggantikan `kg` dan `liter` sebagai satuan utama produk aktif).
2. **Konsep Shift (`DAY` / `NIGHT`):** Laporan harian dicetak per tanggal dan shift (`DAY SHIFT` atau `NIGHT SHIFT`). Transaksi `stok_masuk`, `pengeluaran`, dan `loading_kapal_muat` memiliki kolom `shift`.
3. **Sub-lokasi / Kompartemen Stok (`stok_kompartemen`):**
   - `NPK` (`INBAG` — `GUDANG LINI - I`): `BAGGING STORAGE -> TRUCKING`, `BAGGING STORAGE -> COVERSLING`, `RMS`, `NBS`.
   - `H2O2` (`LIQUID` — `TANGKI H2O2`): `READY TO SALE`, `NOT READY TO SALE`.
4. **Kategori Pengeluaran & Jumlah Truk:** Pengeluaran dikategorikan ke `MITRA_BISNIS`, `PINDAH_STOK_TRUK`, `PINDAH_STOK_KAPAL`, atau `PROMOSI`, serta mencatat `jumlah_truk` untuk rekap `Loading Truck PDS/ Lokal` per wilayah (`ACEH`, `SUMUT`, `SUMBAR`).
5. **Wilayah pada Master Lokasi:** Setiap gudang tujuan (`lokasi`) memiliki `wilayah` (`ACEH`, `SUMUT`, `SUMBAR`, `LAINNYA`), relasi opsional `jenis_pupuk_id`, dan `urutan_tampil`.
6. **Modul Baru: Loading Kapal (`loading_kapal` & `loading_kapal_muat`):** Mencatat pengapalan NPK di dermaga (`DERMAGA TUKS II PIM`) dengan perhitungan otomatis `TOTAL MUAT SEBELUMNYA`, `KUMULATIF`, `BALANCE`, serta status `CONTINUED` / `FINISHED`.
7. **Akumulasi Awal Tahunan (`akumulasi_awal_tahunan`):** Menyimpan saldo kumulatif pengeluaran/penjualan periode tahun berjalan sebelum sistem digunakan (cut-off), agar kolom `TOTAL PENGELUARAN PERIODE {TAHUN}` dan `TOTAL PENJUALAN PERIODE {TAHUN}` pada tabel atas akurat sejak hari pertama pemakaian.
8. **Pengaturan Kop Surat 2 Logo:** Mendukung Logo Kiri (mis. Pupuk Iskandar Muda) dan Logo Kanan (mis. Pupuk Indonesia Holding Company), beserta teks judul laporan 4 baris.
9. **Template PDF Daily Stock:** Layout A4 Portrait 1 halaman penuh yang identik secara struktur, warna, bingkai, pemformatan angka, dan kalkulasi dengan `docs/format-laporan-contoh.pdf`.

---

## 2. Pemetaan Persis PDF Contoh (`24 November 2026 - Day Shift`)

### 2.1 Kop Surat & Subjudul
- **Bingkai luar kop:** Kotak persegi panjang dengan border tipis (`0.75pt solid #000`).
- **Logo Kiri (`logo_path`):** Logo Pupuk Iskandar Muda.
- **Teks Tengah (4 baris, bold, uppercase, rata tengah):**
  1. `DAILY STOCK` (`judul_laporan_1`)
  2. `PENGELUARAN DAN PENJUALAN` (`judul_laporan_2`)
  3. `PUPUK NPK - H2O2` (`judul_laporan_3`)
  4. `TAHUN 2026` (`TAHUN {tahun_periode}`)
- **Logo Kanan (`logo_kanan_path`):** Logo Pupuk Indonesia Holding Company.
- **Subjudul Periode & Shift (merah `#C00000`, bold, uppercase, rata tengah):**
  `SELASA, 24 NOVEMBER 2026 - DAY SHIFT`
  (Format: `{HARI_INDO}, {DD} {BULAN_INDO} {YYYY} - {DAY SHIFT|NIGHT SHIFT}`).

### 2.2 Tabel 1 — `NPK PHONSKA 15-10-12 @50 KG`
| Bagian | Kolom PDF | Sumber Data | Nilai Contoh (24 Nov 2026 Day) |
|---|---|---|---|
| Identitas | `PRODUK` | `jenis_pupuk.nama_laporan` | `NPK PHONSKA 15-10-12 @50 KG` |
| Identitas | `STOK` | `jenis_pupuk.tipe_stok` | `INBAG` |
| `GUDANG LINI - I` | `BAGGING STORAGE → TRUCKING` | Saldo kompartemen `TRUCKING` s.d. `(tanggal, shift)` | `4.368,35` |
| `GUDANG LINI - I` | `BAGGING STORAGE → COVERSLING` | Saldo kompartemen `COVERSLING` s.d. `(tanggal, shift)` | `2.869,00` |
| `GUDANG LINI - I` | `RMS` | Saldo kompartemen `RMS` s.d. `(tanggal, shift)` | `-` (`0.00`) |
| `GUDANG LINI - I` | `NBS` | Saldo kompartemen `NBS` s.d. `(tanggal, shift)` | `-` (`0.00`) |
| Total Stok | `JUMLAH (Ton)` / `TOTAL STOK PRODUK` | Jumlah ke-4 kompartemen NPK | `7.237,35` |
| `PENGELUARAN` | `MITRA BISNIS` | Akumulasi tahunan kategori `MITRA_BISNIS` s.d. `(T, S)` | `-` (`0.00`) |
| `PENGELUARAN` | `PINDAH STOK → TRUK` | Akumulasi tahunan kategori `PINDAH_STOK_TRUK` s.d. `(T, S)` | `289.859,30` |
| `PENGELUARAN` | `PINDAH STOK → KAPAL` | Akumulasi tahunan `PINDAH_STOK_KAPAL` + `loading_kapal_muat` s.d. `(T, S)` | `86.133,20` |
| `PENGELUARAN` | `PROMOSI` | Akumulasi tahunan kategori `PROMOSI` s.d. `(T, S)` | `-` (`0.00`) |
| Total Keluar | `JUMLAH (Ton)` / `TOTAL PENGELUARAN PERIODE {TAHUN}` | Jumlah ke-4 kategori NPK | `375.992,50` |

### 2.3 Tabel 2 — `HIDROGEN PEROXIDE ( H2O2 )`
| Bagian | Kolom PDF | Sumber Data | Nilai Contoh (24 Nov 2026 Day) |
|---|---|---|---|
| Identitas | `PRODUK` | `jenis_pupuk.nama_laporan` | `HIDROGEN PEROXIDE ( H2O2 )` |
| Identitas | `STOK` | `jenis_pupuk.tipe_stok` | `LIQUID` |
| `TANGKI H2O2` | `READY TO SALE` | Saldo kompartemen `READY` s.d. `(tanggal, shift)` | `381,47` |
| `TANGKI H2O2` | `NOT READY TO SALE` | Saldo kompartemen `NOT_READY` s.d. `(tanggal, shift)` | `-` (`0.00`) |
| Total Stok | `JUMLAH (Ton)` / `TOTAL STOK PRODUK` | Jumlah ke-2 kompartemen H2O2 | `381,47` |
| `PENJUALAN` | `MITRA BISNIS` | Akumulasi tahunan H2O2 kategori `MITRA_BISNIS` s.d. `(T, S)` | `3.608,85` |
| `PENJUALAN` | `PROMOSI` | Akumulasi tahunan H2O2 kategori `PROMOSI` s.d. `(T, S)` | `-` (`0.00`) |
| Total Jual | `JUMLAH (Ton)` / `TOTAL PENJUALAN PERIODE {TAHUN}` | Jumlah ke-2 kategori H2O2 | `3.608,85` |

### 2.4 Rincian Kegiatan (Tengah)
- **Judul bagian:** `Rincian Kegiatan` (tengah, bold, garis bawah).
- **Kiri Atas — `Total Pengeluaran Lini I`:**
  1. `NPK PHONSKA 15-10-12 @50 KG`: `SUM(pengeluaran.jumlah)` NPK di Lini I pada `(tanggal, shift)` = **`1.749,10 Ton`**
  2. `HIDROGEN PEROXIDE (H2O2)`: `SUM(pengeluaran.jumlah)` H2O2 pada `(tanggal, shift)` = **`47,12 Ton`**
- **Kanan — `Pengeluaran Lini I` (2 sub-tabel berdampingan, diagregasi per `lokasi_id` pada `(tanggal, shift)`):**
  - **Sub-tabel NPK (`NPK PHONSKA 15-10-12 @50 KG`):**
    - Baris wilayah `ACEH` (latar putih):
      - `ACEH TAMIANG-LANGSA`: `60,0 Ton`
      - `ACEH TENGAH`: `61,6 Ton`
      - `BLANG PIDIE`: `105,0 Ton`
      - `GPP SIGLI`: `180,0 Ton`
      - `GUDANG KUTACANE`: `60,0 Ton`
    - Baris wilayah `SUMUT` (latar biru sangat muda `#D9E1F2`):
      - `DAIRI`: `15,0 Ton`
      - `GD SERDANG BEDAGAI II`: `75,0 Ton`
      - `PADANG SIDEMPUAN II`: `112,5 Ton`
      - `PAYA PASIR`: `645,0 Ton`
      - `KOTA BANGUN`: `390,0 Ton`
      - `SIBOLGA II`: `45,0 Ton`
    - *(Jumlah: 60 + 61,6 + 105 + 180 + 60 + 15 + 75 + 112,5 + 645 + 390 + 45 = **1.749,10 Ton** — cocok 100% dengan Total Pengeluaran Lini I).*
  - **Sub-tabel H2O2 (`H2O2`):**
    - Baris (latar krem `#FCE4D6`):
      - `LABAN`: `47,12 Ton`
- **Kiri Bawah — `Loading Truck PDS/ Lokal`:**
  - Total keseluruhan truk (`SUM(jumlah_truk)` untuk kategori `PINDAH_STOK_TRUK` pada `(tanggal, shift)`): **`101`**
  - Rincian per wilayah (urutan tetap `ACEH`, `SUMUT`, `SUMBAR`):
    - `ACEH`: `41 Truk`
    - `SUMUT`: `60 Truk`
    - `SUMBAR`: `- Truk` (`0`)

### 2.5 Bagian Bawah — `Loading Kapal`
- **Banner atas (hijau muda `#C6E0B4`, bold):**
  - Kiri: `PDS VIA KAPAL - NPK SUBSIDI 15-10-12 @50KG`
  - Kanan: `LOADING KAPAL - DERMAGA TUKS II PIM` (dinamis dari `pengaturan.dermaga_default` atau `loading_kapal.dermaga`)
- **Kolom (header biru keabu-abuan `#D9E1F2`):**
  - `NAMA KAPAL`: `KM. SAHABAT SEJATI 8`
  - `PARTY (Ton)`: `4.200`
  - `GUDANG TUJUAN`: `TELUK BAYUR - SUMATERA BARAT`
  - `LOADING → TANGGAL MULAI`: `23/11/2026` (`dd/mm/YYYY`)
  - `LOADING → MUAT HARI INI (TON)`: `920,75`
  - `LOADING → TOTAL MUAT SEBELUMNYA (TON)`: `512,45`
  - `LOADING → KUMULATIF (TON)`: `1.433,20` (`512,45 + 920,75`)
  - `LOADING → BALANCE (TON)`: `2.766,80` (`4.200,00 - 1.433,20`)
  - `LOADING → TANGGAL SELESAI`: kosong (atau `-`)
  - `LOADING → STATUS`: `CONTINUED` *(catatan: di PDF contoh tertulis `COTINUED`; sistem menggunakan ejaan baku `CONTINUED` / `FINISHED`)*.

---

## 3. Skema Database v2 & Strategi Migrasi

### 3.1 Strategi Migrasi Aman
1. Sediakan skrip **`docs/migration-v2.sql`** untuk memperbarui database `db_laporan_pupuk` yang sudah terpasang dari v1 tanpa menghapus tabel `users`, `activity_logs`, atau `pengaturan`.
2. Perbarui **`docs/database.sql`** agar instalasi baru dan `tests/test_backend.php` (`db_laporan_pupuk_test`) langsung membentuk skema v2 lengkap dengan data awal contoh `24 November 2026 - Day Shift`.
3. Pada proses migrasi v1 → v2, transaksi lama (jika ada data uji v1) tetap valid karena kolom baru di `stok_masuk` dan `pengeluaran` memiliki nilai default (`shift = 'DAY'`, `kategori_pengeluaran = 'PINDAH_STOK_TRUK'`, `jumlah_truk = 0`) dan `kompartemen_id` di-backfill ke kompartemen default (`TRUCKING` untuk NPK, `READY` untuk H2O2) sebelum dikunci `NOT NULL`.

### 3.2 Perubahan Tabel Lama
1. **`satuan`**:
   - Tambah baris `('Ton', 'Ton')`.
2. **`jenis_pupuk`**:
   - Tambah kolom:
     - `nama_laporan VARCHAR(150) NULL AFTER nama`
     - `tipe_stok VARCHAR(30) NOT NULL DEFAULT 'INBAG' AFTER nama_laporan`
     - `grup_stok_label VARCHAR(60) NULL AFTER tipe_stok`
     - `grup_keluar_label VARCHAR(60) NULL AFTER grup_stok_label`
   - Update NPK & H2O2 memakai `satuan_id` dari `Ton`.
3. **`lokasi`**:
   - Tambah kolom:
     - `wilayah VARCHAR(50) NOT NULL DEFAULT 'LAINNYA' AFTER nama`
     - `jenis_pupuk_id INT UNSIGNED NULL AFTER wilayah` (FK `ON UPDATE CASCADE ON DELETE SET NULL`)
     - `urutan_tampil INT UNSIGNED NOT NULL DEFAULT 100 AFTER jenis_pupuk_id`
   - Index baru: `idx_lokasi_wilayah_urut (wilayah, urutan_tampil)`.
4. **`stok_masuk`**:
   - Tambah kolom:
     - `shift ENUM('DAY','NIGHT') NOT NULL DEFAULT 'DAY' AFTER tanggal`
     - `kompartemen_id INT UNSIGNED NOT NULL AFTER jenis_pupuk_id` (di `migration-v2.sql`: tambah nullable dulu, backfill ke kompartemen utama, lalu ubah `NOT NULL` + tambah FK `fk_stok_masuk_kompartemen`).
   - Index baru: `idx_stok_masuk_komp_tgl_shift (kompartemen_id, tanggal, shift)`.
5. **`pengeluaran`**:
   - Tambah kolom:
     - `shift ENUM('DAY','NIGHT') NOT NULL DEFAULT 'DAY' AFTER tanggal`
     - `kompartemen_id INT UNSIGNED NOT NULL AFTER jenis_pupuk_id` (FK `fk_pengeluaran_kompartemen`)
     - `kategori_pengeluaran ENUM('MITRA_BISNIS','PINDAH_STOK_TRUK','PINDAH_STOK_KAPAL','PROMOSI') NOT NULL DEFAULT 'PINDAH_STOK_TRUK' AFTER lokasi_id`
     - `jumlah_truk INT UNSIGNED NOT NULL DEFAULT 0 AFTER kategori_pengeluaran`
   - Index baru:
     - `idx_pengeluaran_tgl_shift (tanggal, shift)`
     - `idx_pengeluaran_komp_tgl_shift (kompartemen_id, tanggal, shift)`
     - `idx_pengeluaran_kat_tgl (kategori_pengeluaran, tanggal)`
6. **`pengaturan`**:
   - Tambah kolom:
     - `logo_kanan_path VARCHAR(255) NULL AFTER logo_path`
     - `judul_laporan_1 VARCHAR(100) NOT NULL DEFAULT 'DAILY STOCK' AFTER prefix_nomor`
     - `judul_laporan_2 VARCHAR(100) NOT NULL DEFAULT 'PENGELUARAN DAN PENJUALAN' AFTER judul_laporan_1`
     - `judul_laporan_3 VARCHAR(100) NOT NULL DEFAULT 'PUPUK NPK - H2O2' AFTER judul_laporan_2`
     - `dermaga_default VARCHAR(100) NOT NULL DEFAULT 'DERMAGA TUKS II PIM' AFTER judul_laporan_3`
7. **`laporan_cetak`**:
   - Tambah kolom:
     - `shift ENUM('DAY','NIGHT','ALL') NOT NULL DEFAULT 'ALL' AFTER jenis`
   - Perbarui unique key `uq_laporan_periode` menjadi `(jenis, shift, periode_mulai, periode_selesai, revisi)`.

### 3.3 Tabel Baru
1. **`stok_kompartemen`**:
   - `id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`
   - `jenis_pupuk_id INT UNSIGNED NOT NULL` (FK -> `jenis_pupuk.id` RESTRICT)
   - `kode VARCHAR(30) NOT NULL` (`TRUCKING`, `COVERSLING`, `RMS`, `NBS`, `READY`, `NOT_READY`)
   - `grup_nama VARCHAR(60) NULL` (`BAGGING STORAGE` untuk `TRUCKING` & `COVERSLING`)
   - `nama VARCHAR(60) NOT NULL`
   - `urutan TINYINT UNSIGNED NOT NULL DEFAULT 1`
   - `is_active TINYINT(1) NOT NULL DEFAULT 1`
   - `created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`
   - `updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`
   - `UNIQUE KEY uq_kompartemen_jenis_kode (jenis_pupuk_id, kode)`
2. **`akumulasi_awal_tahunan`**:
   - `id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`
   - `tahun SMALLINT UNSIGNED NOT NULL`
   - `jenis_pupuk_id INT UNSIGNED NOT NULL` (FK -> `jenis_pupuk.id` RESTRICT)
   - `kategori_pengeluaran ENUM('MITRA_BISNIS','PINDAH_STOK_TRUK','PINDAH_STOK_KAPAL','PROMOSI') NOT NULL`
   - `jumlah_awal DECIMAL(14,2) NOT NULL DEFAULT 0.00` (`CHECK (jumlah_awal >= 0)`)
   - `cutoff_tanggal DATE NULL`
   - `cutoff_shift ENUM('DAY','NIGHT') NOT NULL DEFAULT 'NIGHT'`
   - `keterangan VARCHAR(255) NULL`
   - `updated_by INT UNSIGNED NULL` (FK -> `users.id` SET NULL)
   - `created_at`, `updated_at`
   - `UNIQUE KEY uq_akumulasi_tahun_jenis_kat (tahun, jenis_pupuk_id, kategori_pengeluaran)`
3. **`loading_kapal`**:
   - `id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`
   - `jenis_pupuk_id INT UNSIGNED NOT NULL` (FK -> `jenis_pupuk.id` RESTRICT)
   - `nama_kapal VARCHAR(100) NOT NULL`
   - `party_ton DECIMAL(12,2) NOT NULL` (`CHECK (party_ton > 0)`)
   - `gudang_tujuan VARCHAR(150) NOT NULL`
   - `dermaga VARCHAR(100) NOT NULL DEFAULT 'DERMAGA TUKS II PIM'`
   - `tanggal_mulai DATE NOT NULL`
   - `muat_awal_ton DECIMAL(12,2) NOT NULL DEFAULT 0.00` (`CHECK (muat_awal_ton >= 0)`)
   - `tanggal_selesai DATE NULL`
   - `status ENUM('CONTINUED','FINISHED') NOT NULL DEFAULT 'CONTINUED'`
   - `keterangan VARCHAR(255) NULL`
   - `created_by INT UNSIGNED NOT NULL` (FK -> `users.id` RESTRICT)
   - `updated_by INT UNSIGNED NULL` (FK -> `users.id` SET NULL)
   - `created_at`, `updated_at`
   - `KEY idx_kapal_status_tgl (status, tanggal_mulai)`
4. **`loading_kapal_muat`**:
   - `id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`
   - `loading_kapal_id INT UNSIGNED NOT NULL` (FK -> `loading_kapal.id` RESTRICT)
   - `tanggal DATE NOT NULL`
   - `shift ENUM('DAY','NIGHT') NOT NULL DEFAULT 'DAY'`
   - `kompartemen_id INT UNSIGNED NOT NULL` (FK -> `stok_kompartemen.id` RESTRICT)
   - `muat_ton DECIMAL(12,2) NOT NULL` (`CHECK (muat_ton > 0)`)
   - `petugas VARCHAR(100) NOT NULL`
   - `keterangan VARCHAR(255) NULL`
   - `created_by INT UNSIGNED NOT NULL` (FK -> `users.id` RESTRICT)
   - `updated_by INT UNSIGNED NULL` (FK -> `users.id` SET NULL)
   - `created_at`, `updated_at`
   - `KEY idx_muat_tgl_shift (tanggal, shift)`
   - `KEY idx_muat_kapal_tgl (loading_kapal_id, tanggal, shift)`

### 3.4 Pembaruan View Stok
- **`v_stok_kompartemen`**: menghitung per kompartemen:
  - `total_masuk` = `SUM(stok_masuk.jumlah)`
  - `total_keluar_pengeluaran` = `SUM(pengeluaran.jumlah)`
  - `total_keluar_kapal` = `SUM(loading_kapal_muat.muat_ton)`
  - `total_keluar` = `total_keluar_pengeluaran + total_keluar_kapal`
  - `sisa` = `total_masuk - total_keluar`
  *(Semua agregasi dilakukan lewat subquery terpisah per tabel sebelum `LEFT JOIN` agar aman terhadap `ONLY_FULL_GROUP_BY` dan bebas perkalian silang).*
- **`v_stok_pupuk`**: menjumlahkan `stok_masuk` dikurangi gabungan `pengeluaran` + `loading_kapal_muat` per `jenis_pupuk_id`.

---

## 4. Spesifikasi Fitur & Alur Input

### 4.1 Stok Masuk (`stok-masuk`)
- Field baru: `shift` (`DAY` / `NIGHT`), `kompartemen_id` (otomatis terfilter sesuai `jenis_pupuk_id` yang dipilih).
- Stok masuk mencakup penerimaan, hasil produksi/bagging, serta saldo awal per kompartemen (`TRUCKING`, `COVERSLING`, `RMS`, `NBS`, `READY`, `NOT_READY`).
- Validasi edit/hapus tetap mengacu BR-04 & BR-17: tidak boleh membuat sisa kompartemen maupun sisa total pupuk `< 0`.

### 4.2 Pengeluaran (`pengeluaran`)
- Field input:
  1. `tanggal` (karyawan terkunci hari ini; admin `<=` hari ini).
  2. `shift` (`DAY` atau `NIGHT`, default `DAY`).
  3. `jenis_pupuk_id` (`NPK` / `H2O2`).
  4. `kompartemen_id` (memilih sub-stok sumber: mis. `TRUCKING`/`COVERSLING`/`RMS`/`NBS` untuk NPK, `READY`/`NOT_READY` untuk H2O2). Info sisa stok live (`GET /api/stok/{id}`) menampilkan sisa total **dan** rincian sisa per kompartemen.
  5. `kategori_pengeluaran`:
     - Untuk NPK: `PINDAH_STOK_TRUK` (default), `MITRA_BISNIS`, `PROMOSI`, `PINDAH_STOK_KAPAL`.
     - Untuk H2O2: `MITRA_BISNIS` (default), `PROMOSI`.
  6. `lokasi_id` (dropdown gudang tujuan, dikelompokkan/difilter sesuai jenis pupuk & menampilkan label wilayah, mis. `[ACEH] GPP SIGLI`, `[SUMUT] PAYA PASIR`).
  7. `jumlah` (dalam `Ton`, format Indonesia `1.234,50`).
  8. `jumlah_truk` (integer `>= 0`; tampil aktif terutama untuk `PINDAH_STOK_TRUK`, default `0`).
  9. `keperluan` (teks wajib; di UI otomatis terisi default sesuai kategori bila masih kosong, mis. `"Pengeluaran Lini I - Pindah Stok Truk"`, dapat diubah operator).
  10. `petugas` (default nama login, boleh diubah) & `keterangan` (opsional).
- **Catatan UX:** Sediakan tombol/mode cepat di daftar pengeluaran (atau opsi "Simpan & Input Lagi") agar operator bisa menginput 11 gudang tujuan dalam satu shift dengan cepat tanpa berulang kali memilih tanggal/shift.

### 4.3 Loading Kapal (`kapal`)
- **Daftar Kapal (`/kapal`):** Menampilkan kapal aktif (`CONTINUED`) di bagian atas dan kapal selesai (`FINISHED`), lengkap dengan `Party (Ton)`, `Total Muat Sebelumnya`, `Muat Hari Ini`, `Kumulatif`, `Balance`, `Status`, dan tombol `Input Muat` / `Detail`.
- **Tambah/Edit Pengapalan (`/kapal/create`, `/kapal/{id}/edit` — Admin):**
  - Input: `jenis_pupuk_id` (default NPK), `nama_kapal`, `party_ton`, `gudang_tujuan`, `dermaga` (default dari pengaturan `DERMAGA TUKS II PIM`), `tanggal_mulai`, `muat_awal_ton` (default `0`, dipakai jika kapal sudah mulai muat sebelum sistem digunakan), `status`, `tanggal_selesai`, `keterangan`.
- **Detail & Input Sesi Muat (`/kapal/{id}` — Admin & Karyawan):**
  - Menampilkan ringkasan kartu kapal (`Party`, `Kumulatif`, `Balance`, progress bar `%`).
  - Form input **Muat Harian/Shift**: `tanggal`, `shift`, `kompartemen_id` (default `TRUCKING`), `muat_ton`, `petugas`, `keterangan`.
  - Di sisi kanan/bawah form menampilkan pratinjau live: `Total Muat Sebelumnya`, `Kumulatif Baru`, dan `Sisa Balance`.
  - Daftar riwayat sesi muat per tanggal & shift (karyawan hanya bisa edit/hapus sesi muat miliknya pada hari yang sama; admin bisa edit/hapus semua dengan validasi stok & party).

### 4.4 Akumulasi Awal Tahunan (`akumulasi`) — Admin
- Halaman khusus (`/akumulasi`) untuk mengatur tahun aktif, `cutoff_tanggal`, `cutoff_shift`, dan nilai `jumlah_awal` per kombinasi `(jenis_pupuk, kategori_pengeluaran)`.
- Menampilkan simulasi pratinjau: `Saldo Awal` + `Transaksi Setelah Cut-off` = `Total Periode Saat Ini`.

### 4.5 Pengaturan Kop & Laporan (`pengaturan`) — Admin
- Tambah field upload **Logo Kanan** (`logo_kanan`) dan checkbox `hapus_logo_kanan`, sejajar dengan **Logo Kiri** (`logo`).
- Tambah input `judul_laporan_1` (`DAILY STOCK`), `judul_laporan_2` (`PENGELUARAN DAN PENJUALAN`), `judul_laporan_3` (`PUPUK NPK - H2O2`), `dermaga_default` (`DERMAGA TUKS II PIM`).
- **Pratinjau Kop** di halaman Pengaturan diperbarui menyerupai kotak kop 2 logo pada PDF contoh.

### 4.6 Laporan & Cetak PDF + Export Excel (`laporan`)
- **Laporan Harian (`Daily Stock`):**
  - Parameter: `tanggal` (YYYY-MM-DD) dan `shift` (`DAY` | `NIGHT`, default `DAY`).
  - Checkbox opsional: `sertakan_ttd` (default `0`/tidak dicentang agar 1 halaman identik dengan `format-laporan-contoh.pdf`; jika dicentang, blok tanda tangan dicetak di bawah/halaman berikut beserta nomor laporan).
  - Orientasi: **A4 Portrait (`P`)**.
  - Hak akses: Admin & Karyawan (sesuai keputusan v1 §10 #3).
- **Laporan Bulanan & Tahunan (Khusus Admin):**
  - Tetap menggunakan format kop 2 logo, satuan `Ton`, menambahkan informasi `Shift`, `Kompartemen`, `Kategori`, `Jumlah Truk`, serta bagian rekap `Loading Kapal` pada periode bulan/tahun terkait.
- **Export Excel (`.xlsx`, Khusus Admin):**
  - Sheet 1 (`Data Pengeluaran`): tambah kolom `Shift`, `Kompartemen`, `Kategori`, `Jumlah Truk`.
  - Sheet 2 (`Ringkasan Stok`): tampilkan total per pupuk **dan** rincian stok per kompartemen.
  - Sheet 3 (`Loading Kapal`): rekap pengapalan beserta kumulatif, balance, dan status.

### 4.7 Dashboard v2 (`dashboard`)
- **Kartu Stok Produk:** Menampilkan sisa total per produk (`NPK`: `7.237,35 Ton`, `H2O2`: `381,47 Ton`), plus badge/sub-baris rincian per kompartemen (`Trucking`, `Coversling`, `RMS`, `NBS`, `Ready`, `Not Ready`).
- **Kartu Ringkasan Tambahan:** Total pengeluaran Lini I hari ini (`Ton` & `Truk`) dan status `Loading Kapal` aktif (`CONTINUED`, nama kapal, progress `Kumulatif / Party`).
- **Grafik:** Mempertahankan grafik tren 30 hari, pengeluaran per gudang/wilayah bulan berjalan, dan kategori pengeluaran bulan berjalan.

---

## 5. Aturan Bisnis Tambahan (BR-15 s.d. BR-22)

| Kode | Aturan |
|---|---|
| **BR-15** | Satuan utama produk NPK & H2O2 adalah **Ton** (disimpan `DECIMAL(12,2)` / `DECIMAL(14,2)`). Semua perhitungan memakai `bcmath` skala 2. |
| **BR-16** | Urutan kronologis mutasi menggunakan kunci majemuk `(tanggal ASC, FIELD(shift,'DAY','NIGHT') ASC)`. Laporan `(T, S)` hanya menghitung stok & akumulasi sampai dengan `(T, S)`; mutasi `NIGHT` pada hari `T` tidak memengaruhi laporan `DAY` pada hari `T`. |
| **BR-17** | Pengecekan stok saat input/edit `pengeluaran` dan `loading_kapal_muat` dilakukan di dalam transaksi (`SELECT ... FROM jenis_pupuk WHERE id=? FOR UPDATE`) terhadap **saldo kompartemen asal**, bukan sekadar saldo global pupuk. |
| **BR-18** | Nilai `TOTAL PENGELUARAN PERIODE {TAHUN}` & `TOTAL PENJUALAN PERIODE {TAHUN}` pada `(T, S)` dihitung dari `akumulasi_awal_tahunan.jumlah_awal` ditambah semua `pengeluaran` (dan `loading_kapal_muat` untuk `PINDAH_STOK_KAPAL`) pada tahun `Y` setelah `(cutoff_tanggal, cutoff_shift)` sampai dengan `(T, S)`. Bila tidak ada baris `akumulasi_awal_tahunan` atau `cutoff_tanggal IS NULL`, dihitung semua transaksi tahun `Y` s.d. `(T, S)`. |
| **BR-19** | Pada `loading_kapal`: `total_muat_sebelumnya = muat_awal_ton + SUM(muat_ton sebelum (T, S))`; `kumulatif = total_muat_sebelumnya + muat_hari_ini`; `balance = party_ton - kumulatif`. Total kumulatif seluruh sesi muat kapal tidak boleh melebihi `party_ton` (`kumulatif <= party_ton`). Saat `balance = 0.00`, status otomatis menjadi `FINISHED` dan `tanggal_selesai = tanggal` muat tersebut. Kapal berstatus `FINISHED` menolak input muat baru. |
| **BR-20** | Hak akses Karyawan: dapat input/edit/hapus `pengeluaran` & `loading_kapal_muat` miliknya pada hari input yang sama (`Policy`), serta mencetak PDF harian (`DAY`/`NIGHT`). Hanya Admin yang dapat mengelola `stok_masuk`, master `loading_kapal`, `akumulasi_awal_tahunan`, master data, pengaturan kop, laporan bulanan/tahunan, dan export `.xlsx`. |
| **BR-21** | Validasi kategori per jenis pupuk: `H2O2` hanya boleh `MITRA_BISNIS` atau `PROMOSI` (`jumlah_truk` harus `0`). `NPK` boleh keempat kategori. |
| **BR-22** | Pada PDF Daily Stock, tabel `Pengeluaran Lini I` hanya menampilkan baris lokasi dari transaksi kategori selain kapal (`PINDAH_STOK_TRUK`, `MITRA_BISNIS`, `PROMOSI`) pada `(T, S)`, diagregasi (`SUM`) per `lokasi_id`, dan dipisahkan menjadi sub-tabel `NPK` vs `H2O2`. `Loading Truck PDS/ Lokal` menjumlahkan `jumlah_truk` dari kategori `PINDAH_STOK_TRUK` per `lokasi.wilayah`. |

---

## 6. Aturan Pemformatan PDF Daily Stock (Exact Visual Match)

Untuk menyamai `docs/format-laporan-contoh.pdf`:
1. **Tabel Atas (Stok & Periode Tahunan):** 2 angka di belakang koma (`number_format(..., 2, ',', '.')`), contoh `4.368,35`, `2.869,00`, `289.859,30`. Nilai `0.00` ditampilkan sebagai **`-`**.
2. **Total Pengeluaran Lini I (Rincian Kegiatan kiri atas):** 2 angka di belakang koma (`1.749,10`, `47,12`), `0.00` sebagai `-`.
3. **Tabel Pengeluaran Lini I (Rincian Kegiatan kanan):**
   - Jika angka tidak memiliki digit perseratusan (`abs(val*100) % 10 === 0`), tampilkan **1 desimal** (`60,0`, `61,6`, `105,0`, `112,5`, `645,0`) — persis contoh NPK!
   - Jika memiliki digit perseratusan tidak nol (`abs(val*100) % 10 !== 0`), tampilkan **2 desimal** (`47,12`) — persis contoh H2O2!
4. **Loading Truck PDS/ Lokal:** Bilangan bulat ribuan Indonesia (`101`, `41`, `60`), nilai `0` ditampilkan **`-`**.
5. **Loading Kapal:**
   - `PARTY (Ton)`: tampil tanpa desimal bila bulat (`4.200`), 2 desimal bila ada pecahan.
   - `MUAT HARI INI`, `TOTAL MUAT SEBELUMNYA`, `KUMULATIF`, `BALANCE`: 2 desimal (`920,75`, `512,45`, `1.433,20`, `2.766,80`), dan nilai `0.00` pada `MUAT HARI INI` tampil **`-`**.
   - Tanggal mulai & tanggal selesai kapal: format `dd/mm/YYYY` (`23/11/2026`).
6. **Palet Warna & Gaya Tabel PDF (mPDF):**
   - Header tabel NPK & H2O2 & Banner Loading Kapal: hijau pastel `#C6E0B4`, teks `#000` bold, border `0.6pt solid #000`.
   - Baris total bawah NPK (`TOTAL STOK PRODUK` / `TOTAL PENGELUARAN PERIODE`): kuning pastel `#FFF2CC`.
   - Baris total bawah H2O2 (`TOTAL STOK PRODUK` / `TOTAL PENJUALAN PERIODE`): merah muda pastel `#F4CCCC`.
   - Sub-tabel Rincian NPK: wilayah `ACEH` latar `#FFFFFF`, wilayah `SUMUT` latar `#D9E1F2`, wilayah `SUMBAR` latar `#E2EFDA`.
   - Sub-tabel Rincian H2O2 (`LABAN`): latar `#FCE4D6`.
   - Header tabel Loading Kapal (`NAMA KAPAL` .. `STATUS`): biru muda `#D9E1F2`.
   - Baris data Loading Kapal (`KM. SAHABAT SEJATI 8`): kuning/oranye lembut `#FFE699`.

---

## 7. Edge Cases v2

1. **Shift kosong (belum ada pengeluaran di tanggal & shift yang dicetak):** Tabel stok atas & akumulasi tahunan tetap terhitung s.d. `(tanggal, shift)` tersebut; `Total Pengeluaran Lini I` tampil `0,00` (`-`), sub-tabel rincian menampilkan `"Tidak ada pengeluaran pada shift ini"`, `Loading Truck` tampil `0` (`-`), dan kapal berstatus `CONTINUED` tetap tampil dengan `MUAT HARI INI = -`.
2. **Edit pengeluaran/muat kapal masa lalu oleh admin ketika akumulasi tahunan & stok kompartemen sudah jalan:** Validasi cek saldo kompartemen menggunakan saldo terkini (atau kronologis agar tidak pernah minus di titik mana pun); bila valid, angka laporan harian otomatis menyesuaikan.
3. **Satu kapal muat di Day Shift lalu lanjut di Night Shift pada hari yang sama:** Pada laporan `DAY`, `MUAT HARI INI` = muat Day Shift. Pada laporan `NIGHT`, `MUAT HARI INI` = muat Night Shift, dan `TOTAL MUAT SEBELUMNYA` sudah mencakup muat Day Shift tersebut!
4. **Salah satu dari 2 logo tidak diunggah:** Sel logo tetap berdimensi tetap agar judul 4 baris di tengah tidak bergeser.
5. **Angka desimal besar pada akumulasi tahunan (`375.992,50` / puluhan juta):** Kolom `akumulasi_awal_tahunan.jumlah_awal` bertipe `DECIMAL(14,2)` sehingga aman hingga triliunan ton.
6. **Nama kapal selesai sebelum tanggal laporan yang dicetak mundur:** Laporan tanggal lampau `T` memfilter kapal dengan `tanggal_mulai <= T AND (tanggal_selesai IS NULL OR tanggal_selesai >= T)` sehingga laporan historis tetap akurat meskipun kapal sudah `FINISHED` di hari berikutnya.
