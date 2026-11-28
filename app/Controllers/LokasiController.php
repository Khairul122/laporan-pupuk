<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\JenisPupukRepository;
use App\Repositories\LokasiRepository;
use App\Services\MasterDataService;

class LokasiController extends Controller
{
    private MasterDataService $service;
    private LokasiRepository $repo;
    private JenisPupukRepository $jenisRepo;

    public function __construct()
    {
        $this->service = new MasterDataService();
        $this->repo = new LokasiRepository();
        $this->jenisRepo = new JenisPupukRepository();
    }

    public function index(Request $request): Response
    {
        return $this->view('master.lokasi.index', [
            'page_title'  => 'Master Lokasi / Blok',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Master Data', 'url' => url('/master/jenis-pupuk')],
                ['label' => 'Lokasi / Blok', 'url' => null],
            ],
            'rows'        => $this->service->getLokasiRows(),
            'resource'    => 'lokasi',
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->view('master.lokasi.form', [
            'page_title'  => 'Tambah Lokasi / Blok',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Master Data', 'url' => url('/master/jenis-pupuk')],
                ['label' => 'Lokasi', 'url' => url('/master/lokasi')],
                ['label' => 'Tambah', 'url' => null],
            ],
            'mode'        => 'create',
            'action_url'  => url('/master/lokasi'),
            'item'        => [
                'id'             => null,
                'kode'           => old('kode', ''),
                'nama'           => old('nama', ''),
                'wilayah'        => old('wilayah', 'LAINNYA'),
                'jenis_pupuk_id' => old('jenis_pupuk_id', ''),
                'urutan_tampil'  => old('urutan_tampil', '100'),
                'keterangan'     => old('keterangan', ''),
                'is_active'      => 1,
            ],
            'opsi_wilayah' => ['ACEH', 'SUMUT', 'SUMBAR', 'LAINNYA'],
            'opsi_jenis'   => $this->jenisRepo->allActive(),
            'resource'     => 'lokasi',
        ]);
    }

    public function store(Request $request): Response
    {
        $data = [
            'kode'           => trim((string) $request->post('kode', '')),
            'nama'           => trim((string) $request->post('nama', '')),
            'wilayah'        => strtoupper(trim((string) $request->post('wilayah', 'LAINNYA'))),
            'jenis_pupuk_id' => $request->post('jenis_pupuk_id') !== '' ? (int) $request->post('jenis_pupuk_id') : null,
            'urutan_tampil'  => max(0, (int) $request->post('urutan_tampil', 100)),
            'keterangan'     => trim((string) $request->post('keterangan', '')),
            'is_active'      => $request->post('is_active') !== null ? 1 : 0,
        ];

        Validator::validate($data, [
            'kode'    => 'required|max:20|unique:lokasi,kode',
            'nama'    => 'required|max:100',
            'wilayah' => 'required|in:ACEH,SUMUT,SUMBAR,LAINNYA',
        ]);

        $this->service->createLokasi($data);
        $this->flash('success', 'Lokasi/blok berhasil ditambahkan.');
        return $this->redirect(url('/master/lokasi'));
    }

    public function edit(Request $request, string $id): Response
    {
        $item = $this->repo->findById((int) $id);
        if (!$item) {
            $this->flash('error', 'Lokasi tidak ditemukan.');
            return $this->redirect(url('/master/lokasi'));
        }

        return $this->view('master.lokasi.form', [
            'page_title'  => 'Edit Lokasi / Blok',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Master Data', 'url' => url('/master/jenis-pupuk')],
                ['label' => 'Lokasi', 'url' => url('/master/lokasi')],
                ['label' => 'Edit', 'url' => null],
            ],
            'mode'        => 'edit',
            'action_url'  => url('/master/lokasi/' . $id . '/update'),
            'item'        => [
                'id'             => $item['id'],
                'kode'           => old('kode', $item['kode']),
                'nama'           => old('nama', $item['nama']),
                'wilayah'        => old('wilayah', $item['wilayah'] ?? 'LAINNYA'),
                'jenis_pupuk_id' => old('jenis_pupuk_id', $item['jenis_pupuk_id'] ?? ''),
                'urutan_tampil'  => old('urutan_tampil', (string) ($item['urutan_tampil'] ?? 100)),
                'keterangan'     => old('keterangan', $item['keterangan']),
                'is_active'      => (int) old('is_active', $item['is_active']),
            ],
            'opsi_wilayah' => ['ACEH', 'SUMUT', 'SUMBAR', 'LAINNYA'],
            'opsi_jenis'   => $this->jenisRepo->allActive(),
            'resource'     => 'lokasi',
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $data = [
            'kode'           => trim((string) $request->post('kode', '')),
            'nama'           => trim((string) $request->post('nama', '')),
            'wilayah'        => strtoupper(trim((string) $request->post('wilayah', 'LAINNYA'))),
            'jenis_pupuk_id' => $request->post('jenis_pupuk_id') !== '' ? (int) $request->post('jenis_pupuk_id') : null,
            'urutan_tampil'  => max(0, (int) $request->post('urutan_tampil', 100)),
            'keterangan'     => trim((string) $request->post('keterangan', '')),
            'is_active'      => $request->post('is_active') !== null ? 1 : 0,
        ];

        Validator::validate($data, [
            'kode'    => 'required|max:20|unique:lokasi,kode,' . $id,
            'nama'    => 'required|max:100',
            'wilayah' => 'required|in:ACEH,SUMUT,SUMBAR,LAINNYA',
        ]);

        $this->service->updateLokasi((int) $id, $data);
        $this->flash('success', 'Lokasi/blok berhasil diperbarui.');
        return $this->redirect(url('/master/lokasi'));
    }

    public function toggle(Request $request, string $id): Response
    {
        $this->service->toggleLokasi((int) $id);
        $this->flash('success', 'Status lokasi berhasil diubah.');
        return $this->redirect(url('/master/lokasi'));
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->service->deleteLokasi((int) $id);
        $this->flash('success', 'Lokasi berhasil dihapus.');
        return $this->redirect(url('/master/lokasi'));
    }
}
