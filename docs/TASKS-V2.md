# TASKS-V2 — Rencana Kerja Pembaruan Laporan Daily Stock (v2)

Pemilik: **CC** = Core Coder (backend & DB), **UI** = UI & Visual Engineer, **RV** = Reviewer & Debugger, **QA** = QA Tester.
Rujukan wajib: `docs/SPEC-V2.md`, `docs/ARSITEKTUR.md`, `docs/format-laporan-contoh.pdf`.
Aturan kerja paralel: **CC** dan **UI** terikat oleh **Kontrak Data §3** di dokumen ini. CC mengirim struktur array persis seperti kontrak; UI merender tanpa SQL dan tanpa logika bisnis.

---

## 1. Urutan Fase Eksekusi

### Fase V2-0 — Migrasi Skema & Data Seed Contoh (CC)
| ID | Owner | Task | Kriteria Selesai |
|---|---|---|---|
| **CC-V2-01** | CC | Buat `docs/migration-v2.sql` (skrip `ALTER TABLE` + tabel baru + view `v_stok_kompartemen` + update `v_stok_pupuk`) dan perbarui `docs/database.sql` sesuai `SPEC-V2.md §3`. | Kedua SQL bebas error di MySQL 8.4 (`ONLY_FULL_GROUP_BY`, `STRICT_TRANS_TABLES`); view `v_stok_pupuk` & `v_stok_kompartemen` teruji. |
| **CC-V2-02** | CC | Siapkan aset logo default dari `docs/format-laporan-contoh.pdf` (logo kiri PIM & logo kanan Pupuk Indonesia) ke `public/uploads/logo/` (atau `public/assets/img/`), lalu buat seeder/data awal persis skenario **24 November 2026 - Day Shift** (`docs/seed-v2-contoh.sql` + masuk di `database.sql` atau skrip terpisah yang aman). | Seluruh angka seed (lihat §4) masuk ke DB tanpa error; `v_stok_kompartemen` menunjukkan `TRUCKING = 4.368,35`, `COVERSLING = 2.869,00`, `READY = 381,47`. |

