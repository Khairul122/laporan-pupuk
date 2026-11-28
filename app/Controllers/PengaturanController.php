<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\PengaturanService;

class PengaturanController extends Controller
{
    private PengaturanService $service;

    public function __construct()
    {
        $this->service = new PengaturanService();
    }

    public function index(Request $request): Response
    {
        $item = $this->service->getSettings();

        $logoUrl = !empty($item['logo_path']) ? url('/' . $item['logo_path']) : null;
        $logoKananUrl = !empty($item['logo_kanan_path']) ? url('/' . $item['logo_kanan_path']) : null;
        $prefix = !empty($item['prefix_nomor']) ? $item['prefix_nomor'] : 'LAP-PUPUK';
        $contohNomor = "001/{$prefix}/B/" . bulan_romawi((int) date('n')) . '/' . date('Y');

        // Cek kelengkapan
        $isLengkap = !empty($item['nama_instansi']) &&
                     $item['nama_instansi'] !== '(Isi Nama Instansi)' &&
                     !empty($item['alamat']) &&
                     !empty($item['pembuat_nama']) &&
                     !empty($item['mengetahui_nama']);

        return $this->view('pengaturan.index', [
            'page_title'     => 'Pengaturan Kop & Laporan',
            'breadcrumbs'    => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Pengaturan', 'url' => null],
            ],
            'item'           => [
                'nama_instansi'      => old('nama_instansi', $item['nama_instansi'] ?? ''),
                'sub_instansi'       => old('sub_instansi', $item['sub_instansi'] ?? ''),
                'alamat'             => old('alamat', $item['alamat'] ?? ''),
                'telepon'            => old('telepon', $item['telepon'] ?? ''),
                'email'              => old('email', $item['email'] ?? ''),
                'website'            => old('website', $item['website'] ?? ''),
                'kota_laporan'       => old('kota_laporan', $item['kota_laporan'] ?? ''),
                'prefix_nomor'       => old('prefix_nomor', $item['prefix_nomor'] ?? 'LAP-PUPUK'),
                'judul_laporan_1'    => old('judul_laporan_1', $item['judul_laporan_1'] ?? 'DAILY STOCK'),
                'judul_laporan_2'    => old('judul_laporan_2', $item['judul_laporan_2'] ?? 'PENGELUARAN DAN PENJUALAN'),
                'judul_laporan_3'    => old('judul_laporan_3', $item['judul_laporan_3'] ?? 'PUPUK NPK - H2O2'),
                'dermaga_default'    => old('dermaga_default', $item['dermaga_default'] ?? 'DERMAGA TUKS II PIM'),
                'pembuat_nama'       => old('pembuat_nama', $item['pembuat_nama'] ?? ''),
                'pembuat_jabatan'    => old('pembuat_jabatan', $item['pembuat_jabatan'] ?? ''),
                'pembuat_nip'        => old('pembuat_nip', $item['pembuat_nip'] ?? ''),
                'mengetahui_nama'    => old('mengetahui_nama', $item['mengetahui_nama'] ?? ''),
                'mengetahui_jabatan' => old('mengetahui_jabatan', $item['mengetahui_jabatan'] ?? ''),
                'mengetahui_nip'     => old('mengetahui_nip', $item['mengetahui_nip'] ?? ''),
            ],
            'logo_url'       => $logoUrl,
            'logo_kanan_url' => $logoKananUrl,
            'contoh_nomor'   => $contohNomor,
            'is_lengkap'     => $isLengkap,
        ]);
    }

    public function update(Request $request): Response
    {
        $data = [
            'nama_instansi'      => trim((string) $request->post('nama_instansi', '')),
            'sub_instansi'       => trim((string) $request->post('sub_instansi', '')),
            'alamat'             => trim((string) $request->post('alamat', '')),
            'telepon'            => trim((string) $request->post('telepon', '')),
            'email'              => trim((string) $request->post('email', '')),
            'website'            => trim((string) $request->post('website', '')),
            'kota_laporan'       => trim((string) $request->post('kota_laporan', '')),
            'prefix_nomor'       => trim((string) $request->post('prefix_nomor', 'LAP-PUPUK')),
            'judul_laporan_1'    => trim((string) $request->post('judul_laporan_1', 'DAILY STOCK')),
            'judul_laporan_2'    => trim((string) $request->post('judul_laporan_2', 'PENGELUARAN DAN PENJUALAN')),
            'judul_laporan_3'    => trim((string) $request->post('judul_laporan_3', 'PUPUK NPK - H2O2')),
            'dermaga_default'    => trim((string) $request->post('dermaga_default', 'DERMAGA TUKS II PIM')),
            'pembuat_nama'       => trim((string) $request->post('pembuat_nama', '')),
            'pembuat_jabatan'    => trim((string) $request->post('pembuat_jabatan', '')),
            'pembuat_nip'        => trim((string) $request->post('pembuat_nip', '')),
            'mengetahui_nama'    => trim((string) $request->post('mengetahui_nama', '')),
            'mengetahui_jabatan' => trim((string) $request->post('mengetahui_jabatan', '')),
            'mengetahui_nip'     => trim((string) $request->post('mengetahui_nip', '')),
        ];

        Validator::validate($data, [
            'nama_instansi'   => 'required|max:150',
            'alamat'          => 'required|max:255',
            'kota_laporan'    => 'required|max:100',
            'prefix_nomor'    => 'required|max:30',
            'judul_laporan_1' => 'required|max:100',
            'judul_laporan_2' => 'required|max:100',
            'judul_laporan_3' => 'required|max:100',
            'dermaga_default' => 'required|max:100',
        ]);

        $fileLogo = $request->file('logo');
        $hapusLogo = $request->post('hapus_logo') !== null;
        $fileLogoKanan = $request->file('logo_kanan');
        $hapusLogoKanan = $request->post('hapus_logo_kanan') !== null;

        $this->service->updateSettings($data, $fileLogo, $hapusLogo, (int) Auth::id(), $fileLogoKanan, $hapusLogoKanan);
        $this->flash('success', 'Pengaturan kop surat dan penanda tangan berhasil disimpan.');

        return $this->redirect(url('/pengaturan'));
    }
}
