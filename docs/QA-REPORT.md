# QA-REPORT — Uji akhir LAPORAN HARIAN DAN BULANAN PENGELUARAN PUPUK NPK & H2O2

**Vonis Retest (27 November 2026, 20:30–20:37 WIB): LULUS** — Semua 5 butir uji ulang lulus. Kedua kegagalan sebelumnya (F1 stok berlebih error 500, F2 koma ganda di PDF) sudah teratasi.

## Retest (27 November 2026)

Bukti disimpan di `docs/qa/retest/`.

| # | Butir Retest | Vonis | Bukti & Hasil |
|---|---|---|---|
| 1 | [dulu GAGAL #4] Pengeluaran melebihi stok (form tambah & edit) | **LULUS** | **Tambah** (`/pengeluaran/create`, sisa NPK `369,50 kg`, input `369,51`): kembali ke form tanpa 500, pesan `"Stok Pupuk NPK tidak cukup. Sisa: 369,50 kg"` tampil di bawah field Jumlah, semua isian lain (`jenis`, `lokasi`, `petugas`, `keperluan`, `keterangan`) tetap terisi, data tidak tersimpan di DB. **Edit** (`/pengeluaran/3/edit`, isi `380,00` dan ubah `keperluan`): kembali ke form tanpa 500, pesan error sisa stok tampil di bawah Jumlah, isian edit tetap dipertahankan, baris DB tetap `10.00`. `01a-create-stok-berlebih.png`, `01b-edit-stok-berlebih.png` |
| 2 | [dulu GAGAL #7] PDF harian, bulanan, tahunan | **LULUS** | Semua 3 PDF (`laporan-harian.pdf` portrait, `laporan-bulanan.pdf` landscape, `laporan-tahunan.pdf` landscape) tercetak dengan label `"Dibuat oleh,"` dan `"Diketahui oleh,"` satu koma (tanpa koma ganda). PDF tahunan muat **1 halaman** (`Halaman 1 dari 1`) lengkap dengan kop, rekap 12 bulan + JUMLAH, rekapitulasi stok, dan blok tanda tangan dua kolom. `laporan-harian.pdf`, `laporan-bulanan.pdf`, `laporan-tahunan.pdf`, `laporan-tahunan-p1.png` |
| 3 | `APP_DEBUG=false` & halaman error | **LULUS** | `/halaman-tidak-ada` → HTTP `404` (`404 - Halaman Tidak Ditemukan`), tanpa path file atau detail teknis. Error 500 (dipicu via parameter `bulan=11`) → HTTP `500` (`500 - Kesalahan Server`, pesan umum `"Terjadi kesalahan sistem internal. Silakan hubungi administrator."`), tanpa path/stack trace. Akses `/users` oleh karyawan → HTTP `403` (`403 - Akses Ditolak`). `03a-error-404.png` |
| 4 | Dashboard: donat "Pemakaian per keperluan" | **LULUS** | Tab radio `H2O2` dan `NPK` tampil terpisah. Saat `H2O2` aktif tampil `"Total 25 liter"` / `"Total Hidrogen Peroksida (H2O2): 25,00 liter"`; saat diklik `NPK` berubah menjadi `"Total 130,5 kg"` / `"Total Pupuk NPK: 130,50 kg"` (tidak dijumlah campur). Pergantian tab berfungsi dengan klik mouse maupun keyboard (`ArrowLeft`). Tidak ada error JS di console dan tidak ada scroll ke samping di `1366×768` (`scrollWidth=1351 <= clientWidth=1351`) maupun `390×844` (`scrollWidth=375 <= clientWidth=375`). `04a-dashboard-donut-1366.png`, `04b-dashboard-390.png` |
| 5 | Regresi singkat | **LULUS** | Login admin + paksa ganti password, stok masuk (+10 kg NPK), pengeluaran valid (-9,50 kg NPK), hak akses karyawan (`qa_retest_kary` membuka `/users` → HTTP 403), dan export `.xlsx` (`export-nov-2026.xlsx`, 2 sheet: `Data Pengeluaran` dan `Ringkasan Stok`, terbuka bersih di PhpSpreadsheet) semuanya berjalan normal. |

**Kebersihan pasca-retest:** `config/.env` dikembalikan ke `DB_NAME=db_laporan_pupuk` dan `GET /login` mengembalikan HTTP 200. Kode aplikasi tidak diubah.

---

# Uji Awal (sebelum perbaikan)

**Vonis: GAGAL** — 8 dari 10 butir LULUS, 2 butir GAGAL (1 fungsional, 1 tampilan PDF minor).

| | |
|---|---|
| URL | http://localhost/laporan-pupuk/ |
| Waktu uji | Jumat, 27 November 2026, 20:03–20:20 WIB |
| Database uji | `db_laporan_pupuk_test` (di-reset dari `docs/database.sql` sebelum uji) |
| Browser | Chromium (OpenBot browser), viewport 1366×768 dan 390×844 |
| Akun uji | `admin` (password diganti saat login pertama, hanya di DB tes), `qa_kary1`, `qa_kary2` (karyawan, dibuat lewat menu Pengguna) |
| Cakupan | fungsi, hak akses dasar, tampilan, PDF, Excel. Tanpa uji keamanan mendalam (keputusan user). |
| Bukti | `docs/qa/` — screenshot `01a…10`, `laporan-harian.pdf`, `laporan-bulanan.pdf`, `laporan-tahunan.pdf`, `export-semua.xlsx`, `export-filter-npk-nov.xlsx` |

Catatan reset: database tes di-reset dengan SQL yang sama seperti bagian awal `tests/test_backend.php` (ganti nama DB ke `db_laporan_pupuk_test`), tanpa menjalankan seluruh skrip, agar file contoh di `docs/contoh-pdf/` tidak ditimpa.

## Ringkasan per butir

| # | Butir | Vonis | Bukti |
|---|---|---|---|
| 1 | Login admin → paksa ganti password → dashboard (kartu stok, grafik, sidebar penuh) | LULUS | Login `admin/Admin#2026` diarahkan ke `/profil/password`; membuka `/dashboard` langsung tetap dikembalikan ke ganti password. Setelah ganti: dashboard tampil dengan 2 kartu stok, 4 kartu ringkasan, 3 grafik ApexCharts. Sidebar `position: fixed`, tinggi = tinggi viewport (768 px) dan tetap penuh saat halaman di-scroll (posisi 650 px). `01a`, `01b`, `01c` |
| 2 | Master data: tambah/edit/hapus jenis pupuk, satuan, lokasi | LULUS | Tambah `ZAK`, `UREA`, `BLK-QA` → "berhasil ditambahkan"; edit nama → "berhasil diperbarui"; hapus lewat modal konfirmasi → "berhasil dihapus", baris hilang dari daftar. `02a`, `02b` |
| 3 | Stok masuk NPK dan H2O2 → sisa bertambah | LULUS | NPK 0 → 500,00 kg, H2O2 0 → 200,00 liter di halaman Sisa Stok. `03` |
| 4 | Pengeluaran: valid mengurangi stok; melebihi stok ditolak dengan pesan jelas; tanggal masa depan ditolak | **GAGAL** | Valid: NPK 500 − 120,50 = 379,50 kg, H2O2 200 − 30 = 170 liter ✓. Tanggal besok: ditolak di browser ("Tanggal harus 27/11/2026 atau lebih awal.") dan di server ("Tanggal tidak boleh melebihi tanggal 2026-11-27.") ✓. **Melebihi stok: halaman error 500, bukan pesan di form** ✗. `04a`, `04b`, `04c` |
| 5 | Karyawan: input hanya hari ini, lihat semua data, edit/hapus hanya miliknya hari itu, URL admin → 403, tombol Excel tidak tampil | LULUS (dengan catatan) | Tanggal di form `readonly` = hari ini; daftar menampilkan semua 7 data (admin + 2 karyawan); tombol ubah/hapus hanya pada data miliknya hari ini, lainnya ikon gembok; edit & hapus data sendiri hari ini berhasil; POST hapus data karyawan lain / data sendiri kemarin → 403 dan data tidak berubah; `/users`, `/pengaturan`, `/laporan/pdf?jenis=bulanan`, `/laporan/pdf?jenis=tahunan`, `/laporan/export` → 403; tidak ada tombol "Export Excel". PDF harian tetap bisa (200). `05a`, `05b`. Lihat catatan C1, C2. |
| 6 | Pengaturan kop: instansi, alamat, logo PNG, kota, penanda tangan (nama, jabatan, NIP) | LULUS | "Pengaturan kop surat dan penanda tangan berhasil disimpan."; logo tersimpan dengan nama acak `.png` dan tampil di pratinjau kop. `06` |
| 7 | PDF harian (portrait), bulanan & tahunan (landscape) | **GAGAL (minor)** | Semua unsur ada: kop dengan logo dan garis ganda, judul, nomor (`001/LAP-PUPUK/H/XI/2026`, `002/LAP-PUPUK/B/XI/2026`, `003/LAP-PUPUK/T/XII/2026`), periode, tabel rincian, rekap stok (angka cocok hitung manual), tahunan rekap 12 bulan + JUMLAH, footer "Halaman x dari y", tidak ada QR, orientasi benar. **Cacat: label tanda tangan tercetak "Diketahui oleh,," dan "Dibuat oleh,," (koma ganda) di ketiga PDF.** `laporan-*.pdf`. Lihat catatan C3, C4. |
| 8 | Export .xlsx bisa dibuka dan isi cocok filter | LULUS | Kedua file terbuka (dibaca PhpSpreadsheet, 2 sheet: "Data Pengeluaran", "Ringkasan Stok"). Filter NPK 1–30 Nov 2026: 3 baris (50,00 + 120,50 + 5,00 = 175,50 kg) sama dengan 3 baris dan total "NPK 175,50 kg" di layar. Tanpa filter: 7 baris = 7 data di layar. |
| 9 | Tampilan 390 px dan 1366 px: tanpa scroll samping, tanpa error JS | LULUS | 19 halaman admin + login diperiksa di dua lebar: `scrollWidth ≤ clientWidth` di semua halaman, tidak ada elemen yang keluar layar. Konsol: tidak ada error JS. `09a`, `09b`, `09c`, `01a` |
| 10 | Log aktivitas mencatat aksi di atas | LULUS | Tercatat: login, login_gagal, logout, ubah_password, create/update/delete jenis pupuk, satuan, lokasi, create stok masuk, create/update/delete pengeluaran, create user, update pengaturan, cetak laporan, export. Data lama/baru tersedia lewat tombol Detail. `10` |

## Kegagalan

### F1 — Pengeluaran melebihi stok menampilkan halaman error 500 (butir 4)
Langkah reproduksi:
1. Login sebagai admin.
2. Pastikan sisa NPK diketahui (contoh: 429,50 kg di menu Sisa Stok).
3. Buka **Pengeluaran → Catat pengeluaran**.
4. Pilih jenis **NPK**, isi jumlah **429,51**, pilih lokasi, isi keperluan.
5. Klik **Simpan**.

Diharapkan (SPEC 4.3 no. 3): form kembali dengan input lama dan pesan "Stok Pupuk NPK tidak cukup. Sisa: 429,50 kg".
Aktual: halaman **"500 - Kesalahan Server"**, respons HTTP 500, berisi teks exception `App\Domain\Exception\StokTidakCukupException: Stok Pupuk NPK tidak cukup. Sisa: 429,50 kg in D:\...\app\Services\StokService.php:34`. Input pengguna hilang. Data tidak tersimpan dan stok tidak berubah (diperiksa).
Diulang dengan H2O2 1000 liter: hasil sama (500) → bukan flaky.
Petunjuk penyebab (untuk Bug Fixer, tidak diperbaiki): `StokTidakCukupException` turunan `DomainException`, tetapi `ErrorHandler` hanya menangani `ValidationException`, `AksesDitolakException`, `NotFoundException`, dan `PengeluaranController` tidak menangkapnya.
Bukti: `docs/qa/04b-GAGAL-melebihi-stok-error-500.png`.

### F2 — Koma ganda pada label tanda tangan PDF (butir 7, minor)
Langkah reproduksi:
1. Login admin, isi Pengaturan Kop (penanda tangan).
2. **Laporan & PDF** → cetak harian, bulanan, atau tahunan.
3. Lihat blok tanda tangan.

Diharapkan (SPEC 4.8 no. 7, kontrak §3.9 `label: 'Diketahui oleh'`): "Diketahui oleh," dan "Dibuat oleh,".
Aktual: "Diketahui oleh,," dan "Dibuat oleh,,".
Petunjuk penyebab: `LaporanService.php` baris 157 dan 163 mengisi label dengan koma (`'Diketahui oleh,'`), lalu `app/Views/pdf/_ttd.php` baris 12–13 menambah koma lagi.
Bukti: `docs/qa/laporan-harian.pdf`, `laporan-bulanan.pdf`, `laporan-tahunan.pdf` (halaman 2).

## Catatan (bukan penyebab GAGAL)
- **C1 (butir 5):** karyawan membuka `/pengeluaran/{id}/edit` milik orang lain atau miliknya kemarin lewat URL → dialihkan (302) ke daftar dengan pesan "Anda tidak berhak mengedit data pengeluaran ini.", bukan halaman 403 seperti tertulis di QA-05. Aksi POST update/hapus tetap 403. Akses tetap tertutup.
- **C2 (butir 5):** bila karyawan memaksa tanggal lain (field readonly diubah lewat DevTools), server menyimpan dengan tanggal hari ini tanpa pesan. Aturan BR-06 tetap terjaga.
- **C3 (butir 7):** PDF tahunan: blok tanda tangan terdorong sendirian ke halaman 2.
- **C4 (butir 7):** nomor tahunan memakai bulan romawi **XII**. SPEC hanya menyebut "bulan periode" sehingga untuk periode setahun maknanya belum tegas; perlu dikonfirmasi user.
- **C5:** grafik donat "Pemakaian per keperluan" menjumlahkan kg dan liter jadi satu angka "Total 212,5".
- **C6:** halaman error 500 menampilkan nama class dan path file server karena `APP_DEBUG=true`. Untuk produksi, set `APP_DEBUG=false`.
- **C7:** kartu tabel (misalnya Master Lokasi, Sisa Stok) menampilkan scrollbar vertikal walaupun isinya muat. Kosmetik.
- **C8:** konsol jaringan mencatat `net::ERR_CACHE_MISS` untuk beberapa font `tabler-icons`; file yang sama dilayani 200 lewat curl, dan ikon tampil. Bukan error JS.
- **C9:** log tes berisi 3 `login_gagal` untuk `admin` pukul 20:03:50–20:04:00 dari browser, tepat sebelum login uji pertama; asalnya tidak bisa dipastikan.

## Kebersihan lingkungan
- `config/.env` dikembalikan ke `DB_NAME=db_laporan_pupuk` (isi file identik dengan cadangan sebelum uji); `GET /login` → 200.
- Database utama `db_laporan_pupuk` tidak berubah: jumlah dan ID maksimum baris pengeluaran, stok_masuk, activity_logs, laporan_cetak, login_attempts, users sama dengan sebelum uji; hash password admin sama, `must_change_password` tetap 1.
- Data uji (2 karyawan, transaksi, logo `public/uploads/logo/882e7a2a8ba924b9d43f69c26a72f2b8.png`) ada di database tes dan folder upload. File logo itu tidak dipakai oleh database utama dan boleh dihapus.
- Kode aplikasi tidak diubah.