### Fase V2-1 — Domain, Repository & Service v2 (CC)
| ID | Owner | Task | Kriteria Selesai |
|---|---|---|---|
| **CC-V2-03** | CC | Perbarui `helpers.php` (`format_ton_laporan()`, `hari_indo()`, `shift_label()`) dan ValueObject `Periode` / `Shift` enum (`DAY`, `NIGHT`). | Unit test helper format: `0.00`→`-`, `60.00`→`60,0`, `47.12`→`47,12`, `4200.00`→`4.200`. |
| **CC-V2-04** | CC | Buat `KompartemenRepository`, perbarui `StokRepository` (saldo per kompartemen s.d. `(tanggal, shift)`, validasi kronologis), dan perbarui `StokService` + `StokController::sisaJson` (kembalikan juga daftar sisa per kompartemen). | `GET /api/stok/1` mengembalikan sisa total NPK dan rincian per kompartemen. |
| **CC-V2-05** | CC | Perbarui `JenisPupukRepository`, `LokasiRepository` (kolom `wilayah`, `jenis_pupuk_id`, `urutan_tampil`), `MasterDataService`, & `LokasiController`. | CRUD Lokasi menyimpan wilayah (`ACEH`/`SUMUT`/`SUMBAR`/`LAINNYA`), produk terkait, dan urutan tampil. |
| **CC-V2-06** | CC | Perbarui `StokMasukRepository`, `StokMasukService`, & `StokMasukController` untuk mendukung `shift` dan `kompartemen_id` (BR-17). | Input/edit/hapus stok masuk mengunci & memvalidasi saldo per kompartemen. |
| **CC-V2-07** | CC | Perbarui `PengeluaranRepository`, `PengeluaranService`, & `PengeluaranController` untuk `shift`, `kompartemen_id`, `kategori_pengeluaran`, `jumlah_truk`, validasi BR-17 & BR-21, serta filter `shift`/`kategori`. | Input pengeluaran ke `ACEH`/`SUMUT` cek saldo kompartemen; `H2O2` menolak kategori kapal/truk. |
| **CC-V2-08** | CC | Buat modul **Loading Kapal**: `LoadingKapalRepository`, `LoadingKapalMuatRepository`, `LoadingKapalService` (BR-19: hitung `total_muat_sebelumnya`, `kumulatif`, `balance`, auto `FINISHED`), `LoadingKapalPolicy` (karyawan hanya edit/hapus sesi muat miliknya di hari sama), & `LoadingKapalController` + rute `/kapal*`. | Simulasi `KM. SAHABAT SEJATI 8` (`Party 4.200`, `muat_awal 512,45`, `muat 920,75`) menghasilkan `Kumulatif 1.433,20`, `Balance 2.766,80`, status `CONTINUED`; melebihi `4.200` ditolak. |
| **CC-V2-09** | CC | Buat modul **Akumulasi Awal Tahunan**: `AkumulasiAwalRepository`, `AkumulasiAwalService`, `AkumulasiAwalController` (`/akumulasi`), serta perbarui `PengaturanRepository`, `PengaturanService`, `UploadService`, `PengaturanController` (upload `logo_kanan`, `judul_laporan_1..3`, `dermaga_default`). | Admin bisa ubah saldo awal tahunan dan upload 2 logo kiri-kanan dengan validasi MIME/ukuran yang sama amannya. |
| **CC-V2-10** | CC | Perbarui `DashboardService` (rincian kompartemen, ringkasan Lini I hari ini, status Loading Kapal aktif) & `ExportService` (kolom baru di Sheet 1, kompartemen di Sheet 2, Sheet 3 `Loading Kapal`). | Dashboard & export `.xlsx` menampilkan data v2 tanpa warning/error. |
| **CC-V2-11** | CC | Perbarui `LaporanService`, `NomorLaporanService` (dukung `shift`), `PdfService`, & `LaporanController` untuk membangun data lengkap **Daily Stock** sesuai Kontrak §3.7 dan merender `pdf/daily-stock.php` pada A4 Portrait. | `GET /laporan/pdf?jenis=harian&tanggal=2026-11-24&shift=DAY` menghasilkan data identik dengan tabel §4. |
| **CC-V2-12** | CC | Perbarui `tests/test_backend.php` dan `tests/test_http_login.php` untuk mencakup seluruh skenario v2 (kompartemen, shift, loading kapal, akumulasi tahunan, laporan daily stock). | Semua test suite lulus 100% di `db_laporan_pupuk_test`. |

### Fase V2-2 — Pembaruan UI Form, Menu & Dashboard (UI, paralel setelah Kontrak §3 disepakati)
| ID | Owner | Task | Kriteria Selesai |
|---|---|---|---|
| **UI-V2-01** | UI | Perbarui `app/Core/View.php` (atau minta CC tambah item menu `Loading Kapal` & `Akumulasi Tahunan` di `$menu`) dan rapikan sidebar bila ada penyesuaian ikon/badge. | Menu `Loading Kapal` tampil untuk admin & karyawan; `Akumulasi Awal` khusus admin. |
| **UI-V2-02** | UI | Perbarui `stok-masuk/index.php` & `stok-masuk/form.php` (pilih `Shift` & `Kompartemen` dinamis berdasarkan `Jenis Pupuk` via JS). | Pilihan kompartemen otomatis berubah saat user mengganti NPK ↔ H2O2. |
| **UI-V2-03** | UI | Perbarui `pengeluaran/index.php`, `pengeluaran/form.php`, `stok/index.php`, & `public/assets/js/app.js` (field `Shift`, `Kompartemen Asal` dengan live sisa per kompartemen, `Kategori`, `Jumlah Truk`, default `Keperluan` otomatis; tabel stok menampilkan breakdown per kompartemen). | Form ramah input cepat, sisa stok kompartemen tampil live, mobile responsive tetap rapi. |
| **UI-V2-04** | UI | Buat views modul **Loading Kapal**: `kapal/index.php`, `kapal/form.php`, `kapal/show.php` (kartu info kapal, progress bar muat, form input sesi muat dengan kalkulasi live `Kumulatif` & `Balance` di JS). | User melihat proyeksi `Kumulatif` & `Balance` sebelum menekan Simpan. |
| **UI-V2-05** | UI | Perbarui `master/lokasi/{index,form}.php` (kolom `Wilayah`, `Produk`, `Urutan`) dan buat `akumulasi/index.php` (tabel input saldo awal per kategori + pratinjau total). | Semua label dan validasi field konsisten dengan konvensi Tabler v1. |
| **UI-V2-06** | UI | Perbarui `pengaturan/index.php` (upload `Logo Kiri` + `Logo Kanan`, input `Judul Laporan 1..3`, `Dermaga Default`, dan **Pratinjau Kop 2 Logo** bergaya kotak laporan contoh). | Pratinjau kop langsung mencerminkan kedua logo dan 4 baris judul. |
| **UI-V2-07** | UI | Perbarui `dashboard/index.php` (tampilkan breakdown kompartemen di kartu stok, kartu ringkasan Lini I hari ini & status Loading Kapal aktif) dan `laporan/index.php` (pilihan `Shift` untuk laporan harian + checkbox opsional tanda tangan). | Seluruh widget dashboard terisi rapi dan tidak pecah saat data kosong. |

