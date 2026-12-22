<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Domain\Enum\Shift;
use App\Repositories\JenisPupukRepository;
use App\Repositories\KompartemenRepository;
use App\Repositories\StokMasukRepository;
use App\Services\StokMasukService;

class StokMasukController extends Controller
{
    private StokMasukService $service;
    private StokMasukRepository $repo;
    private JenisPupukRepository $jenisRepo;
    private KompartemenRepository $kompRepo;

    public function __construct()
    {
        $this->service = new StokMasukService();
        $this->repo = new StokMasukRepository();
        $this->jenisRepo = new JenisPupukRepository();
        $this->kompRepo = new KompartemenRepository();
    }

    public function index(Request $request): Response
    {
        $filter = [
            'mulai'          => $request->query('mulai') ?: null,
            'selesai'        => $request->query('selesai') ?: null,
            'shift'          => $request->query('shift') ?: null,
            'jenis_pupuk_id' => $request->query('jenis_pupuk_id') ? (int) $request->query('jenis_pupuk_id') : null,
        ];
        $page = max(1, (int) $request->query('page', '1'));

        $paginated = $this->repo->paginate($filter, $page, 25);

        $rows = [];
        foreach ($paginated['data'] as $r) {
            $shift = (string) ($r['shift'] ?? 'DAY');
            $rows[] = [
                'id'               => (int) $r['id'],
                'tanggal_fmt'      => tanggal_indo($r['tanggal'], true),
                'shift'            => $shift,
                'shift_label'      => shift_label($shift),
                'nomor_bukti'      => $r['nomor_bukti'] ?? null,
                'jenis_nama'       => (string) $r['jenis_nama'],
                'kompartemen_nama' => (string) ($r['kompartemen_nama'] ?? '-'),
                'warna'            => (string) ($r['warna'] ?? '#206bc4'),
                'jumlah_fmt'       => format_angka($r['jumlah']),
                'satuan'           => (string) $r['satuan'],
                'sumber'           => $r['sumber'] ?? null,
                'keterangan'       => $r['keterangan'] ?? null,
                'dibuat_oleh'      => (string) $r['dibuat_oleh'],
            ];
        }

        $opsiJenis = array_map(function ($j) {
            return [
                'id'     => (int) $j['id'],
                'kode'   => (string) $j['kode'],
                'nama'   => (string) $j['nama'],
                'satuan' => (string) ($j['satuan_kode'] ?? ''),
            ];
        }, $this->jenisRepo->all());

        $queryParams = array_filter($filter);
        $baseUrl = url('/stok-masuk') . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');

        return $this->view('stok-masuk.index', [
            'page_title'  => 'Stok masuk',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Stok masuk', 'url' => null],
            ],
            'rows'        => $rows,
            'filter'      => $filter,
            'opsi_jenis'  => $opsiJenis,
            'pagination'  => [
                'page'      => $paginated['page'],
                'per_page'  => $paginated['per_page'],
                'total'     => $paginated['total'],
                'last_page' => $paginated['last_page'],
                'base_url'  => $baseUrl,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $opsiJenis = array_map(function ($j) {
            return [
                'id'     => (int) $j['id'],
                'kode'   => (string) $j['kode'],
                'nama'   => (string) $j['nama'],
                'satuan' => (string) ($j['satuan_kode'] ?? ''),
            ];
        }, $this->jenisRepo->allActive());

        return $this->view('stok-masuk.form', [
            'page_title'               => 'Tambah stok masuk',
            'breadcrumbs'              => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Stok masuk', 'url' => url('/stok-masuk')],
                ['label' => 'Tambah', 'url' => null],
            ],
            'mode'                     => 'create',
            'action_url'               => url('/stok-masuk'),
            'item'                     => [
                'id'             => null,
                'tanggal'        => old('tanggal', date('Y-m-d')),
                'shift'          => old('shift', 'DAY'),
                'nomor_bukti'    => old('nomor_bukti', ''),
                'jenis_pupuk_id' => old('jenis_pupuk_id', ''),
                'kompartemen_id' => old('kompartemen_id', ''),
                'jumlah'         => old('jumlah', ''),
                'sumber'         => old('sumber', ''),
                'keterangan'     => old('keterangan', ''),
            ],
            'opsi_jenis'               => $opsiJenis,
            'opsi_shift'               => Shift::opsi(),
            'opsi_kompartemen_by_jenis'=> $this->kompRepo->allGroupedByJenis(),
        ]);
    }

    public function store(Request $request): Response
    {
        $data = [
            'tanggal'        => (string) $request->post('tanggal', ''),
            'shift'          => strtoupper(trim((string) $request->post('shift', 'DAY'))),
            'nomor_bukti'    => trim((string) $request->post('nomor_bukti', '')),
            'jenis_pupuk_id' => (int) $request->post('jenis_pupuk_id', 0),
            'kompartemen_id' => (int) $request->post('kompartemen_id', 0),
            'jumlah'         => $request->post('jumlah', ''),
            'sumber'         => trim((string) $request->post('sumber', '')),
            'keterangan'     => trim((string) $request->post('keterangan', '')),
        ];

        Validator::validate($data, [
            'tanggal'        => 'required|date|max_date:today',
            'shift'          => 'required|in:DAY,NIGHT',
            'jenis_pupuk_id' => 'required|exists:jenis_pupuk,id',
            'kompartemen_id' => 'required|exists:stok_kompartemen,id',
            'jumlah'         => 'required|jumlah',
            'nomor_bukti'    => 'nullable|max:50',
            'sumber'         => 'nullable|max:150',
            'keterangan'     => 'nullable|max:255',
        ]);

        $this->flash('sorot', [$this->service->create($data, (int) Auth::id())]);
        $this->flash('success', 'Penerimaan stok pupuk berhasil dicatat.');
        return $this->redirect(url('/stok-masuk'));
    }

    public function edit(Request $request, string $id): Response
    {
        $item = $this->repo->findById((int) $id);
        if (!$item) {
            $this->flash('error', 'Data stok masuk tidak ditemukan.');
            return $this->redirect(url('/stok-masuk'));
        }

        $opsiJenis = array_map(function ($j) {
            return [
                'id'     => (int) $j['id'],
                'kode'   => (string) $j['kode'],
                'nama'   => (string) $j['nama'],
                'satuan' => (string) ($j['satuan_kode'] ?? ''),
            ];
        }, $this->jenisRepo->allActive());

        return $this->view('stok-masuk.form', [
            'page_title'               => 'Ubah stok masuk',
            'breadcrumbs'              => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Stok masuk', 'url' => url('/stok-masuk')],
                ['label' => 'Edit', 'url' => null],
            ],
            'mode'                     => 'edit',
            'action_url'               => url('/stok-masuk/' . $id . '/update'),
            'item'                     => [
                'id'             => $item['id'],
                'tanggal'        => old('tanggal', $item['tanggal']),
                'shift'          => old('shift', $item['shift'] ?? 'DAY'),
                'nomor_bukti'    => old('nomor_bukti', $item['nomor_bukti'] ?? ''),
                'jenis_pupuk_id' => old('jenis_pupuk_id', $item['jenis_pupuk_id']),
                'kompartemen_id' => old('kompartemen_id', $item['kompartemen_id'] ?? ''),
                'jumlah'         => old('jumlah', $item['jumlah']),
                'sumber'         => old('sumber', $item['sumber'] ?? ''),
                'keterangan'     => old('keterangan', $item['keterangan'] ?? ''),
            ],
            'opsi_jenis'               => $opsiJenis,
            'opsi_shift'               => Shift::opsi(),
            'opsi_kompartemen_by_jenis'=> $this->kompRepo->allGroupedByJenis(),
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $data = [
            'tanggal'        => (string) $request->post('tanggal', ''),
            'shift'          => strtoupper(trim((string) $request->post('shift', 'DAY'))),
            'nomor_bukti'    => trim((string) $request->post('nomor_bukti', '')),
            'jenis_pupuk_id' => (int) $request->post('jenis_pupuk_id', 0),
            'kompartemen_id' => (int) $request->post('kompartemen_id', 0),
            'jumlah'         => $request->post('jumlah', ''),
            'sumber'         => trim((string) $request->post('sumber', '')),
            'keterangan'     => trim((string) $request->post('keterangan', '')),
        ];

        Validator::validate($data, [
            'tanggal'        => 'required|date|max_date:today',
            'shift'          => 'required|in:DAY,NIGHT',
            'jenis_pupuk_id' => 'required|exists:jenis_pupuk,id',
            'kompartemen_id' => 'required|exists:stok_kompartemen,id',
            'jumlah'         => 'required|jumlah',
            'nomor_bukti'    => 'nullable|max:50',
            'sumber'         => 'nullable|max:150',
            'keterangan'     => 'nullable|max:255',
        ]);

        $this->service->update((int) $id, $data, (int) Auth::id());
        $this->flash('sorot', [(int) $id]);
        $this->flash('success', 'Data stok masuk berhasil diperbarui.');
        return $this->redirect(url('/stok-masuk'));
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->service->delete((int) $id);
        $this->flash('success', 'Data stok masuk berhasil dihapus.');
        return $this->redirect(url('/stok-masuk'));
    }
}
