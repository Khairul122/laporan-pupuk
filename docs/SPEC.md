# SPEC — Laporan Harian dan Bulanan Pengeluaran Pupuk NPK & H2O2

Versi rancangan 1.0 · 27 Nov 2026 · Status: **draf, menunggu konfirmasi butir [KONFIRMASI]**

## 1. Tujuan
Aplikasi web internal untuk mencatat stok masuk dan pengeluaran pupuk (NPK, H2O2), menghitung sisa stok otomatis, dan mencetak laporan resmi harian, bulanan, dan tahunan dalam PDF.

## 2. Lingkungan (terverifikasi 27 Nov 2026)
| Komponen | Nilai | Status |
|---|---|---|
| PHP | 8.3.30 (ekstensi gd, mbstring, intl, pdo_mysql, zip, zlib, openssl aktif) | ✔ dicek `php -m` |
| MySQL | 8.4.3, user `root` tanpa password, `localhost:3306`, sql_mode STRICT + ONLY_FULL_GROUP_BY | ✔ login diuji |
| Apache | 2.4.66, vhost otomatis Laragon `laporan-pupuk.test` → `…/laporan-pupuk/public` | ✔ pola vhost proyek lain memakai `/public`; vhost baru muncul setelah Laragon di-*Reload* |
| mPDF | `mpdf/mpdf` ^8.2 (PHP 8.3 didukung sejak 8.2.1) | ✔ dokumentasi resmi |
| QR di PDF | tag `<barcode type="QR">` butuh paket opsional `mpdf/qrcode` | ✔ dokumentasi resmi |
| Tabler | `@tabler/core` 1.x, ApexCharts dari `dist/libs/apexcharts`, gaya grafik di `tabler-vendors.css` | ✔ docs.tabler.io |
| Zona waktu | `Asia/Jakarta` (PHP) + `SET time_zone='+07:00'` per koneksi PDO | asumsi WIB — [KONFIRMASI] |

## 3. Peran dan hak akses
| Fitur | Admin | Karyawan |
|---|---|---|
| Login, logout, profil, ganti password | ✓ | ✓ |
| Dashboard (kartu ringkasan, grafik, peringatan stok minimum) | ✓ | ✓ (baca) |
| Lihat sisa stok | ✓ | ✓ |
| Input pengeluaran | ✓ | ✓ |
| Edit/hapus pengeluaran | ✓ semua data | ✓ hanya miliknya, hanya di hari input yang sama |
| Daftar pengeluaran | ✓ semua | ✓ semua (baca); tombol edit/hapus hanya pada baris yang boleh — [KONFIRMASI: atau hanya data sendiri?] |
| Stok masuk (CRUD) | ✓ | — |
| Master jenis pupuk, satuan, lokasi | ✓ | — |
| Manajemen pengguna | ✓ | — |
| Laporan PDF harian/bulanan/tahunan | ✓ | — [KONFIRMASI: karyawan boleh cetak laporan harian?] |
| Export CSV | ✓ | — |
| Pengaturan (kop, penanda tangan, prefix nomor) | ✓ | — |
| Log aktivitas | ✓ | — |
| Halaman verifikasi QR (publik, tanpa login) | ✓ | ✓ |

## 4. Fitur dan alur

### 4.1 Autentikasi
1. Pengguna membuka `/login`, isi username + password (+ token CSRF).
2. Rate limit: ≥5 gagal dalam 15 menit per (IP) atau per (username) → tolak 15 menit, pesan umum "Terlalu banyak percobaan, coba lagi pukul HH:MM".
3. Sukses: `password_verify`, `password_needs_rehash` → rehash, `session_regenerate_id(true)`, simpan `user_id`, `role`, `nama`, `login_at`, `last_activity`.
4. Bila `must_change_password = 1` → paksa ke `/profil/password` sebelum menu lain.
5. Sesi idle 30 menit → logout otomatis. Logout lewat POST + CSRF.
6. Akun `is_active = 0` tidak bisa login. Pesan gagal login selalu sama ("Username atau password salah") agar username tidak bisa ditebak.