### Fase V2-3 — Template PDF Daily Stock Identik Contoh (UI + CC)
| ID | Owner | Task | Kriteria Selesai |
|---|---|---|---|
| **UI-V2-08** | UI | Buat `app/Views/pdf/daily-stock.php` beserta partial/CSS khusus (`_daily-kop.php`, `_daily-tabel-produk.php`, `_daily-rincian.php`, `_daily-kapal.php`, `daily-style.css.php`) menggunakan pure HTML table & CSS yang didukung penuh oleh mPDF agar tata letak, font, padding, border, warna pastel, dan perataan teks **sama persis 1 halaman A4 Portrait** dengan `docs/format-laporan-contoh.pdf`. | Hasil render PDF untuk `2026-11-24 DAY SHIFT` dibandingkan side-by-side dengan `format-laporan-contoh.pdf` dan cocok secara visual & angka. |

### Fase V2-4 — Audit & Pengujian Akhir (RV & QA)
| ID | Owner | Task | Kriteria Selesai |
|---|---|---|---|
| **RV-V2-01** | RV | Audit keamanan & arsitektur v2 (SQLi, XSS di PDF Daily Stock termasuk nama kapal/gudang/kop, CSRF semua POST `/kapal*` & `/akumulasi`, Policy karyawan pada sesi muat kapal, transaksi locking kompartemen, `ONLY_FULL_GROUP_BY`). | Nol temuan kritis/tinggi. |
| **QA-V2-01..08** | QA | Uji end-to-end seluruh skenario v2 + cetak PDF `2026-11-24 DAY SHIFT` dan bandingkan visual & seluruh angkanya dengan `docs/format-laporan-contoh.pdf`. | Semua skenario QA lulus; screenshot PDF hasil render terverifikasi identik. |

---

## 2. Daftar Rute Baru & Perubahan Rute (`config/routes.php`)

| Method | Path | Controller@method | Middleware |
|---|---|---|---|
| GET | `/kapal` | `LoadingKapalController@index` | `auth`, `password_change` |
| GET | `/kapal/create` | `LoadingKapalController@create` | `auth`, `admin`, `password_change` |
| POST | `/kapal` | `LoadingKapalController@store` | `auth`, `admin`, `password_change`, `csrf` |
| GET | `/kapal/{id:\d+}/edit` | `LoadingKapalController@edit` | `auth`, `admin`, `password_change` |
| POST | `/kapal/{id:\d+}/update` | `LoadingKapalController@update` | `auth`, `admin`, `password_change`, `csrf` |
| POST | `/kapal/{id:\d+}/delete` | `LoadingKapalController@destroy` | `auth`, `admin`, `password_change`, `csrf` |
| GET | `/kapal/{id:\d+}` | `LoadingKapalController@show` | `auth`, `password_change` |
| POST | `/kapal/{id:\d+}/muat` | `LoadingKapalController@storeMuat` | `auth`, `password_change`, `csrf` |
| POST | `/kapal/muat/{muatId:\d+}/update` | `LoadingKapalController@updateMuat` | `auth`, `password_change`, `csrf` |
| POST | `/kapal/muat/{muatId:\d+}/delete` | `LoadingKapalController@destroyMuat` | `auth`, `password_change`, `csrf` |
| GET | `/akumulasi` | `AkumulasiAwalController@index` | `auth`, `admin`, `password_change` |
| POST | `/akumulasi` | `AkumulasiAwalController@update` | `auth`, `admin`, `password_change`, `csrf` |

