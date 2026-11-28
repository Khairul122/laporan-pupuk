# ARSITEKTUR — Laporan Pengeluaran Pupuk NPK & H2O2

PHP 8.3 native (tanpa framework), MySQL 8.4, Apache (Laragon), Tabler 1.x, mPDF 8.2.
Composer hanya untuk `mpdf/mpdf` (+ `mpdf/qrcode` bila disetujui) dan autoload PSR-4 `App\` → `app/`.

## 1. Lapisan dan aturan dependensi

```mermaid
flowchart TD
  B[Browser] --> FC[public/index.php<br/>front controller]
  FC --> R[Core\Router]
  R --> MW[Middleware: Session → Auth → Role → Csrf]
  MW --> C[Presentation: Controller]
  C --> S[Application: Service]
  S --> D[Domain: Entity, Policy, Enum, Exception]
  S --> RP[Data Access: Repository]
  RP --> DB[(MySQL via PDO)]
  C --> V[Presentation: View .php]
  S --> PDF[PdfService → mPDF]
```

Aturan:
- Controller **tidak** boleh memakai PDO/Repository langsung; hanya Service. Controller berisi: baca Request → validasi → panggil Service → pilih View/redirect.
- Service berisi alur bisnis dan transaksi (`Database::transaction(callable)`). Satu use case = satu method publik.
- Domain murni PHP: Entity (data + perilaku kecil), Policy (aturan akses/bisnis), Enum, Exception. Tidak tahu HTTP maupun SQL.
- Repository: satu tabel/agregat, hanya SQL prepared statement, mengembalikan Entity atau array baris untuk laporan. Tidak berisi aturan bisnis.
- View: hanya menampilkan variabel dari kontrak (TASKS.md §3); tanpa query, tanpa logika bisnis; selalu `e()` untuk output.
- Core tidak bergantung pada modul aplikasi.

## 2. Struktur folder

```
laporan-pupuk/
├── .htaccess                     # Require all denied (cegah akses root via localhost/laporan-pupuk)
├── composer.json                 # mpdf/mpdf ^8.2, (mpdf/qrcode ^1.2), autoload psr-4 App\\ -> app/
├── composer.lock
├── config/
│   ├── .env                      # kredensial nyata (TIDAK di public/, tidak di-commit)
│   ├── .env.example
│   ├── app.php                   # baca .env → array konfigurasi (app, db, session, upload, mpdf)
│   └── routes.php                # daftar rute → [Controller, method, middleware]
├── app/
│   ├── Core/
│   │   ├── App.php               # bootstrap: env, error handler, timezone, session, router dispatch
│   │   ├── Env.php               # parser .env sederhana (KEY=VALUE, komentar #)
│   │   ├── Router.php            # GET/POST, parameter {id:\d+} / {token:[a-f0-9]{64}}, 404/405
│   │   ├── Request.php           # method, path (tanpa base path), query(), input(), file(), ip()
│   │   ├── Response.php          # redirect(), json(), download(), status()
│   │   ├── Database.php          # PDO singleton, transaction(callable), SET time_zone
│   │   ├── Session.php           # start aman, get/set/flash, regenerate, destroy, idle timeout
│   │   ├── Auth.php              # user(), id(), role(), check(), isAdmin(), login(), logout()
│   │   ├── Csrf.php              # token(), field(), verify()
│   │   ├── Validator.php         # rules: required,int,decimal,date,in,max,min,exists,unique,image
│   │   ├── View.php              # render(view, data, layout), partial(), helper e()
│   │   ├── RateLimiter.php       # login attempts (pakai LoginAttemptRepository)
│   │   ├── ErrorHandler.php      # exception → 404/403/419/500 view + log
│   │   ├── Logger.php            # tulis storage/logs/app.log
│   │   ├── helpers.php           # e(), url(), asset(), old(), format_angka(), tanggal_indo(), bulan_romawi()
│   │   └── Middleware/
│   │       ├── MiddlewareInterface.php   # handle(Request $r, callable $next)
│   │       ├── AuthMiddleware.php        # belum login → /login
│   │       ├── GuestMiddleware.php       # sudah login → /dashboard
│   │       ├── RoleMiddleware.php        # role:admin
│   │       ├── CsrfMiddleware.php        # semua POST
│   │       └── PasswordChangeMiddleware.php # must_change_password → /profil/password
│   ├── Domain/
│   │   ├── Entity/  User.php, JenisPupuk.php, Satuan.php, Lokasi.php, StokMasuk.php,
│   │   │            Pengeluaran.php, Pengaturan.php, LaporanCetak.php
│   │   ├── Enum/    Role.php (admin|karyawan), JenisLaporan.php (harian|bulanan|tahunan + kode H/B/T)
│   │   ├── Policy/  PengeluaranPolicy.php   # canEdit(User, Pengeluaran, DateTimeImmutable $now)
│   │   │            UserPolicy.php          # cegah admin terakhir dinonaktifkan
│   │   ├── ValueObject/ Jumlah.php          # parse "1.250,5" → "1250.50" (string desimal), validasi > 0
│   │   │                Periode.php         # harian/bulanan/tahunan → mulai, selesai, label
│   │   └── Exception/ DomainException.php, StokTidakCukupException.php,
│   │                  AksesDitolakException.php, ValidationException.php, NotFoundException.php
│   ├── Repositories/
│   │   ├── UserRepository.php
│   │   ├── SatuanRepository.php
│   │   ├── JenisPupukRepository.php   # lockForUpdate(id), allActive(), isUsed(id)
│   │   ├── LokasiRepository.php
│   │   ├── StokMasukRepository.php
│   │   ├── PengeluaranRepository.php  # paginate(filter), sumByJenis(filter), dailyTrend(), byLokasi()
│   │   ├── StokRepository.php         # sisa(jenisId), ringkasan(), saldoSebelum(tgl), kartuStok()
│   │   ├── PengaturanRepository.php
│   │   ├── LaporanCetakRepository.php # findLatest(jenis, mulai, selesai), nextNomorUrut(tahun) FOR UPDATE
│   │   ├── ActivityLogRepository.php
│   │   └── LoginAttemptRepository.php
│   ├── Services/
│   │   ├── AuthService.php            # attempt(), logout(), changePassword()
│   │   ├── DashboardService.php       # data dashboard (kontrak §3.2)
│   │   ├── PengeluaranService.php     # list(), create(), update(), delete() + cek stok & policy
│   │   ├── StokMasukService.php
│   │   ├── StokService.php            # ringkasan(), kartuStok(), assertCukup()
│   │   ├── MasterDataService.php      # jenis pupuk, satuan, lokasi
│   │   ├── UserService.php
│   │   ├── PengaturanService.php      # simpan + upload logo
│   │   ├── UploadService.php
│   │   ├── LaporanService.php         # kumpulkan data laporan per periode (tanpa HTML)
│   │   ├── NomorLaporanService.php    # terbitkan / pakai ulang / revisi nomor
│   │   ├── PdfService.php             # render view pdf/* → mPDF → Output
│   │   ├── ExportService.php          # CSV (fputcsv ke php://output, BOM, ';')
│   │   └── ActivityLogService.php     # log(aksi, modul, entitasId, deskripsi, lama, baru)
│   ├── Controllers/
│   │   ├── Controller.php             # base: view(), redirect(), back()->withErrors()
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── PengeluaranController.php
│   │   ├── StokMasukController.php
│   │   ├── StokController.php         # ringkasan, kartu stok, api sisa
│   │   ├── JenisPupukController.php
│   │   ├── SatuanController.php
│   │   ├── LokasiController.php
│   │   ├── UserController.php
│   │   ├── LaporanController.php      # form + cetak PDF + export CSV
│   │   ├── PengaturanController.php
│   │   ├── ProfilController.php
│   │   ├── LogAktivitasController.php
│   │   └── VerifikasiController.php   # publik
│   └── Views/
│       ├── layouts/   app.php (sidebar+navbar), auth.php (halaman login), public.php (verifikasi)
│       ├── partials/  sidebar.php, navbar.php, flash.php, form-errors.php, pagination.php,
│       │              filter-pengeluaran.php, stat-card.php, empty-state.php, confirm-delete.php
│       ├── auth/      login.php
│       ├── dashboard/ index.php
│       ├── pengeluaran/ index.php, form.php           # form dipakai create & edit
│       ├── stok-masuk/  index.php, form.php
│       ├── stok/        index.php, kartu.php
│       ├── master/      jenis-pupuk/{index,form}.php, satuan/{index,form}.php, lokasi/{index,form}.php
│       ├── users/       index.php, form.php
│       ├── laporan/     index.php                     # pilih jenis + periode, tombol PDF & CSV
│       ├── pdf/         laporan.php (layout dokumen), _kop.php, _ttd.php, _rekap.php,
│       │                _rincian.php, _rekap-tahunan.php, style.css.php
│       ├── pengaturan/  index.php
│       ├── profil/      index.php, password.php
│       ├── log/         index.php
│       ├── verifikasi/  show.php
│       └── errors/      403.php, 404.php, 419.php, 500.php
├── public/                       # DocumentRoot vhost laporan-pupuk.test
│   ├── index.php                 # require vendor/autoload.php; (new App\Core\App)->run();
│   ├── .htaccess                 # rewrite semua non-file ke index.php
│   ├── assets/
│   │   ├── vendor/tabler/        # salinan dist @tabler/core 1.x (css/, js/, libs/apexcharts/)
│   │   ├── vendor/tabler-icons/  # webfont tabler-icons (opsional; boleh SVG inline)
│   │   ├── css/app.css           # gaya khusus: gradien, shadow, kartu
│   │   ├── js/app.js             # konfirmasi hapus, format angka, ambil sisa stok
│   │   ├── js/charts.js          # inisialisasi ApexCharts dari data JSON di view
│   │   └── img/                  # logo default, ilustrasi login
│   └── uploads/
│       └── logo/                 # .htaccess: php_flag engine off + Require semua kecuali gambar ditolak
├── storage/                      # di luar public, harus bisa ditulis
│   ├── logs/app.log
│   ├── sessions/
│   └── tmp/mpdf/                 # tempDir mPDF
├── vendor/
└── docs/  SPEC.md, ARSITEKTUR.md, TASKS.md, database.sql
```

## 3. Konfigurasi `.env`
```
APP_NAME="Laporan Pupuk NPK & H2O2"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://laporan-pupuk.test
APP_TIMEZONE=Asia/Jakarta
DB_HOST=localhost
DB_PORT=3306
DB_NAME=db_laporan_pupuk
DB_USER=root
DB_PASS=
SESSION_NAME=LAPPUPUKSESS
SESSION_IDLE_MINUTES=30
LOGIN_MAX_ATTEMPTS=5
LOGIN_LOCK_MINUTES=15
```
Kredensial `root` tanpa password terverifikasi di Laragon ini (27 Nov 2026). `APP_URL` dipakai untuk isi QR dan `url()`.

## 4. Siklus request
1. `public/index.php` → autoload Composer → `App::run()`.
2. `App`: muat `.env`, set `date_default_timezone_set`, pasang ErrorHandler, header keamanan, `Session::start()`.
3. `Router::dispatch(Request)` cocokkan rute; tidak cocok → 404, method salah → 405.
4. Pipeline middleware sesuai rute (lihat §5), lalu `Controller@method(Request, ...params)`.
5. Controller mengembalikan `Response` (HTML dari `View::render`, redirect, JSON, file/PDF).
6. Exception domain dipetakan: `ValidationException` → redirect back + errors + old input; `StokTidakCukupException` → redirect back + pesan; `AksesDitolakException` → 403; `NotFoundException` → 404; CSRF gagal → 419; lainnya → 500 + log.

Flash & old input: `Session::flash('success'|'error', msg)`, `Session::flash('errors', [field => [msg]])`, `Session::flash('old', $input)`.

## 5. Tabel rute
Middleware: `web` = Session+Csrf(POST), `auth` = Auth+PasswordChange, `admin` = auth + Role:admin.

| Method | Path | Controller@method | Middleware |
|---|---|---|---|
| GET | `/` | redirect → `/dashboard` | auth |
| GET | `/login` | Auth@showLogin | guest |
| POST | `/login` | Auth@login | guest |
| POST | `/logout` | Auth@logout | auth |
| GET | `/dashboard` | Dashboard@index | auth |
| GET | `/pengeluaran` | Pengeluaran@index | auth |
| GET | `/pengeluaran/create` | Pengeluaran@create | auth |
| POST | `/pengeluaran` | Pengeluaran@store | auth |
| GET | `/pengeluaran/{id}/edit` | Pengeluaran@edit | auth + policy |
| POST | `/pengeluaran/{id}/update` | Pengeluaran@update | auth + policy |
| POST | `/pengeluaran/{id}/delete` | Pengeluaran@destroy | auth + policy |
| GET | `/api/stok/{id}` | Stok@sisaJson | auth |
| GET | `/stok` | Stok@index | auth |
| GET | `/stok/kartu` | Stok@kartu (`?jenis=&mulai=&selesai=`) | admin |
| GET/POST | `/stok-masuk…` (index, create, store, edit, update, delete) | StokMasuk@* | admin |
| GET/POST | `/master/jenis-pupuk…`, `/master/satuan…`, `/master/lokasi…` (+ `/{id}/toggle`) | *@* | admin |
| GET/POST | `/users…` (+ `/{id}/reset-password`, `/{id}/toggle`) | User@* | admin |
| GET | `/laporan` | Laporan@index | admin |
| GET | `/laporan/pdf` (`?jenis=harian&tanggal=` / `bulanan&bulan=YYYY-MM` / `tahunan&tahun=`) | Laporan@pdf | admin |
| GET | `/laporan/csv` (filter sama dengan daftar pengeluaran) | Laporan@csv | admin |
| GET | `/pengaturan` · POST `/pengaturan` | Pengaturan@index/update | admin |
| GET | `/profil` · POST `/profil` | Profil@index/update | auth |
| GET | `/profil/password` · POST `/profil/password` | Profil@passwordForm/updatePassword | Session+Auth (tanpa PasswordChange) |
| GET | `/log-aktivitas` | LogAktivitas@index | admin |
| GET | `/verifikasi/{token}` | Verifikasi@show | web saja (publik) |

Catatan: PDF memakai GET karena idempoten untuk data yang sama; penerbitan nomor baru hanya terjadi bila data berubah, dan tetap tercatat di log.

## 6. Kontrak antarmuka penting (ringkas)

```php
// Core\Database
public function transaction(callable $fn): mixed;   // begin/commit/rollBack + rethrow