### 4.2 Dashboard
- Kartu per jenis pupuk: sisa stok, total masuk bulan ini, total keluar hari ini, total keluar bulan ini; kartu berwarna peringatan bila `sisa <= stok_minimum`.
- Grafik area: tren pengeluaran harian 30 hari terakhir per jenis pupuk.
- Grafik batang: pengeluaran per lokasi bulan berjalan.
- Grafik donat: proporsi pemakaian per keperluan bulan berjalan (10 teratas). [opsional, bisa dihapus bila tidak berguna]
- Tabel 5 pengeluaran terakhir.
- Karyawan: kartu tambahan "Input saya hari ini".

### 4.3 Pengeluaran (stok keluar)
Field: tanggal, jenis pupuk (master aktif), jumlah, satuan (otomatis dari jenis pupuk, tampil read-only), lokasi/blok (master aktif), keperluan, petugas, keterangan.

Alur input:
1. Form menampilkan sisa stok jenis terpilih (diambil dari `GET /api/stok/{id}` JSON) sebagai info, bukan jaminan.
2. Submit → Validator → `PengeluaranService::create()` dalam transaksi: kunci baris `jenis_pupuk` (`SELECT … FOR UPDATE`), hitung sisa, tolak bila `jumlah > sisa`, simpan, log aktivitas, commit.
3. Gagal stok → form kembali dengan input lama dan pesan "Stok NPK tidak cukup. Sisa: 120,50 kg".

Daftar: filter tanggal mulai–selesai, jenis pupuk, lokasi, petugas/pencarian teks (keperluan, petugas, keterangan), paginasi 25 baris, urut tanggal desc. Total jumlah per jenis untuk hasil filter.

### 4.4 Stok masuk (admin)
Field: tanggal, nomor bukti, jenis pupuk, jumlah, sumber, keterangan. Edit/hapus diizinkan hanya bila sisa stok setelah perubahan tetap ≥ 0.

### 4.5 Sisa stok / kartu stok
- Halaman ringkasan: tabel per jenis (masuk, keluar, sisa, minimum, status).
- Kartu stok per jenis dan periode: saldo awal, mutasi masuk/keluar berurutan tanggal, saldo berjalan, saldo akhir.

### 4.6 Master data (admin)
- Jenis pupuk: kode, nama, satuan, stok minimum, warna grafik, keterangan, aktif.
- Satuan: kode, nama. Satuan yang dipakai tidak bisa dihapus.
- Lokasi/blok: kode, nama, keterangan, aktif.
- Hapus hanya bila belum dipakai transaksi (FK RESTRICT); bila sudah dipakai, sistem menawarkan "Nonaktifkan". Data nonaktif tidak muncul di form input, tetap muncul di laporan lama.

### 4.7 Pengguna (admin)
CRUD pengguna: nama, username, email, NIP, jabatan, role, aktif. Reset password oleh admin → set `must_change_password = 1`. Admin tidak bisa menonaktifkan / menurunkan role dirinya sendiri, dan sistem menolak bila tindakan itu menyisakan 0 admin aktif.

### 4.8 Laporan PDF (mPDF)
Jenis: **harian** (1 tanggal), **bulanan** (1 bulan), **tahunan** (1 tahun).
Isi dokumen (A4 portrait, tabel bulanan/tahunan boleh landscape — [KONFIRMASI]):
1. Kop surat: logo kiri, nama instansi, sub instansi, alamat, telepon, email, website (dari Pengaturan).
2. Garis kop ganda (tebal + tipis) via CSS `border-bottom`.
3. Judul "LAPORAN HARIAN/BULANAN/TAHUNAN PENGELUARAN PUPUK NPK & H2O2" + "Nomor: …".
4. Periode: "Tanggal 27 November 2026" / "Bulan November 2026" / "Tahun 2026".
5. Tabel rincian (`<thead>` berulang otomatis tiap halaman):
   - Harian & bulanan: No, Tanggal, Jenis Pupuk, Jumlah, Satuan, Lokasi/Blok, Keperluan, Petugas, Keterangan.
   - Tahunan: rekap per bulan × jenis pupuk (12 baris), bukan rincian per transaksi — [KONFIRMASI].