---

## 3. Kontrak Data Controller/Service → View (v2)

Semua aturan konvensi v1 (`TASKS.md §2`) tetap berlaku: `snake_case` bahasa Indonesia, angka dikirim mentah + `_fmt`, semua teks di view wajib `e()`.

### 3.1 `stok-masuk/form.php` & `stok-masuk/index.php`
```php
// form.php tambahan pada $item & opsi baru
$item['shift']          // 'DAY'|'NIGHT'
$item['kompartemen_id'] // ?int
$opsi_shift = [['value' => 'DAY', 'label' => 'Day Shift'], ['value' => 'NIGHT', 'label' => 'Night Shift']];
$opsi_kompartemen_by_jenis // array<int /*jenis_pupuk_id*/, array<array{id:int, kode:string, nama:string, grup_nama:?string}>>

// index.php tambahan pada setiap baris $rows
$row['shift']            // 'DAY'|'NIGHT'
$row['shift_label']      // 'Day Shift'|'Night Shift'
$row['kompartemen_nama'] // 'TRUCKING' | 'COVERSLING' | 'READY TO SALE' | ...
```

### 3.2 `pengeluaran/form.php`, `pengeluaran/index.php`, & `/api/stok/{id}`
```php
// form.php tambahan pada $item
$item['shift']                // 'DAY'|'NIGHT'
$item['kompartemen_id']       // ?int
$item['kategori_pengeluaran'] // 'PINDAH_STOK_TRUK'|'MITRA_BISNIS'|'PINDAH_STOK_KAPAL'|'PROMOSI'
$item['jumlah_truk']          // int (string untuk input, default '0')

// opsi baru
$opsi_shift                // [['value'=>'DAY','label'=>'Day Shift'], ['value'=>'NIGHT','label'=>'Night Shift']]
$opsi_kompartemen_by_jenis // array<int, array<array{id:int, kode:string, nama:string, grup_nama:?string, sisa:string, sisa_fmt:string}>>
$opsi_kategori_by_jenis    // array<int, array<array{value:string, label:string}>>
// modifikasi $opsi_lokasi: tambah field wilayah & jenis_pupuk_id
$opsi_lokasi               // array<array{id:int, kode:string, nama:string, wilayah:string, jenis_pupuk_id:?int}>

// GET /api/stok/{id} JSON tambahan:
{
  "jenis_pupuk_id": 1,
  "satuan": "Ton",
  "sisa": "7237.35",
  "sisa_fmt": "7.237,35",
  "status": "aman",
  "kompartemen": [
    {"id": 1, "kode": "TRUCKING", "nama": "TRUCKING", "grup_nama": "BAGGING STORAGE", "sisa": "4368.35", "sisa_fmt": "4.368,35"},
    {"id": 2, "kode": "COVERSLING", "nama": "COVERSLING", "grup_nama": "BAGGING STORAGE", "sisa": "2869.00", "sisa_fmt": "2.869,00"}
  ]
}

// pengeluaran/index.php tambahan pada setiap PengeluaranRow
$row['shift']           // 'DAY'|'NIGHT'
$row['kompartemen_nama']
$row['kategori_kode']
$row['kategori_label']  // 'Pindah Stok (Truk)', 'Mitra Bisnis', dll.
$row['jumlah_truk']     // int
$row['wilayah']         // 'ACEH'|'SUMUT'|'SUMBAR'|'LAINNYA'
```

