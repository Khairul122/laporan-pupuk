<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\JenisPupukRepository;
use App\Repositories\SatuanRepository;
use App\Services\MasterDataService;

class JenisPupukController extends Controller
{
    private MasterDataService $service;
    private JenisPupukRepository $repo;
    private SatuanRepository $satuanRepo;

    public function __construct()
    {
        $this->service = new MasterDataService();
        $this->repo = new JenisPupukRepository();
        $this->satuanRepo = new SatuanRepository();
    }

    public function index(Request $request): Response
    {
        return $this->view('master.jenis-pupuk.index', [
            'page_title'  => 'Master Jenis Pupuk',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Master Data', 'url' => url('/master/jenis-pupuk')],
                ['label' => 'Jenis Pupuk', 'url' => null],
            ],
            'rows'        => $this->service->getJenisPupukRows(),
            'resource'    => 'jenis-pupuk',
        ]);
    }

    public function create(Request $request): Response
    {
        $opsiSatuan = array_map(function ($s) {
            return ['id' => (int) $s['id'], 'kode' => (string) $s['kode'], 'nama' => (string) $s['nama']];
        }, $this->satuanRepo->all());

        return $this->view('master.jenis-pupuk.form', [
            'page_title'   => 'Tambah Jenis Pupuk',
            'breadcrumbs'  => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Master Data', 'url' => url('/master/jenis-pupuk')],
                ['label' => 'Tambah', 'url' => null],
            ],
            'mode'         => 'create',
            'action_url'   => url('/master/jenis-pupuk'),
            'item'         => [
                'id'           => null,
                'kode'         => old('kode', ''),
                'nama'         => old('nama', ''),
                'satuan_id'    => old('satuan_id', ''),
                'stok_minimum' => old('stok_minimum', '0'),
                'warna'        => old('warna', '#206bc4'),
                'keterangan'   => old('keterangan', ''),
                'is_active'    => 1,
            ],
            'opsi_satuan'  => $opsiSatuan,
            'resource'     => 'jenis-pupuk',
        ]);
    }

    public function store(Request $request): Response
    {
        $data = [
            'kode'         => trim((string) $request->post('kode', '')),
            'nama'         => trim((string) $request->post('nama', '')),
            'satuan_id'    => (int) $request->post('satuan_id', 0),
            'stok_minimum' => $request->post('stok_minimum', '0'),
            'warna'        => trim((string) $request->post('warna', '#206bc4')),
            'keterangan'   => trim((string) $request->post('keterangan', '')),
            'is_active'    => $request->post('is_active') !== null ? 1 : 0,
        ];

        Validator::validate($data, [
            'kode'      => 'required|max:20|unique:jenis_pupuk,kode',
            'nama'      => 'required|max:100',
            'satuan_id' => 'required|exists:satuan,id',
        ]);

        $this->service->createJenisPupuk($data);
        $this->flash('success', 'Jenis pupuk baru berhasil disimpan.');
        return $this->redirect(url('/master/jenis-pupuk'));
    }

    public function edit(Request $request, string $id): Response
    {
        $item = $this->repo->findById((int) $id);
        if (!$item) {
            $this->flash('error', 'Jenis pupuk tidak ditemukan.');
            return $this->redirect(url('/master/jenis-pupuk'));
        }

        $opsiSatuan = array_map(function ($s) {
            return ['id' => (int) $s['id'], 'kode' => (string) $s['kode'], 'nama' => (string) $s['nama']];
        }, $this->satuanRepo->all());

        return $this->view('master.jenis-pupuk.form', [
            'page_title'   => 'Edit Jenis Pupuk',
            'breadcrumbs'  => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Master Data', 'url' => url('/master/jenis-pupuk')],
                ['label' => 'Edit', 'url' => null],
            ],
            'mode'         => 'edit',
            'action_url'   => url('/master/jenis-pupuk/' . $id . '/update'),
            'item'         => [
                'id'           => $item['id'],
                'kode'         => old('kode', $item['kode']),
                'nama'         => old('nama', $item['nama']),
                'satuan_id'    => old('satuan_id', $item['satuan_id']),
                'stok_minimum' => old('stok_minimum', $item['stok_minimum']),
                'warna'        => old('warna', $item['warna']),
                'keterangan'   => old('keterangan', $item['keterangan']),
                'is_active'    => (int) old('is_active', $item['is_active']),
            ],
            'opsi_satuan'  => $opsiSatuan,
            'resource'     => 'jenis-pupuk',
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $data = [
            'kode'         => trim((string) $request->post('kode', '')),
            'nama'         => trim((string) $request->post('nama', '')),
            'satuan_id'    => (int) $request->post('satuan_id', 0),
            'stok_minimum' => $request->post('stok_minimum', '0'),
            'warna'        => trim((string) $request->post('warna', '#206bc4')),
            'keterangan'   => trim((string) $request->post('keterangan', '')),
            'is_active'    => $request->post('is_active') !== null ? 1 : 0,
        ];

        Validator::validate($data, [
            'kode'      => 'required|max:20|unique:jenis_pupuk,kode,' . $id,
            'nama'      => 'required|max:100',
            'satuan_id' => 'required|exists:satuan,id',
        ]);

        $this->service->updateJenisPupuk((int) $id, $data);
        $this->flash('success', 'Jenis pupuk berhasil diperbarui.');
        return $this->redirect(url('/master/jenis-pupuk'));
    }

    public function toggle(Request $request, string $id): Response
    {
        $this->service->toggleJenisPupuk((int) $id);
        $this->flash('success', 'Status jenis pupuk berhasil diubah.');
        return $this->redirect(url('/master/jenis-pupuk'));
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->service->deleteJenisPupuk((int) $id);
        $this->flash('success', 'Jenis pupuk berhasil dihapus.');
        return $this->redirect(url('/master/jenis-pupuk'));
    }
}
