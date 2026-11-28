<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\SatuanRepository;
use App\Services\MasterDataService;

class SatuanController extends Controller
{
    private MasterDataService $service;
    private SatuanRepository $repo;

    public function __construct()
    {
        $this->service = new MasterDataService();
        $this->repo = new SatuanRepository();
    }

    public function index(Request $request): Response
    {
        return $this->view('master.satuan.index', [
            'page_title'  => 'Master Satuan',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Master Data', 'url' => url('/master/jenis-pupuk')],
                ['label' => 'Satuan', 'url' => null],
            ],
            'rows'        => $this->service->getSatuanRows(),
            'resource'    => 'satuan',
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->view('master.satuan.form', [
            'page_title'  => 'Tambah Satuan',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Master Data', 'url' => url('/master/jenis-pupuk')],
                ['label' => 'Satuan', 'url' => url('/master/satuan')],
                ['label' => 'Tambah', 'url' => null],
            ],
            'mode'        => 'create',
            'action_url'  => url('/master/satuan'),
            'item'        => ['id' => null, 'kode' => (string) old('kode', ''), 'nama' => (string) old('nama', '')],
            'resource'    => 'satuan',
        ]);
    }

    public function store(Request $request): Response
    {
        $data = [
            'kode' => trim((string) $request->post('kode', '')),
            'nama' => trim((string) $request->post('nama', '')),
        ];

        Validator::validate($data, [
            'kode' => 'required|max:10|unique:satuan,kode',
            'nama' => 'required|max:30',
        ]);

        $this->service->createSatuan($data);
        $this->flash('success', 'Satuan baru berhasil ditambahkan.');
        return $this->redirect(url('/master/satuan'));
    }

    public function edit(Request $request, string $id): Response
    {
        $item = $this->repo->findById((int) $id);
        if (!$item) {
            $this->flash('error', 'Data satuan tidak ditemukan.');
            return $this->redirect(url('/master/satuan'));
        }

        return $this->view('master.satuan.form', [
            'page_title'  => 'Edit Satuan',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Master Data', 'url' => url('/master/jenis-pupuk')],
                ['label' => 'Satuan', 'url' => url('/master/satuan')],
                ['label' => 'Edit', 'url' => null],
            ],
            'mode'        => 'edit',
            'action_url'  => url('/master/satuan/' . $id . '/update'),
            'item'        => [
                'id'   => $item['id'],
                'kode' => old('kode', $item['kode']),
                'nama' => old('nama', $item['nama']),
            ],
            'resource'    => 'satuan',
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $data = [
            'kode' => trim((string) $request->post('kode', '')),
            'nama' => trim((string) $request->post('nama', '')),
        ];

        Validator::validate($data, [
            'kode' => 'required|max:10|unique:satuan,kode,' . $id,
            'nama' => 'required|max:30',
        ]);

        $this->service->updateSatuan((int) $id, $data);
        $this->flash('success', 'Satuan berhasil diperbarui.');
        return $this->redirect(url('/master/satuan'));
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->service->deleteSatuan((int) $id);
        $this->flash('success', 'Satuan berhasil dihapus.');
        return $this->redirect(url('/master/satuan'));
    }
}