### 3.3 `kapal/index.php`, `kapal/form.php`, & `kapal/show.php`
```php
// kapal/index.php
$rows array<array{
  id:int, nama_kapal:string, jenis_kode:string, jenis_nama:string,
  party_ton:string, party_fmt:string, gudang_tujuan:string, dermaga:string,
  tanggal_mulai:string, tanggal_mulai_fmt:string,
  tanggal_selesai:?string, tanggal_selesai_fmt:?string,
  muat_awal_fmt:string, total_muat_fmt:string, kumulatif_fmt:string,
  balance:string, balance_fmt:string, persen:int,
  status:'CONTINUED'|'FINISHED', can_edit:bool
}>
$filter array{status:?string, q:?string}

// kapal/form.php (create & edit kapal)
$mode 'create'|'edit'
$action_url string
$item array{id:?int, jenis_pupuk_id:int, nama_kapal:string, party_ton:string, gudang_tujuan:string,
            dermaga:string, tanggal_mulai:string, muat_awal_ton:string, tanggal_selesai:string,
            status:string, keterangan:string}
$opsi_jenis array<array{id:int, kode:string, nama:string}>

// kapal/show.php (detail & input sesi muat)
$kapal array{
  id:int, nama_kapal:string, jenis_pupuk_id:int, jenis_nama:string, dermaga:string, gudang_tujuan:string,
  tanggal_mulai_fmt:string, tanggal_selesai_fmt:?string,
  party_ton:string, party_fmt:string,
  muat_awal_ton:string, muat_awal_fmt:string,
  total_muat_sistem:string, total_muat_sistem_fmt:string,
  kumulatif:string, kumulatif_fmt:string,
  balance:string, balance_fmt:string,
  persen:int, status:'CONTINUED'|'FINISHED'
}
$muat_rows array<array{
  id:int, tanggal:string, tanggal_fmt:string, shift:'DAY'|'NIGHT', shift_label:string,
  kompartemen_nama:string, muat_ton:string, muat_fmt:string,
  petugas:string, keterangan:?string, dibuat_oleh:string,
  can_edit:bool, can_delete:bool
}>
$form_muat array{
  action_url:string, tanggal:string, shift:string, kompartemen_id:int,
  muat_ton:string, petugas:string, keterangan:string,
  tanggal_terkunci:bool, tanggal_max:string
}
$opsi_kompartemen array<array{id:int, kode:string, nama:string, grup_nama:?string, sisa:string, sisa_fmt:string}>
$opsi_shift array
```

### 3.4 `akumulasi/index.php` & `master/lokasi/*`
```php
// akumulasi/index.php
$tahun int
$opsi_tahun int[]
$cutoff_tanggal string
$cutoff_shift 'DAY'|'NIGHT'
$rows array<array{
  jenis_pupuk_id:int, jenis_kode:string, jenis_nama:string,
  kategori:string, kategori_label:string,
  jumlah_awal:string, jumlah_awal_fmt:string,
  transaksi_setelah_cutoff_fmt:string, total_periode_fmt:string
}>

// master/lokasi/form.php & index.php tambahan:
$item['wilayah']        // 'ACEH'|'SUMUT'|'SUMBAR'|'LAINNYA'
$item['jenis_pupuk_id'] // ?int
$item['urutan_tampil']  // int
$opsi_wilayah = ['ACEH', 'SUMUT', 'SUMBAR', 'LAINNYA'];
$opsi_jenis   // [['id'=>1,'nama'=>'NPK...'], ['id'=>2,'nama'=>'H2O2...']]
```

### 3.5 `pengaturan/index.php`
```php
// Tambahan pada $item:
$item['judul_laporan_1'] // default 'DAILY STOCK'
$item['judul_laporan_2'] // default 'PENGELUARAN DAN PENJUALAN'
$item['judul_laporan_3'] // default 'PUPUK NPK - H2O2'
$item['dermaga_default'] // default 'DERMAGA TUKS II PIM'

// Tambahan variabel root:
$logo_kanan_url ?string
// Catatan: $logo_url tetap menjadi Logo Kiri.
```

### 3.6 `dashboard/index.php` & `stok/index.php`
```php
// Tambahan pada setiap elemen $stok_cards (dashboard) dan $stok_rows (stok/index):
$card['kompartemen'] = array<array{
  id:int, kode:string, nama:string, grup_nama:?string, sisa:string, sisa_fmt:string
}>;

// Tambahan di dashboard/index.php:
$ringkasan_lini1 array{
  tanggal_fmt:string,
  npk_hari_ini_fmt:string,
  h2o2_hari_ini_fmt:string,
  total_truk_hari_ini:int
}
$kapal_aktif array<array{
  id:int, nama_kapal:string, gudang_tujuan:string, party_fmt:string,
  kumulatif_fmt:string, balance_fmt:string, persen:int
}>
```

