# Catatan UI (UI & Visual Engineer) — 27 Nov 2026

## Aset (lokal, tanpa CDN)
- `public/assets/vendor/tabler/` — @tabler/core 1.7.1 (`css/tabler.min.css`, `css/tabler-vendors.min.css`, `js/tabler.min.js`, `libs/apexcharts/dist/apexcharts.min.js`), lisensi MIT.
- `public/assets/vendor/tabler-icons/` — @tabler/icons-webfont 3.53.0 (css + font woff2/woff).
- `public/assets/css/app.css` (gradien, shadow berlapis, kartu stok, tabel jadi kartu di HP, kontras tombol AA), `js/app.js` (modal hapus, sisa stok live, toggle password, periode laporan, Excel periode), `js/charts.js` (ApexCharts dari JSON di view; grafik kosong → empty state).

## Konvensi view
- Dirender `App\Core\View::render()` (extract + include); layout membaca `$content`.
- Partial di-include langsung: `require __DIR__ . '/../partials/x.php'` (variabel view ikut terlihat).
- Form: `partials/form-helpers.php` → `$inv()`, `$aria()`, `$ferr()`; semua form POST mencetak `$csrf_field`.
- Hapus: tombol `data-bs-toggle="modal" data-bs-target="#modal-confirm-delete" data-action="URL"` → form POST + CSRF di `partials/confirm-delete.php`.
- `errors/*.php` bisa dipakai dengan layout `app` (cetak kartu saja) maupun tanpa layout (dokumen lengkap). Pesan `$message` dari ErrorHandler dipakai bila ada.

## Hal yang perlu diperhatikan Core Coder
1. **`verifikasi/show.php` — `$data`** bentrok dengan parameter `View::render($data)`; `extract(EXTR_SKIP)` tidak menimpanya. View sudah menangani (mengambil `$data['data']`), tapi lebih bersih bila kontrak diganti nama, mis. `$dokumen`.
2. Layout `public` tidak mendapat `$app_name` dari `View::render` → view memakai nilai bawaan.
3. Excel: daftar pengeluaran → `GET /laporan/export?<filter>`; halaman Laporan → tombol Excel (admin saja) mengubah periode jadi `?mulai=&selesai=` lalu ke `/laporan/export`.
4. `users/form.php` mengirim `password` + `password_konfirmasi` saat create; pastikan Validator memakai nama itu (atau beri tahu UI).
5. Toggle aktif master & pengguna: `POST /…/{id}/toggle`; reset password: `POST /users/{id}/reset-password`.
6. Karyawan di halaman Laporan: hanya pilihan Harian aktif; Bulanan/Tahunan tampil nonaktif "Khusus admin".

## QR verifikasi dibatalkan (keputusan user, 27 Nov 2026)
Sisi view sudah bersih: sakelar `tampilkan_qr` + catatan paket QR dihapus dari `pengaturan/index.php`; blok `<barcode>` dan `$qr` dihapus dari `pdf/laporan.php`; gaya `.qr` dihapus dari `pdf/style.css.php`; teks "memindai QR" dihapus dari `verifikasi/show.php`.
Untuk backend (Core Coder):
- Berhenti mengirim `$qr`, `$qr_tersedia`, dan `item.tampilkan_qr` ke view; abaikan/hapus field `tampilkan_qr` di `PengaturanController`/`PengaturanService` (kolom DB `pengaturan.tampilkan_qr` boleh dibiarkan atau di-drop).
- Hapus rute `GET /verifikasi/{token}`, `VerifikasiController`, token verifikasi di `laporan_cetak`, dan dependensi `mpdf/qrcode` bila ada.
- Setelah rute dihapus, UI akan menghapus `app/Views/verifikasi/show.php` dan `app/Views/layouts/public.php` (sekarang masih ada agar rute lama tidak error 500).

## Donat "Pemakaian per keperluan" per jenis (temuan QA, 27 Nov 2026)
Masalah: `$chart_keperluan` menjumlahkan kg (NPK) dan liter (H2O2) jadi satu total. View tidak lagi memakai `$chart_keperluan`.
**Kontrak baru yang dibutuhkan dari `DashboardService` (CC):**
```php
$chart_keperluan_per_jenis array<array{
  jenis_pupuk_id:int, kode:string, nama:string, satuan:string, warna:string,
  labels:string[],     // keperluan, 10 teratas bulan berjalan untuk jenis ini
  series:float[],      // jumlah per keperluan, satuan = satuan jenis
  total_fmt:string     // "1.684,25" total jenis ini bulan berjalan
}>   // satu entri per jenis aktif, urut sama dengan $stok_cards
```
SQL acuan: `GROUP BY p.jenis_pupuk_id, p.keperluan` (bulan berjalan), lalu ambil 10 teratas per jenis.
Tampilan: tab NPK | H2O2 (radio `btn-check`, bisa dipakai keyboard), satu donat per jenis, total + satuan di tengah donat dan di bawahnya, tooltip bersatuan. Satu jenis saja → tanpa tab.
Sementara variabel itu belum dikirim, kartu menampilkan pemberitahuan "Grafik per jenis belum tersedia"; data campuran **tidak** ditampilkan karena tidak bisa dipisah di sisi view. `$chart_keperluan` boleh dihapus dari kontrak setelah ini.

## Pratinjau tanpa backend (UI-04)
`php -S 127.0.0.1:8091 -t public docs/mock/router.php` lalu buka `/_mock` (data contoh fiktif; `?role=karyawan`, `?kosong=1`, `?error=1`).

## Screenshot
`docs/screenshot/*.png` — diambil dari backend asli (data DB saat itu) dengan emulasi viewport 390 px (HP), 768 px (tablet), 1366 px (desktop), animasi grafik dimatikan. Sidebar desktop: `fixed` setinggi viewport dengan scroll sendiri, kolom kiri `.page` ikut dicat sehingga latar hijau penuh di halaman panjang; di HP menu terbuka dibatasi tinggi layar dan bisa di-scroll.