6. Rekap per jenis pupuk: stok awal periode, masuk, keluar, sisa akhir periode, satuan.
7. Blok tanda tangan dua kolom: kiri "Diketahui oleh" + jabatan, kanan "{Kota}, {tanggal cetak}" + "Dibuat oleh" + jabatan; ruang tanda tangan; nama (garis bawah) dan "NIP. …" — data dari Pengaturan.
8. QR verifikasi (bila `tampilkan_qr = 1`) berisi URL `{APP_URL}/verifikasi/{token}`.
9. Footer tiap halaman: nomor laporan kiri, "Halaman {PAGENO} dari {nbpg}" kanan.

Periode tanpa transaksi tetap boleh dicetak dengan baris "Tidak ada pengeluaran pada periode ini" (rekap stok tetap tampil).

### 4.9 Nomor laporan otomatis
Format: `{urut 3 digit}/{prefix}/{H|B|T}/{bulan romawi cetak}/{tahun cetak}`, contoh `007/LAP-PUPUK/B/XI/2026`. Urutan reset tiap tahun, berlaku lintas jenis laporan.
- Cetak ulang periode sama dengan data yang **sama** (hash sama) → pakai nomor lama, `jumlah_cetak + 1`.
- Data periode **berubah** sejak cetak terakhir → nomor urut sama, revisi naik: `007/LAP-PUPUK/B/XI/2026/R1`. Dokumen lama tetap bisa diverifikasi dan ditandai "sudah ada revisi".
- Nomor dibuat di transaksi dengan `SELECT MAX(nomor_urut) … FOR UPDATE` pada tahun berjalan.
- [KONFIRMASI] format nomor dan apakah bulan romawi = bulan cetak atau bulan periode.

### 4.10 Verifikasi QR (publik)
`GET /verifikasi/{token}` (token 64 hex). Tampilkan: nomor, jenis, periode, tanggal terbit, ringkasan total per jenis saat terbit, status (sah / sudah ada revisi). Tidak menampilkan rincian transaksi. Token tidak dikenal → 404. Rate limit sederhana tidak wajib (token 256-bit).

### 4.11 Export CSV
Export daftar pengeluaran (hasil filter aktif) dan rekap stok ke CSV UTF-8 dengan BOM, pemisah `;` agar langsung terbuka benar di Excel lokal Indonesia. Tanpa library tambahan.
[KONFIRMASI] file `.xlsx` asli butuh library PhpSpreadsheet (di luar aturan "Composer hanya untuk mPDF"); rancangan ini memakai CSV.

### 4.12 Pengaturan (admin)
Kop: nama instansi, sub instansi, alamat, telepon, email, website, logo (PNG/JPG ≤ 1 MB, dicek `finfo`, nama file acak). Laporan: kota, prefix nomor, tampilkan QR. Penanda tangan: nama, jabatan, NIP untuk "Dibuat oleh" dan "Diketahui oleh". Pratinjau kop di halaman.

### 4.13 Log aktivitas (admin)
Mencatat login, login gagal, logout, create/update/delete semua modul (dengan `data_lama`/`data_baru` JSON), cetak PDF, export, ubah password. Filter tanggal, pengguna, modul. Tidak bisa diedit/dihapus dari UI. Data pengeluaran yang dihapus tetap terlacak di log.

### 4.14 Profil
Ubah nama, email, NIP, jabatan sendiri (bukan role/username). Ganti password: wajib password lama, minimal 8 karakter, berisi huruf dan angka, konfirmasi sama.

