# TASKS — Rencana kerja bertahap

Pemilik: **CC** = Core Coder (backend), **UI** = UI & Visual Engineer, **RV** = Reviewer & Debugger, **QA** = QA Tester.
Rujukan: `SPEC.md` (fitur & aturan bisnis BR-xx), `ARSITEKTUR.md` (folder, layer, rute), `database.sql`.
CC dan UI bisa jalan paralel sejak Fase 1 karena **kontrak data §3** menjadi batas kerja: CC wajib mengirim variabel persis seperti kontrak, UI hanya memakai variabel kontrak. Perubahan kontrak = ubah file ini dulu, beri tahu pihak lain.

Butir `[KONFIRMASI]` di SPEC §10 belum diputuskan: kerjakan dengan nilai default yang tertulis, buat mudah diubah (konstanta/konfigurasi).

---

## 1. Urutan fase

### Fase 0 — Fondasi (CC)
| ID | Task | Kriteria selesai |
|---|---|---|
| CC-01 | `composer.json` (autoload PSR-4 `App\\` → `app/`, `mpdf/mpdf:^8.2`; `mpdf/qrcode` menunggu konfirmasi #10), `composer install` | `vendor/autoload.php` ada; `php -r "require 'vendor/autoload.php'; new \Mpdf\Mpdf(['tempDir'=>'storage/tmp/mpdf']);"` tanpa error |
| CC-02 | Buat struktur folder sesuai ARSITEKTUR §2, `.htaccess` root (`Require all denied`), `public/.htaccess` rewrite, `public/uploads/logo/.htaccess` (tanpa eksekusi PHP), folder `storage/*` | `http://laporan-pupuk.test` (setelah Laragon Reload) memanggil `public/index.php`; `http://localhost/laporan-pupuk/config/.env` → 403 |
| CC-03 | Impor `docs/database.sql` lewat phpMyAdmin (atau CLI) — **minta izin user dulu** | 10 tabel + view `v_stok_pupuk` ada |
| CC-04 | Core: `Env`, `App`, `Request`, `Response`, `Router`, `Database` (PDO, `ERRMODE_EXCEPTION`, `EMULATE_PREPARES=false`, `utf8mb4`, `SET time_zone='+07:00'`), `ErrorHandler`, `Logger`, `helpers.php` | rute uji `/` mengembalikan 200; rute tak ada → view 404; exception → 500 + baris di `storage/logs/app.log` |
| CC-05 | `Session`, `Csrf`, `Auth`, `View` (layout + partial + `e()`), Middleware (Auth, Guest, Role, Csrf, PasswordChange) | POST tanpa token → 419; halaman admin oleh karyawan → 403 |
| CC-06 | `Validator` + `Domain\ValueObject\Jumlah` & `Periode` | unit test: "1.250,5"→"1250.50", "1250.5"→"1250.50", "0"/"-5"/"abc" ditolak; Periode bulanan "2026-02" → 2026-02-01..2026-02-28 |

### Fase 1 — Tampilan dasar (UI, paralel dengan Fase 0)
| ID | Task | Kriteria selesai |
|---|---|---|
| UI-01 | Salin aset Tabler lokal (ARSITEKTUR §8), `app.css` (gradien, shadow, kartu), `app.js`, `charts.js` | halaman statis contoh tampil tanpa internet |
| UI-02 | `layouts/app.php`, `layouts/auth.php`, `layouts/public.php`, `partials/*` (sidebar berdasarkan `$menu`, navbar, flash, form-errors, pagination, stat-card, empty-state, confirm-delete modal) | layout memakai hanya variabel kontrak §3.0 |
| UI-03 | `auth/login.php` (ilustrasi/gradien, kartu tengah), `errors/403,404,419,500.php` | — |
| UI-04 | Data contoh (`docs/mock/*.php` atau array di view-preview) untuk menguji view tanpa backend | tiap view bisa dirender dengan data mock sesuai kontrak |

### Fase 2 — Auth & profil
| ID | Owner | Task | Kriteria selesai |
|---|---|---|---|
| CC-07 | CC | `UserRepository`, `LoginAttemptRepository`, `RateLimiter`, `AuthService`, `AuthController` | login admin/Admin#2026 sukses → diarahkan ke ganti password; 5 gagal → terkunci 15 menit; login/gagal/logout tercatat di log |
| CC-08 | CC | `ProfilController` + ganti password (validasi SPEC 4.14) | password lama salah ditolak; setelah ganti `must_change_password=0` |
| CC-09 | CC | `ActivityLogService` dipakai semua Service | tiap create/update/delete punya baris log dengan data_lama/data_baru |
| UI-05 | UI | `profil/index.php`, `profil/password.php` | sesuai kontrak §3.11 |

### Fase 3 — Master data & pengguna
| ID | Owner | Task | Kriteria selesai |
|---|---|---|---|
| CC-10 | CC | Repo + `MasterDataService` + controller Jenis Pupuk, Satuan, Lokasi (CRUD, toggle aktif, tolak hapus bila dipakai) | hapus NPK yang sudah dipakai → pesan "sudah dipakai, nonaktifkan saja" |
| CC-11 | CC | `UserService`, `UserPolicy`, `UserController` (CRUD, reset password, toggle) | admin terakhir tidak bisa dinonaktifkan/diturunkan |
| UI-06 | UI | `master/*/index.php`, `master/*/form.php`, `users/index.php`, `users/form.php` | kontrak §3.7, §3.8 |

### Fase 4 — Stok & pengeluaran (inti)
| ID | Owner | Task | Kriteria selesai |
|---|---|---|---|
| CC-12 | CC | `StokRepository` (sisa, ringkasan, saldoSebelum, kartuStok), `StokService::assertCukup` | sisa = view `v_stok_pupuk` untuk data uji |
| CC-13 | CC | `StokMasukService` + controller (BR-04) | hapus stok masuk yang membuat sisa < 0 ditolak |
| CC-14 | CC | `PengeluaranPolicy`, `PengeluaranService` (BR-02, BR-03, BR-05, BR-06, BR-08, BR-09) + controller + `GET /api/stok/{id}` | skenario QA-03..QA-08 lolos |
| CC-15 | CC | Filter, pencarian, paginasi daftar pengeluaran; total per jenis hasil filter | filter gabungan bekerja; parameter sort di luar whitelist diabaikan |
| UI-07 | UI | `pengeluaran/index.php`, `pengeluaran/form.php` (sisa stok live via fetch `/api/stok/{id}`, satuan otomatis), `stok-masuk/*`, `stok/index.php`, `stok/kartu.php` | kontrak §3.3–§3.6 |

### Fase 5 — Dashboard
| ID | Owner | Task | Kriteria selesai |
|---|---|---|---|
| CC-16 | CC | `DashboardService` + controller | query lolos `ONLY_FULL_GROUP_BY`; < 300 ms untuk 10.000 baris |
| UI-08 | UI | `dashboard/index.php` + `charts.js` (area tren 30 hari, batang per lokasi, donat keperluan), kartu stok dengan status minimum | kontrak §3.2; grafik tetap rapi saat data kosong |

### Fase 6 — Laporan, PDF, nomor, QR, CSV
| ID | Owner | Task | Kriteria selesai |
|---|---|---|---|
| CC-17 | CC | `PengaturanService` + upload logo (`UploadService`), `PengaturanController` | logo PNG/JPG ≤1 MB tersimpan dengan nama acak; file .php berganti nama .png ditolak |
| CC-18 | CC | `LaporanService::build()` (rincian, rekap per jenis BR-13, rekap tahunan per bulan) | angka rekap cocok dengan hitung manual data uji |
| CC-19 | CC | `NomorLaporanService` (format SPEC 4.9, reuse/revisi, transaksi FOR UPDATE) + `LaporanCetakRepository` | cetak 2× tanpa perubahan → nomor sama; ubah data lalu cetak → `/R1` |
| CC-20 | CC | `PdfService` (mPDF, ARSITEKTUR §7) + `LaporanController@pdf` | PDF harian/bulanan/tahunan terbuka di browser; footer "Halaman x dari y"; thead berulang |
| CC-21 | CC | `VerifikasiController` + QR (bila #10 disetujui) | scan QR membuka `/verifikasi/{token}`; token acak → 404 |
| CC-22 | CC | `ExportService` CSV + `LaporanController@csv` | CSV terbuka benar di Excel (BOM, `;`, angka koma desimal) |
| UI-09 | UI | `pengaturan/index.php` (pratinjau kop), `laporan/index.php`, `verifikasi/show.php`, `log/index.php` | kontrak §3.9–§3.12 |
| UI-10 | UI | `pdf/laporan.php` + partial `_kop`, `_rincian`, `_rekap`, `_rekap-tahunan`, `_ttd`, `style.css.php` — HTML/CSS sederhana yang didukung mPDF (tabel, tanpa flex/grid) | kontrak §3.9; tampil benar di mPDF, bukan hanya di browser |

### Fase 7 — Audit & uji
| ID | Owner | Task |
|---|---|---|
| RV-01 | RV | Audit keamanan SPEC §6 (SQLi, XSS termasuk di PDF, CSRF semua POST, IDOR pada `/pengeluaran/{id}`, upload, session fixation) |
| RV-02 | RV | Audit aturan layer (controller tanpa SQL, view tanpa query) dan BR-01..BR-14 |
| QA-01..QA-12 | QA | Skenario §4 |

---

## 2. Konvensi bersama
- Nama variabel view: `snake_case` bahasa Indonesia, sama persis dengan kontrak.
- Semua angka jumlah dikirim ke view **sudah** dalam dua bentuk: mentah (`jumlah`, string `"1250.50"`) dan tampil (`jumlah_fmt`, `"1.250,50"`). Tanggal: `tanggal` (`Y-m-d`) dan `tanggal_fmt` (`27 Nov 2026`).
- View tidak memformat ulang angka/tanggal dan tidak menghitung total.
- Semua string ke HTML lewat `e()`; data grafik lewat `json_encode` flag HEX (SPEC §6).
- Form: nama field = nama kolom DB. Error validasi: `$errors['field'][0]`. Nilai lama: `old('field', $default)`.
- URL di view selalu lewat `url('/path')`, aset lewat `asset('css/app.css')`.

## 3. Kontrak data Controller → View

### 3.0 Variabel global (selalu ada di semua view ber-layout `app`)
```php
$app_name    string
$page_title  string                     // judul tab & header halaman
$breadcrumbs array<array{label:string, url:?string}>
$auth_user   array{id:int, nama:string, username:string, role:'admin'|'karyawan', jabatan:?string, inisial:string}
$menu        array<array{key:string, label:string, icon:string, url:string, active:bool,
                         children?:array<array{label:string,url:string,active:bool}>}>   // sudah difilter per role
$flash       array{success?:string, error?:string, warning?:string}
$errors      array<string, string[]>     // kosong bila tidak ada
$csrf_field  string                      // HTML <input type="hidden" ...> siap cetak (tanpa e())
$stok_alert_count int                    // jumlah jenis di bawah minimum, untuk badge navbar
```
`icon` = nama ikon Tabler Icons (mis. `"ti ti-gauge"`).

### 3.1 `auth/login.php` (layout `auth`)
```php
$app_name, $flash, $errors, $csrf_field
$old_username string
$locked_until ?string     // "14:32" bila sedang terkunci, else null
$instansi     array{nama:string, logo_url:?string}
```

### 3.2 `dashboard/index.php`
```php
$stok_cards array<array{
  jenis_pupuk_id:int, kode:string, nama:string, satuan:string, warna:string,
  sisa:string, sisa_fmt:string, stok_minimum_fmt:string,
  status:'aman'|'menipis'|'habis',          // habis: sisa<=0; menipis: sisa<=minimum & minimum>0
  persen_terhadap_minimum:?int,             // untuk progress bar, null bila minimum 0
  masuk_bulan_ini_fmt:string, keluar_hari_ini_fmt:string, keluar_bulan_ini_fmt:string
}>
$ringkasan array{transaksi_hari_ini:int, transaksi_bulan_ini:int, lokasi_aktif:int, input_saya_hari_ini:int}
$chart_tren array{                          // ApexCharts area, 30 hari terakhir
  categories:string[],                      // ["28 Okt", ... "27 Nov"]
  series:array<array{name:string, color:string, data:float[]}>   // satu per jenis
}
$chart_lokasi array{categories:string[], series:array<array{name:string,color:string,data:float[]}>}
$chart_keperluan array{labels:string[], series:float[]}          // donat; boleh kosong
$pengeluaran_terbaru array<PengeluaranRow>  // 5 baris, bentuk sama §3.3
$bulan_label string                          // "November 2026"
```

### 3.3 `pengeluaran/index.php`
```php
// PengeluaranRow
array{
  id:int, tanggal:string, tanggal_fmt:string,
  jenis_kode:string, jenis_nama:string, warna:string,
  jumlah:string, jumlah_fmt:string, satuan:string,
  lokasi_kode:string, lokasi_nama:string,
  keperluan:string, petugas:string, keterangan:?string,
  dibuat_oleh:string, dibuat_pada_fmt:string,       // "27 Nov 2026 08:15"
  can_edit:bool, can_delete:bool                   // hasil PengeluaranPolicy, UI hanya menampilkan
}

$rows        PengeluaranRow[]
$filter      array{mulai:?string, selesai:?string, jenis_pupuk_id:?int, lokasi_id:?int, q:?string}
$opsi_jenis  array<array{id:int, kode:string, nama:string, satuan:string}>   // semua (aktif & nonaktif) untuk filter
$opsi_lokasi array<array{id:int, kode:string, nama:string}>
$total_per_jenis array<array{kode:string, nama:string, total_fmt:string, satuan:string}>
$pagination  array{page:int, per_page:int, total:int, last_page:int, base_url:string}  // base_url sudah membawa query filter
$can_export  bool
```

### 3.4 `pengeluaran/form.php` (create & edit)
```php
$mode        'create'|'edit'
$action_url  string                  // POST target
$item        array{id:?int, tanggal:string, jenis_pupuk_id:?int, jumlah:string, lokasi_id:?int,
                   keperluan:string, petugas:string, keterangan:string}   // default create: tanggal hari ini, petugas = nama login
$opsi_jenis  array<array{id:int, kode:string, nama:string, satuan:string, sisa:string, sisa_fmt:string}>  // hanya aktif (+ jenis item saat edit)
$opsi_lokasi array<array{id:int, kode:string, nama:string}>                                              // hanya aktif (+ lokasi item saat edit)
$tanggal_terkunci bool              // true untuk karyawan (BR-06): input tanggal readonly
$tanggal_max string                 // "Y-m-d" hari ini
$stok_api_url string                // url('/api/stok/') — UI menambahkan id
```
JSON `GET /api/stok/{id}` → `{"jenis_pupuk_id":1,"satuan":"kg","sisa":"120.50","sisa_fmt":"120,50","status":"aman"}`; 404 bila tidak ada.

### 3.5 `stok-masuk/index.php` & `form.php`
```php
// index
$rows array<array{id:int, tanggal_fmt:string, nomor_bukti:?string, jenis_nama:string, warna:string,
                  jumlah_fmt:string, satuan:string, sumber:?string, keterangan:?string, dibuat_oleh:string}>
$filter array{mulai:?string, selesai:?string, jenis_pupuk_id:?int}
$opsi_jenis, $pagination   // bentuk sama §3.3
// form
$mode, $action_url
$item array{id:?int, tanggal:string, nomor_bukti:string, jenis_pupuk_id:?int, jumlah:string, sumber:string, keterangan:string}
$opsi_jenis array<array{id:int, kode:string, nama:string, satuan:string}>
```

### 3.6 `stok/index.php` & `stok/kartu.php`
```php
// index
$stok_rows array<array{jenis_pupuk_id:int, kode:string, nama:string, satuan:string, warna:string,
                       total_masuk_fmt:string, total_keluar_fmt:string, sisa_fmt:string,
                       stok_minimum_fmt:string, status:'aman'|'menipis'|'habis', is_active:bool}>
$is_admin bool
// kartu
$filter array{jenis_pupuk_id:int, mulai:string, selesai:string}
$opsi_jenis array<array{id:int, kode:string, nama:string, satuan:string}>
$jenis array{kode:string, nama:string, satuan:string}
$saldo_awal_fmt string
$mutasi array<array{tanggal_fmt:string, uraian:string, masuk_fmt:?string, keluar_fmt:?string, saldo_fmt:string}>
$saldo_akhir_fmt string
```

### 3.7 `master/{jenis-pupuk|satuan|lokasi}/index.php` & `form.php`
```php
// index
$rows array<array{id:int, kode:string, nama:string, is_active:bool, dipakai:bool,
                  // jenis-pupuk saja:
                  satuan?:string, stok_minimum_fmt?:string, warna?:string, keterangan?:?string}>
$resource string            // 'jenis-pupuk'|'satuan'|'lokasi' untuk membangun URL
// form
$mode, $action_url
$item array (kolom tabel terkait; string untuk input)
$opsi_satuan array<array{id:int, kode:string, nama:string}>   // jenis-pupuk saja
```

### 3.8 `users/index.php` & `form.php`
```php
$rows array<array{id:int, nama:string, username:string, email:?string, nip:?string, jabatan:?string,
                  role:'admin'|'karyawan', is_active:bool, last_login_fmt:?string, is_self:bool}>
// form
$mode, $action_url
$item array{id:?int, nama:string, username:string, email:string, nip:string, jabatan:string, role:string, is_active:bool}
$opsi_role array<array{value:string, label:string}>
$password_required bool     // true saat create
```

### 3.9 `laporan/index.php` dan dokumen PDF `pdf/laporan.php`
```php
// laporan/index.php
$pengaturan_lengkap bool        // false → tampilkan banner "Lengkapi kop & penanda tangan"
$default array{tanggal:string, bulan:string /* Y-m */, tahun:int}
$opsi_tahun int[]
$riwayat array<array{nomor_laporan:string, jenis:string, periode_label:string, jumlah_cetak:int,
                     dicetak_oleh:string, last_printed_fmt:string, pdf_url:string}>   // 10 terakhir

// pdf/laporan.php — dirender ke string HTML oleh PdfService (tanpa layout app)
$kop array{nama_instansi:string, sub_instansi:?string, alamat:string, telepon:?string,
           email:?string, website:?string, logo_file:?string}   // logo_file = path ABSOLUT filesystem
$laporan array{
  jenis:'harian'|'bulanan'|'tahunan',
  judul:string,                 // "LAPORAN BULANAN PENGELUARAN PUPUK NPK & H2O2"
  nomor:string,                 // "007/LAP-PUPUK/B/XI/2026"
  periode_label:string,         // "Bulan November 2026"
  dicetak_pada_fmt:string       // "27 November 2026"
}
$rincian array<array{no:int, tanggal_fmt:string, jenis_nama:string, jumlah_fmt:string, satuan:string,
                     lokasi_nama:string, keperluan:string, petugas:string, keterangan:?string}>   // harian & bulanan
$rekap_tahunan ?array{          // hanya tahunan
  jenis:array<array{kode:string, satuan:string}>,
  baris:array<array{bulan:string, nilai:array<string,string> /* kode => jumlah_fmt */}>,
  total:array<string,string>
}
$rekap array<array{kode:string, nama:string, satuan:string, stok_awal_fmt:string,
                   masuk_fmt:string, keluar_fmt:string, sisa_akhir_fmt:string}>
$ttd array{kota:string, tanggal_fmt:string,
           dibuat:array{label:'Dibuat oleh', jabatan:?string, nama:?string, nip:?string},
           diketahui:array{label:'Diketahui oleh', jabatan:?string, nama:?string, nip:?string}}
$qr ?array{url:string}          // null bila QR dimatikan / paket tidak ada
```
Footer halaman diset `PdfService` lewat `SetHTMLFooter` — UI tidak membuatnya di view.
Batasan CSS mPDF: pakai `<table>` untuk tata letak (kop, ttd), font `dejavusans` / bawaan, tanpa flexbox/grid, `border-bottom` ganda untuk garis kop.

### 3.10 `pengaturan/index.php`
```php
$item array{nama_instansi, sub_instansi, alamat, telepon, email, website, kota_laporan, prefix_nomor,
            pembuat_nama, pembuat_jabatan, pembuat_nip, mengetahui_nama, mengetahui_jabatan, mengetahui_nip : string,
            tampilkan_qr:bool}
$logo_url ?string               // URL publik logo untuk pratinjau
$contoh_nomor string            // "001/LAP-PUPUK/B/XI/2026"
$qr_tersedia bool               // paket mpdf/qrcode terpasang
```
Form `enctype="multipart/form-data"`, field file `logo`, checkbox `hapus_logo`.

### 3.11 `profil/index.php` & `profil/password.php`
```php
$item array{nama:string, username:string, email:string, nip:string, jabatan:string, role:string}
$wajib_ganti bool               // password.php: true → tampilkan alert dan sembunyikan menu lain
```
Field password: `password_lama`, `password_baru`, `password_baru_konfirmasi`.

### 3.12 `log/index.php` & `verifikasi/show.php`
```php
// log
$rows array<array{waktu_fmt:string, user:?string, aksi:string, modul:string, deskripsi:string, ip:?string,
                  ada_detail:bool, data_lama_json:?string, data_baru_json:?string}>   // json sudah pretty-print
$filter array{mulai:?string, selesai:?string, user_id:?int, modul:?string}
$opsi_user array<array{id:int, nama:string}>
$opsi_modul string[]
$pagination
// verifikasi (layout public)
$valid bool
$data ?array{nomor:string, jenis_label:string, periode_label:string, diterbitkan_fmt:string,
             instansi:string, ringkasan:array<array{nama:string, keluar_fmt:string, satuan:string}>,
             status:'sah'|'direvisi', revisi_terbaru:?string}
```

## 4. Skenario uji QA (ringkas)
| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| QA-01 | Login admin default, 5× salah password | dipaksa ganti password; lalu terkunci 15 menit |
| QA-02 | Karyawan buka `/pengaturan`, `/users`, `/laporan/pdf` | 403 |
| QA-03 | Stok NPK 100 kg, keluarkan 100,01 kg | ditolak dengan sisa yang benar |
| QA-04 | Dua tab, masing-masing keluarkan 60 kg dari stok 100 kg bersamaan | hanya satu berhasil |
| QA-05 | Karyawan edit data sendiri hari ini / data kemarin / data karyawan lain (ubah id di URL) | ok / 403 / 403 |
| QA-06 | Admin edit pengeluaran lama sehingga stok minus | ditolak |
| QA-07 | Hapus stok masuk yang sudah terpakai | ditolak bila sisa < 0 |
| QA-08 | Input jumlah "1.250,5", "abc", "-1", tanggal besok | 1250.50 tersimpan; sisanya ditolak |
| QA-09 | Cetak PDF harian kosong, bulanan 3 halaman, tahunan | kop, garis, nomor, periode, tabel, rekap, ttd, halaman x dari y, thead berulang |
| QA-10 | Cetak ulang tanpa/ dengan perubahan data | nomor sama / `/R1` |
| QA-11 | Scan QR, ubah 1 karakter token | halaman verifikasi / 404 |
| QA-12 | Input `<script>alert(1)</script>` di keperluan, lalu buka daftar, dashboard, PDF, CSV | tampil sebagai teks, tidak dieksekusi |

---

## 5. Perubahan Kontrak & Penyesuaian Keputusan User (27 Nov 2026)
1. **Export Spreadsheet (.xlsx):** Export daftar pengeluaran dan rekap sisa stok menggunakan format `.xlsx` asli dengan PhpSpreadsheet (`/laporan/export`). Rute `/laporan/csv` tetap dipertahankan sebagai alias rute export ke format `.xlsx` agar tombol CSV yang sudah dibuat UI tetap berfungsi normal.
2. **Cetak PDF Karyawan:** Karyawan memiliki hak akses cetak PDF laporan harian (`/laporan/pdf?jenis=harian`). Akses laporan bulanan dan tahunan dibatasi khusus role admin (403 jika diakses karyawan).
3. **QR Verifikasi PDF:** Tag dan kode QR verifikasi di dokumen PDF dinonaktifkan (variabel `$qr = null`), sehingga tidak memerlukan dependensi `mpdf/qrcode`. Halaman verifikasi publik `/verifikasi/{token}` tetap aktif dan valid.
4. **Orientasi PDF:** Laporan harian portrait (P), laporan bulanan dan tahunan landscape (L).
5. **Nomor Laporan & Revisi:** Mengikuti format `007/LAP-PUPUK/B/XI/2026` dengan bulan romawi periode laporan, serta revisi `/R1`, `/R2`, dst jika data pada periode cetak berubah.