### 3.7 `laporan/index.php` & PDF Daily Stock (`pdf/daily-stock.php`)
```php
// laporan/index.php tambahan:
$default['shift'] = 'DAY'; // 'DAY'|'NIGHT'
$opsi_shift = [['value'=>'DAY','label'=>'Day Shift'], ['value'=>'NIGHT','label'=>'Night Shift']];

// pdf/daily-stock.php — dirender mPDF A4 Portrait
$kop = [
  'logo_kiri_file'  => ?string, // path absolut filesystem
  'logo_kanan_file' => ?string, // path absolut filesystem
  'judul_1'         => string,  // 'DAILY STOCK'
  'judul_2'         => string,  // 'PENGELUARAN DAN PENJUALAN'
  'judul_3'         => string,  // 'PUPUK NPK - H2O2'
  'judul_4'         => string,  // 'TAHUN 2026'
  'subjudul_shift'  => string,  // 'SELASA, 24 NOVEMBER 2026 - DAY SHIFT'
];

$npk_blok = [
  'produk_label'  => string,    // 'NPK PHONSKA 15-10-12 @50 KG'
  'stok_label'    => string,    // 'INBAG'
  'tahun'         => int,       // 2026
  'trucking_fmt'  => string,    // '4.368,35' atau '-'
  'coversling_fmt'=> string,    // '2.869,00' atau '-'
  'rms_fmt'       => string,    // '-'
  'nbs_fmt'       => string,    // '-'
  'total_stok_fmt'=> string,    // '7.237,35'
  'mitra_fmt'     => string,    // '-'
  'truk_fmt'      => string,    // '289.859,30'
  'kapal_fmt'     => string,    // '86.133,20'
  'promosi_fmt'   => string,    // '-'
  'total_keluar_fmt' => string, // '375.992,50'
];

$h2o2_blok = [
  'produk_label'     => string, // 'HIDROGEN PEROXIDE ( H2O2 )'
  'stok_label'       => string, // 'LIQUID'
  'tahun'            => int,    // 2026
  'ready_fmt'        => string, // '381,47'
  'not_ready_fmt'    => string, // '-'
  'total_stok_fmt'   => string, // '381,47'
  'mitra_fmt'        => string, // '3.608,85'
  'promosi_fmt'      => string, // '-'
  'total_jual_fmt'   => string, // '3.608,85'
];

$rincian_kegiatan = [
  'total_lini1' => [
    'npk_label'  => 'NPK PHONSKA 15-10-12 @50 KG',
    'npk_fmt'    => string,     // '1.749,10'
    'h2o2_label' => 'HIDROGEN PEROXIDE (H2O2)',
    'h2o2_fmt'   => string,     // '47,12'
  ],
  'npk_lokasi' => array<array{nama:string, wilayah:string, jumlah_fmt:string, satuan:string}>,
  // contoh jumlah_fmt NPK: '60,0', '61,6', '105,0', ..., satuan: 'Ton'
  'h2o2_lokasi' => array<array{nama:string, wilayah:string, jumlah_fmt:string, satuan:string}>,
  // contoh: [['nama'=>'LABAN', 'wilayah'=>'LAINNYA', 'jumlah_fmt'=>'47,12', 'satuan'=>'Ton']]
  'loading_truck' => [
    'total_fmt' => string,      // '101'
    'wilayah'   => array<array{nama:string, jumlah_fmt:string}>,
    // urutan wajib: ACEH ('41'), SUMUT ('60'), SUMBAR ('-')
  ],
];

$loading_kapal = [
  'judul_kiri'  => 'PDS VIA KAPAL - NPK SUBSIDI 15-10-12 @50KG',
  'judul_kanan' => 'LOADING KAPAL - DERMAGA TUKS II PIM',
  'rows'        => array<array{
    nama_kapal:string,
    party_fmt:string,           // '4.200'
    gudang_tujuan:string,       // 'TELUK BAYUR - SUMATERA BARAT'
    tanggal_mulai_fmt:string,   // '23/11/2026'
    muat_hari_ini_fmt:string,   // '920,75'
    muat_sebelumnya_fmt:string, // '512,45'
    kumulatif_fmt:string,       // '1.433,20'
    balance_fmt:string,         // '2.766,80'
    tanggal_selesai_fmt:string, // '' atau '25/11/2026'
    status:'CONTINUED'|'FINISHED'
  }>,
];

$sertakan_ttd bool;             // default false pada Daily Stock; bila true cetak blok $ttd & $laporan['nomor']
$ttd ?array;                    // kontrak lama bila $sertakan_ttd = true
$laporan array{jenis:string, nomor:string, tahun:int, tanggal_fmt:string, shift:string};
```