## 5. Aturan bisnis
| Kode | Aturan |
|---|---|
| BR-01 | `sisa = Σ stok_masuk.jumlah − Σ pengeluaran.jumlah` per jenis pupuk, dihitung dari data, tidak disimpan. |
| BR-02 | Pengeluaran ditolak bila `jumlah > sisa saat ini`. Saat edit: `jumlah_baru − jumlah_lama ≤ sisa`; bila jenis pupuk diganti, cek ke sisa jenis baru penuh. |
| BR-03 | Cek stok dan simpan dalam satu transaksi dengan `SELECT … FROM jenis_pupuk WHERE id=? FOR UPDATE` agar dua input bersamaan tidak membuat stok minus. Saat ganti jenis, kunci kedua baris urut id naik (cegah deadlock). |
| BR-04 | Edit/hapus/ubah stok masuk ditolak bila membuat sisa < 0. |
| BR-05 | Karyawan boleh edit/hapus pengeluaran hanya bila `created_by = user_id` **dan** `DATE(created_at) = hari ini (WIB)`. Dicek di server (Policy), bukan hanya disembunyikan di UI. |
| BR-06 | Karyawan hanya boleh mengisi `tanggal = hari ini`; admin boleh tanggal ≤ hari ini. Tanggal masa depan selalu ditolak. [KONFIRMASI] |
| BR-07 | `jumlah` desimal > 0, maksimal 2 angka di belakang koma, maksimal 9.999.999.999,99. Input menerima koma desimal (format Indonesia) dan dinormalisasi di server. |
| BR-08 | Satuan pengeluaran = satuan jenis pupuk saat input (disalin ke `pengeluaran.satuan_id`). Tidak ada konversi kg↔liter. |
| BR-09 | `petugas` default nama pengguna login, boleh diubah (teks bebas, wajib, ≤100). [KONFIRMASI: atau pilih dari daftar pengguna?] |
| BR-10 | `keperluan` teks bebas wajib (≤255). |
| BR-11 | Hanya master aktif yang muncul di form; master yang dipakai tidak bisa dihapus. |
| BR-12 | Stok minimum: dashboard dan daftar stok menandai jenis dengan `sisa ≤ stok_minimum` (stok_minimum 0 = tidak dipantau). |
| BR-13 | Rekap periode: stok awal = Σmasuk − Σkeluar dengan tanggal < awal periode; sisa akhir = stok awal + masuk periode − keluar periode. |
| BR-14 | Laporan dan tampilan angka memakai format Indonesia: `1.234,50`; tanggal `27 November 2026` (dibuat sendiri dengan array nama bulan, tidak bergantung locale server). |

## 6. Keamanan
- `password_hash(PASSWORD_DEFAULT)` / `password_verify` / `password_needs_rehash`.
- Sesi: `session.use_strict_mode=1`, cookie `HttpOnly`, `SameSite=Lax`, `Secure` bila HTTPS, nama sesi khusus, simpan di `storage/sessions`, regenerasi ID saat login.
- CSRF: token per sesi (`bin2hex(random_bytes(32))`), wajib pada semua POST, dibandingkan dengan `hash_equals`. Semua aksi ubah data (termasuk hapus dan logout) memakai POST.
- Output selalu di-escape `htmlspecialchars(…, ENT_QUOTES, 'UTF-8')` lewat helper `e()`; data ke JavaScript lewat `json_encode(…, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)`. Escaping juga berlaku pada HTML yang dikirim ke mPDF.
- Semua query lewat PDO prepared statement, `PDO::ATTR_EMULATE_PREPARES=false`, `ERRMODE_EXCEPTION`. Nama kolom untuk sort hanya dari whitelist.
- Header: `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`.
- `config/.env`, `app/`, `storage/`, `vendor/` di luar document root (`public/`).
- Upload logo: cek ekstensi + MIME `finfo`, `getimagesize`, ukuran ≤1 MB, nama acak, folder upload tanpa eksekusi PHP (`.htaccess`).
- Error produksi: pesan umum ke pengguna, detail ke `storage/logs/app.log`. `APP_DEBUG=false` di produksi.

## 7. Edge case yang wajib ditangani
1. Dua karyawan input pengeluaran jenis sama bersamaan saat stok hampir habis → BR-03.
2. Karyawan membuka form edit sebelum tengah malam, submit setelahnya → ditolak (cek server saat submit).
3. Admin mengedit pengeluaran lama yang menyebabkan stok minus → ditolak.
4. Admin menghapus stok masuk yang sudah terpakai → ditolak bila sisa jadi minus.
5. Jenis pupuk/lokasi dinonaktifkan setelah dipakai → tetap tampil di laporan dan daftar.
6. Logo belum diisi → kop tanpa logo, tata letak tetap rapi. Pengaturan masih placeholder → banner peringatan di halaman Laporan.
7. Penanda tangan belum diisi → tampil garis kosong, bukan error.
8. Periode tanpa data → PDF tetap terbit dengan baris kosong.
9. Laporan sangat panjang (tahunan rincian) → tabel pecah halaman, header tabel berulang.
10. Input angka "1.250,5" / "1250.5" → keduanya jadi 1250.50; "abc", "-5", "0" ditolak.
11. Token CSRF kedaluwarsa (sesi habis) → redirect login dengan pesan, bukan halaman error mentah.
12. Admin terakhir mencoba menonaktifkan diri → ditolak.
13. URL ID tidak ada / bukan angka → 404.
14. Cetak ulang setelah data berubah → nomor revisi (4.9).
15. Akses `http://localhost/laporan-pupuk/` (bukan vhost) → `.htaccess` root menolak akses ke selain `public/`; aplikasi didukung penuh hanya via `http://laporan-pupuk.test`.

