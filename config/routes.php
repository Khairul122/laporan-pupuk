<?php

declare(strict_types=1);

use App\Controllers\AkumulasiAwalController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\JenisPupukController;
use App\Controllers\LaporanController;
use App\Controllers\LoadingKapalController;
use App\Controllers\LogAktivitasController;
use App\Controllers\LokasiController;
use App\Controllers\PengaturanController;
use App\Controllers\PengeluaranController;
use App\Controllers\ProfilController;
use App\Controllers\SatuanController;
use App\Controllers\StokController;
use App\Controllers\StokMasukController;
use App\Controllers\UserController;
use App\Core\Response;

return [
    // Rute Beranda
    ['GET', '/', function () {
        return Response::redirect(url('/dashboard'));
    }, ['auth', 'password_change']],

    // Autentikasi
    ['GET',  '/login',  [AuthController::class, 'showLogin'], ['guest']],
    ['POST', '/login',  [AuthController::class, 'login'],     ['guest', 'csrf']],
    ['POST', '/logout', [AuthController::class, 'logout'],    ['auth', 'csrf']],

    // Dashboard
    ['GET', '/dashboard', [DashboardController::class, 'index'], ['auth', 'password_change']],

    // Pengeluaran Pupuk
    ['GET',  '/pengeluaran',               [PengeluaranController::class, 'index'],   ['auth', 'password_change']],
    ['GET',  '/pengeluaran/create',        [PengeluaranController::class, 'create'],  ['auth', 'password_change']],
    ['POST', '/pengeluaran',               [PengeluaranController::class, 'store'],   ['auth', 'password_change', 'csrf']],
    ['GET',  '/pengeluaran/{id:\d+}/edit',   [PengeluaranController::class, 'edit'],    ['auth', 'password_change']],
    ['POST', '/pengeluaran/{id:\d+}/update', [PengeluaranController::class, 'update'],  ['auth', 'password_change', 'csrf']],
    ['POST', '/pengeluaran/{id:\d+}/delete', [PengeluaranController::class, 'destroy'], ['auth', 'password_change', 'csrf']],

    // API Stok Live
    ['GET', '/api/stok/{id:\d+}', [StokController::class, 'sisaJson'], ['auth']],

    // Sisa Stok & Kartu Stok
    ['GET', '/stok',       [StokController::class, 'index'], ['auth', 'password_change']],
    ['GET', '/stok/kartu', [StokController::class, 'kartu'], ['auth', 'admin', 'password_change']],

    // Stok Masuk (Admin)
    ['GET',  '/stok-masuk',               [StokMasukController::class, 'index'],   ['auth', 'admin', 'password_change']],
    ['GET',  '/stok-masuk/create',        [StokMasukController::class, 'create'],  ['auth', 'admin', 'password_change']],
    ['POST', '/stok-masuk',               [StokMasukController::class, 'store'],   ['auth', 'admin', 'password_change', 'csrf']],
    ['GET',  '/stok-masuk/{id:\d+}/edit',   [StokMasukController::class, 'edit'],    ['auth', 'admin', 'password_change']],
    ['POST', '/stok-masuk/{id:\d+}/update', [StokMasukController::class, 'update'],  ['auth', 'admin', 'password_change', 'csrf']],
    ['POST', '/stok-masuk/{id:\d+}/delete', [StokMasukController::class, 'destroy'], ['auth', 'admin', 'password_change', 'csrf']],

    // Master Jenis Pupuk (Admin)
    ['GET',  '/master/jenis-pupuk',               [JenisPupukController::class, 'index'],   ['auth', 'admin', 'password_change']],
    ['GET',  '/master/jenis-pupuk/create',        [JenisPupukController::class, 'create'],  ['auth', 'admin', 'password_change']],
    ['POST', '/master/jenis-pupuk',               [JenisPupukController::class, 'store'],   ['auth', 'admin', 'password_change', 'csrf']],
    ['GET',  '/master/jenis-pupuk/{id:\d+}/edit',   [JenisPupukController::class, 'edit'],    ['auth', 'admin', 'password_change']],
    ['POST', '/master/jenis-pupuk/{id:\d+}/update', [JenisPupukController::class, 'update'],  ['auth', 'admin', 'password_change', 'csrf']],
    ['POST', '/master/jenis-pupuk/{id:\d+}/toggle', [JenisPupukController::class, 'toggle'],  ['auth', 'admin', 'password_change', 'csrf']],
    ['POST', '/master/jenis-pupuk/{id:\d+}/delete', [JenisPupukController::class, 'destroy'], ['auth', 'admin', 'password_change', 'csrf']],

    // Master Satuan (Admin)
    ['GET',  '/master/satuan',               [SatuanController::class, 'index'],   ['auth', 'admin', 'password_change']],
    ['GET',  '/master/satuan/create',        [SatuanController::class, 'create'],  ['auth', 'admin', 'password_change']],
    ['POST', '/master/satuan',               [SatuanController::class, 'store'],   ['auth', 'admin', 'password_change', 'csrf']],
    ['GET',  '/master/satuan/{id:\d+}/edit',   [SatuanController::class, 'edit'],    ['auth', 'admin', 'password_change']],
    ['POST', '/master/satuan/{id:\d+}/update', [SatuanController::class, 'update'],  ['auth', 'admin', 'password_change', 'csrf']],
    ['POST', '/master/satuan/{id:\d+}/delete', [SatuanController::class, 'destroy'], ['auth', 'admin', 'password_change', 'csrf']],

    // Master Lokasi / Blok (Admin)
    ['GET',  '/master/lokasi',               [LokasiController::class, 'index'],   ['auth', 'admin', 'password_change']],
    ['GET',  '/master/lokasi/create',        [LokasiController::class, 'create'],  ['auth', 'admin', 'password_change']],
    ['POST', '/master/lokasi',               [LokasiController::class, 'store'],   ['auth', 'admin', 'password_change', 'csrf']],
    ['GET',  '/master/lokasi/{id:\d+}/edit',   [LokasiController::class, 'edit'],    ['auth', 'admin', 'password_change']],
    ['POST', '/master/lokasi/{id:\d+}/update', [LokasiController::class, 'update'],  ['auth', 'admin', 'password_change', 'csrf']],
    ['POST', '/master/lokasi/{id:\d+}/toggle', [LokasiController::class, 'toggle'],  ['auth', 'admin', 'password_change', 'csrf']],
    ['POST', '/master/lokasi/{id:\d+}/delete', [LokasiController::class, 'destroy'], ['auth', 'admin', 'password_change', 'csrf']],

    // Pengguna (Admin)
    ['GET',  '/users',                       [UserController::class, 'index'],         ['auth', 'admin', 'password_change']],
    ['GET',  '/users/create',                [UserController::class, 'create'],        ['auth', 'admin', 'password_change']],
    ['POST', '/users',                       [UserController::class, 'store'],         ['auth', 'admin', 'password_change', 'csrf']],
    ['GET',  '/users/{id:\d+}/edit',           [UserController::class, 'edit'],          ['auth', 'admin', 'password_change']],
    ['POST', '/users/{id:\d+}/update',         [UserController::class, 'update'],        ['auth', 'admin', 'password_change', 'csrf']],
    ['POST', '/users/{id:\d+}/toggle',         [UserController::class, 'toggle'],        ['auth', 'admin', 'password_change', 'csrf']],
    ['POST', '/users/{id:\d+}/reset-password', [UserController::class, 'resetPassword'], ['auth', 'admin', 'password_change', 'csrf']],
    ['POST', '/users/{id:\d+}/delete',         [UserController::class, 'destroy'],       ['auth', 'admin', 'password_change', 'csrf']],

    // Laporan & Dokumen PDF
    ['GET', '/laporan',        [LaporanController::class, 'index'],      ['auth', 'password_change']],
    ['GET', '/laporan/pdf',    [LaporanController::class, 'pdf'],        ['auth', 'password_change']],
    ['GET', '/laporan/export', [LaporanController::class, 'exportXlsx'], ['auth', 'admin', 'password_change']],
    ['GET', '/laporan/csv',    [LaporanController::class, 'exportXlsx'], ['auth', 'admin', 'password_change']],

    // Pengaturan Kop & Sistem (Admin)
    ['GET',  '/pengaturan', [PengaturanController::class, 'index'],  ['auth', 'admin', 'password_change']],
    ['POST', '/pengaturan', [PengaturanController::class, 'update'], ['auth', 'admin', 'password_change', 'csrf']],

    // Profil Saya & Ubah Password
    ['GET',  '/profil',          [ProfilController::class, 'index'],          ['auth', 'password_change']],
    ['POST', '/profil',          [ProfilController::class, 'update'],         ['auth', 'password_change', 'csrf']],
    ['GET',  '/profil/password', [ProfilController::class, 'passwordForm'],   ['auth']],
    ['POST', '/profil/password', [ProfilController::class, 'updatePassword'], ['auth', 'csrf']],

    // Log Aktivitas (Admin)
    ['GET', '/log-aktivitas', [LogAktivitasController::class, 'index'], ['auth', 'admin', 'password_change']],

    // Loading Kapal (v2)
    ['GET',  '/kapal',                         [LoadingKapalController::class, 'index'],       ['auth', 'password_change']],
    ['GET',  '/kapal/create',                  [LoadingKapalController::class, 'create'],      ['auth', 'admin', 'password_change']],
    ['POST', '/kapal',                         [LoadingKapalController::class, 'store'],       ['auth', 'admin', 'password_change', 'csrf']],
    ['GET',  '/kapal/{id:\d+}/edit',           [LoadingKapalController::class, 'edit'],        ['auth', 'admin', 'password_change']],
    ['POST', '/kapal/{id:\d+}/update',         [LoadingKapalController::class, 'update'],      ['auth', 'admin', 'password_change', 'csrf']],
    ['POST', '/kapal/{id:\d+}/delete',         [LoadingKapalController::class, 'destroy'],     ['auth', 'admin', 'password_change', 'csrf']],
    ['GET',  '/kapal/{id:\d+}',                [LoadingKapalController::class, 'show'],        ['auth', 'password_change']],
    ['POST', '/kapal/{id:\d+}/muat',           [LoadingKapalController::class, 'storeMuat'],   ['auth', 'password_change', 'csrf']],
    ['POST', '/kapal/muat/{muatId:\d+}/update',[LoadingKapalController::class, 'updateMuat'],  ['auth', 'password_change', 'csrf']],
    ['POST', '/kapal/muat/{muatId:\d+}/delete',[LoadingKapalController::class, 'destroyMuat'], ['auth', 'password_change', 'csrf']],

    // Akumulasi Awal Tahunan (Admin, v2)
    ['GET',  '/akumulasi', [AkumulasiAwalController::class, 'index'],  ['auth', 'admin', 'password_change']],
    ['POST', '/akumulasi', [AkumulasiAwalController::class, 'update'], ['auth', 'admin', 'password_change', 'csrf']],
];