---

## 4. Data Seed Referensi Exact Match (`24 November 2026 - DAY SHIFT`)

CC wajib memasukkan data seed berikut ke `database.sql` / `seed-v2-contoh.sql` agar pencetakan pertama langsung menghasilkan angka identik dengan `format-laporan-contoh.pdf`:

1. **Akumulasi Awal Tahunan (`tahun = 2026`, `cutoff_tanggal = '2026-11-23'`, `cutoff_shift = 'NIGHT'`):**
   - `NPK` + `PINDAH_STOK_TRUK`: **`288110.20`** *(+ `1749.10` hari ini = `289.859,30`)*
   - `NPK` + `PINDAH_STOK_KAPAL`: **`85212.45`** *(+ `920.75` hari ini = `86.133,20`)*
   - `NPK` + `MITRA_BISNIS`: `0.00`, `PROMOSI`: `0.00`
   - `H2O2` + `MITRA_BISNIS`: **`3561.73`** *(+ `47.12` hari ini = `3.608,85`)*
   - `H2O2` + `PROMOSI`: `0.00`
2. **Stok Masuk Awal Kompartemen (tanggal `'2026-11-23'`, `shift = 'NIGHT'`):**
   - `NPK - TRUCKING`: **`7038.20`** *(setelah dikurangi pengeluaran truk `1749.10` + muat kapal `920.75` pada `2026-11-24 DAY` → sisa tepat **`4.368,35`**)*
   - `NPK - COVERSLING`: **`2869.00`** *(sisa tepat **`2.869,00`**)*
   - `NPK - RMS`: `0.00`, `NPK - NBS`: `0.00`
   - `H2O2 - READY`: **`428.59`** *(setelah dikurangi penjualan `47.12` pada `2026-11-24 DAY` → sisa tepat **`381,47`**)*
   - `H2O2 - NOT_READY`: `0.00`
3. **Master Lokasi & Transaksi Pengeluaran `2026-11-24 DAY SHIFT`:**
   - **NPK (`PINDAH_STOK_TRUK`, kompartemen `TRUCKING`, total = `1.749,10` Ton, `101` Truk):**
     - `ACEH` (`41` Truk): `ACEH TAMIANG-LANGSA` (`60.00`, 5 truk), `ACEH TENGAH` (`61.60`, 5 truk), `BLANG PIDIE` (`105.00`, 9 truk), `GPP SIGLI` (`180.00`, 17 truk), `GUDANG KUTACANE` (`60.00`, 5 truk). *(5+5+9+17+5 = 41)*
     - `SUMUT` (`60` Truk): `DAIRI` (`15.00`, 1 truk), `GD SERDANG BEDAGAI II` (`75.00`, 4 truk), `PADANG SIDEMPUAN II` (`112.50`, 5 truk), `PAYA PASIR` (`645.00`, 30 truk), `KOTA BANGUN` (`390.00`, 18 truk), `SIBOLGA II` (`45.00`, 2 truk). *(1+4+5+30+18+2 = 60)*
   - **H2O2 (`MITRA_BISNIS`, kompartemen `READY`, `0` Truk):**
     - `LABAN` (`47.12`, 0 truk).
4. **Loading Kapal & Muat `2026-11-24 DAY SHIFT`:**
   - Kapal: `KM. SAHABAT SEJATI 8`, `party_ton = 4200.00`, `gudang_tujuan = 'TELUK BAYUR - SUMATERA BARAT'`, `dermaga = 'DERMAGA TUKS II PIM'`, `tanggal_mulai = '2026-11-23'`, `muat_awal_ton = 512.45`, `status = 'CONTINUED'`.
   - Muat (`loading_kapal_muat`): `tanggal = '2026-11-24'`, `shift = 'DAY'`, `kompartemen = 'TRUCKING'`, `muat_ton = 920.75`.