## 8. Risiko teknis
| Risiko | Dampak | Mitigasi |
|---|---|---|
| Vhost Laragon belum terbentuk | situs tidak terbuka | Laragon → Menu → Apache → Reload (atau restart All) setelah folder dibuat |
| `mpdf/qrcode` tidak dipasang | tag QR gagal | pasang `composer require mpdf/qrcode`; `PdfService` lewati QR bila kelas `Mpdf\QrCode\QrCode` tidak ada |
| Folder temp mPDF di `vendor/` | gagal tulis / ikut terhapus | `tempDir` = `storage/tmp/mpdf` |
| Logo besar / format salah di PDF | PDF lambat atau gambar hilang | batasi 1 MB, PNG/JPG; `showImageErrors` hanya saat debug |
| Tabler via CDN | butuh internet | aset Tabler & ApexCharts disalin lokal ke `public/assets/vendor/` |
| ONLY_FULL_GROUP_BY | query rekap error | semua kolom non-agregat masuk GROUP BY; diuji di MySQL 8.4 |
| Perhitungan stok dari SUM saat data besar | lambat | index `(jenis_pupuk_id, tanggal)`; volume perkiraan kecil (puluhan baris/hari) |

## 9. Bukan cakupan (non-goals)
Konversi satuan, multi-gudang, approval berjenjang, notifikasi email/WA, aplikasi mobile, API publik selain verifikasi QR, file `.xlsx` asli, harga/nilai rupiah pupuk.

## 10. Keputusan konfirmasi user (Disetujui 27 Nov 2026)
1. **Zona waktu:** Asia/Jakarta (WIB).
2. **Hak akses karyawan (pengeluaran):** Karyawan boleh melihat semua data pengeluaran (baca). Edit/hapus hanya data miliknya pada hari yang sama.
3. **Cetak laporan oleh karyawan:** Karyawan boleh mencetak PDF laporan harian. Laporan bulanan dan tahunan khusus admin.
4. **Tanggal input:** Karyawan hanya boleh input tanggal hari ini (BR-06). Admin boleh tanggal ≤ hari ini. Tanggal masa depan selalu ditolak.
5. **Petugas (BR-09):** Teks bebas dengan default nama pengguna login, boleh diubah.
6. **Format nomor laporan & revisi:** Menggunakan format usulan `007/LAP-PUPUK/B/XI/2026` dengan bulan romawi = bulan periode laporan, dan revisi `/R1`.
7. **Laporan tahunan:** Berupa rekap per bulan × jenis pupuk (12 baris).
8. **Orientasi PDF:** Laporan harian portrait, laporan bulanan dan tahunan landscape.
9. **Export data:** Menggunakan file `.xlsx` asli dengan PhpSpreadsheet (`phpoffice/phpspreadsheet` via Composer). Pengecualian dari aturan "Composer hanya untuk mPDF" disetujui user. CSV tidak perlu.
10. **QR verifikasi di PDF:** TIDAK dipakai. Jangan pasang `mpdf/qrcode`.
11. **Posisi tanda tangan:** "Diketahui oleh" di kiri, "Dibuat oleh" di kanan.

## 11. Keputusan yang diambil (dan opsi yang ditolak)
- Stok tidak disimpan sebagai kolom saldo; dihitung dari transaksi (BR-01). Ditolak: kolom `stok` di `jenis_pupuk` — rawan selisih saat edit/hapus.
- Hapus pengeluaran = hard delete + jejak lengkap di `activity_logs`. Ditolak: soft delete — memperumit semua SUM dan laporan.
- `pengaturan` satu baris berkolom tetap. Ditolak: tabel key-value — validasi dan tipe data lebih sulit.
- Laporan selalu mencakup semua jenis pupuk dalam satu dokumen sesuai judul "NPK & H2O2".