// Domain\Policy\PengeluaranPolicy
public function canModify(User $u, Pengeluaran $p, \DateTimeImmutable $now): bool;
// admin → true; karyawan → $p->createdBy === $u->id && $p->createdAt->format('Y-m-d') === $now->format('Y-m-d')

// Services\PengeluaranService
public function create(array $data, User $by): int;            // throws ValidationException|StokTidakCukupException
public function update(int $id, array $data, User $by): void;  // + AksesDitolakException|NotFoundException
public function delete(int $id, User $by): void;

// Services\StokService
public function assertCukup(int $jenisId, string $jumlahDibutuhkan): void; // dipanggil di dalam transaksi setelah lockForUpdate

// Services\LaporanService
public function build(JenisLaporan $jenis, Periode $p): array; // struktur = kontrak §3.9 TASKS.md

// Services\NomorLaporanService
public function terbitkan(JenisLaporan $j, Periode $p, string $dataHash, array $ringkasan, User $by): LaporanCetak;

// Services\PdfService
public function render(string $view, array $data, string $filename, string $orientation = 'P'): void;
```

Angka desimal: dibawa sebagai **string** (`"1250.50"`) dari input ke DB, dihitung/dibandingkan dengan `bcadd`/`bcsub`/`bccomp` skala 2 (ekstensi bcmath aktif di Laragon ini, dicek 27 Nov 2026). Jangan pakai float untuk cek stok. `fileinfo` juga aktif (untuk cek MIME logo).

## 7. mPDF — pemakaian yang terverifikasi dari dokumentasi resmi
```php
$mpdf = new \Mpdf\Mpdf([
    'mode'          => 'utf-8',
    'format'        => 'A4',          // landscape: 'A4-L' atau 'orientation' => 'L'
    'margin_top'    => 15, 'margin_bottom' => 20,
    'margin_left'   => 15, 'margin_right'  => 15,
    'margin_footer' => 8,
    'tempDir'       => BASE_PATH . '/storage/tmp/mpdf',
]);
$mpdf->SetTitle($nomorLaporan);
$mpdf->SetHTMLFooter('<table width="100%"><tr>
    <td>'.e($nomorLaporan).'</td>
    <td align="right">Halaman {PAGENO} dari {nbpg}</td></tr></table>');   // sebelum WriteHTML
$mpdf->WriteHTML($html);                                // HTML hasil View pdf/laporan.php
$mpdf->Output($filename, \Mpdf\Output\Destination::INLINE);   // DOWNLOAD untuk unduh
```
- Header tabel berulang tiap halaman bila tabel memakai `<thead>` (dok. mPDF "Tables").
- QR: `<barcode code="{url}" type="QR" size="0.8" error="M" disableborder="1" />` — QR berasal dari paket opsional `mpdf/qrcode` (dok. AGENTS.md repo mPDF). Atribut `size`/`error`/`disableborder` harus dicek ulang oleh Core Coder di halaman dokumentasi tag `<barcode>` sebelum dipakai; bila ragu, cukup `code` + `type` + `size`.
- Logo: pakai path file absolut (`BASE_PATH.'/public/'.$logoPath`) agar mPDF tidak memanggil HTTP.
- `showImageErrors = true` hanya bila `APP_DEBUG=true`.
- Untuk tes: `Destination::STRING_RETURN` mengembalikan PDF sebagai string.

## 8. Tampilan (Tabler)
- Salin lokal dari paket `@tabler/core` 1.x: `dist/css/tabler.min.css`, `dist/css/tabler-vendors.min.css`, `dist/js/tabler.min.js`, `dist/libs/apexcharts/dist/apexcharts.min.js`. (Bila tak ada npm: unduh dari jsDelivr `https://cdn.jsdelivr.net/npm/@tabler/core@1.7.1/dist/...`.)
- Tabler tidak menginisialisasi grafik sendiri; `charts.js` membuat `new ApexCharts(el, options)` dari JSON di atribut `data-chart` atau `<script type="application/json">`.
- Gaya "tidak flat": `app.css` berisi variabel gradien halus untuk header halaman dan kartu statistik, `box-shadow` berlapis pada `.card`, sudut membulat, hover lift. Warna dasar: biru Tabler (`#206bc4`) untuk NPK, hijau (`#2fb344`) untuk H2O2 (dari kolom `jenis_pupuk.warna`).
- Layout vertikal (sidebar gelap + navbar terang), responsif.

## 9. Testing yang dianjurkan
Tanpa framework tes: skrip `tests/run.php` sederhana (assert) untuk `Jumlah`, `Periode`, `PengeluaranPolicy`, `NomorLaporanService` (format & revisi), dan skenario stok (DB uji `db_laporan_pupuk_test`). Detail di TASKS.md.
