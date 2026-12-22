<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Domain\Enum\Shift;
use App\Repositories\JenisPupukRepository;
use App\Repositories\LoadingKapalRepository;
use App\Repositories\PengaturanRepository;
use App\Services\LoadingKapalService;

class LoadingKapalController extends Controller
{
    private LoadingKapalService $service;
    private LoadingKapalRepository $repo;
    private JenisPupukRepository $jenisRepo;
    private PengaturanRepository $pengaturanRepo;

    public function __construct()
    {
        $this->service = new LoadingKapalService();
        $this->repo = new LoadingKapalRepository();
        $this->jenisRepo = new JenisPupukRepository();
        $this->pengaturanRepo = new PengaturanRepository();
    }

    public function index(Request $request): Response
    {
        $filter = [
            'status' => $request->query('status') ?: null,
            'q'      => $request->query('q') ?: null,
        ];

        return $this->view('kapal.index', [
            'page_title'  => 'Loading kapal',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Loading kapal', 'url' => null],
            ],
            'rows'        => $this->service->getIndexRows($filter),
            'filter'      => $filter,
            'is_admin'    => Auth::isAdmin(),
        ]);
    }

    public function create(Request $request): Response
    {
        $pengaturan = $this->pengaturanRepo->get();
        $opsiJenis = array_map(fn($j) => [
            'id'   => (int) $j['id'],
            'kode' => (string) $j['kode'],
            'nama' => (string) $j['nama'],
        ], $this->jenisRepo->allActive());

        return $this->view('kapal.form', [
            'page_title'  => 'Tambah pengapalan',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Loading kapal', 'url' => url('/kapal')],
                ['label' => 'Tambah', 'url' => null],
            ],
            'mode'        => 'create',
            'action_url'  => url('/kapal'),
            'item'        => [
                'id'              => null,
                'jenis_pupuk_id'  => (int) old('jenis_pupuk_id', $opsiJenis[0]['id'] ?? 1),
                'nama_kapal'      => old('nama_kapal', ''),
                'party_ton'       => old('party_ton', ''),
                'gudang_tujuan'   => old('gudang_tujuan', ''),
                'dermaga'         => old('dermaga', $pengaturan['dermaga_default'] ?? 'DERMAGA TUKS II PIM'),
                'tanggal_mulai'   => old('tanggal_mulai', date('Y-m-d')),
                'muat_awal_ton'   => old('muat_awal_ton', '0'),
                'tanggal_selesai' => old('tanggal_selesai', ''),
                'status'          => old('status', 'CONTINUED'),
                'keterangan'      => old('keterangan', ''),
            ],
            'opsi_jenis'  => $opsiJenis,
        ]);
    }

    public function store(Request $request): Response
    {
        $data = [
            'jenis_pupuk_id'  => (int) $request->post('jenis_pupuk_id', 0),
            'nama_kapal'      => trim((string) $request->post('nama_kapal', '')),
            'party_ton'       => $request->post('party_ton', ''),
            'gudang_tujuan'   => trim((string) $request->post('gudang_tujuan', '')),
            'dermaga'         => trim((string) $request->post('dermaga', 'DERMAGA TUKS II PIM')),
            'tanggal_mulai'   => (string) $request->post('tanggal_mulai', ''),
            'muat_awal_ton'   => trim((string) $request->post('muat_awal_ton', '0')),
            'tanggal_selesai' => (string) $request->post('tanggal_selesai', ''),
            'status'          => strtoupper(trim((string) $request->post('status', 'CONTINUED'))),
            'keterangan'      => trim((string) $request->post('keterangan', '')),
        ];

        Validator::validate($data, [
            'jenis_pupuk_id' => 'required|exists:jenis_pupuk,id',
            'nama_kapal'     => 'required|max:100',
            'party_ton'      => 'required|jumlah',
            'gudang_tujuan'  => 'required|max:150',
            'dermaga'        => 'required|max:100',
            'tanggal_mulai'  => 'required|date',
            'status'         => 'required|in:CONTINUED,FINISHED',
        ]);

        $id = $this->service->createKapal($data, (int) Auth::id());
        $this->flash('success', 'Data pengapalan berhasil ditambahkan.');
        return $this->redirect(url('/kapal/' . $id));
    }

    public function edit(Request $request, string $id): Response
    {
        $item = $this->repo->findById((int) $id);
        if (!$item) {
            $this->flash('error', 'Data loading kapal tidak ditemukan.');
            return $this->redirect(url('/kapal'));
        }

        $opsiJenis = array_map(fn($j) => [
            'id'   => (int) $j['id'],
            'kode' => (string) $j['kode'],
            'nama' => (string) $j['nama'],
        ], $this->jenisRepo->allActive());

        return $this->view('kapal.form', [
            'page_title'  => 'Ubah pengapalan',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Loading kapal', 'url' => url('/kapal')],
                ['label' => 'Edit', 'url' => null],
            ],
            'mode'        => 'edit',
            'action_url'  => url('/kapal/' . $id . '/update'),
            'item'        => [
                'id'              => (int) $item['id'],
                'jenis_pupuk_id'  => (int) old('jenis_pupuk_id', $item['jenis_pupuk_id']),
                'nama_kapal'      => old('nama_kapal', $item['nama_kapal']),
                'party_ton'       => old('party_ton', $item['party_ton']),
                'gudang_tujuan'   => old('gudang_tujuan', $item['gudang_tujuan']),
                'dermaga'         => old('dermaga', $item['dermaga']),
                'tanggal_mulai'   => old('tanggal_mulai', $item['tanggal_mulai']),
                'muat_awal_ton'   => old('muat_awal_ton', $item['muat_awal_ton']),
                'tanggal_selesai' => old('tanggal_selesai', $item['tanggal_selesai'] ?? ''),
                'status'          => old('status', $item['status']),
                'keterangan'      => old('keterangan', $item['keterangan'] ?? ''),
            ],
            'opsi_jenis'  => $opsiJenis,
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $data = [
            'jenis_pupuk_id'  => (int) $request->post('jenis_pupuk_id', 0),
            'nama_kapal'      => trim((string) $request->post('nama_kapal', '')),
            'party_ton'       => $request->post('party_ton', ''),
            'gudang_tujuan'   => trim((string) $request->post('gudang_tujuan', '')),
            'dermaga'         => trim((string) $request->post('dermaga', 'DERMAGA TUKS II PIM')),
            'tanggal_mulai'   => (string) $request->post('tanggal_mulai', ''),
            'muat_awal_ton'   => trim((string) $request->post('muat_awal_ton', '0')),
            'tanggal_selesai' => (string) $request->post('tanggal_selesai', ''),
            'status'          => strtoupper(trim((string) $request->post('status', 'CONTINUED'))),
            'keterangan'      => trim((string) $request->post('keterangan', '')),
        ];

        Validator::validate($data, [
            'jenis_pupuk_id' => 'required|exists:jenis_pupuk,id',
            'nama_kapal'     => 'required|max:100',
            'party_ton'      => 'required|jumlah',
            'gudang_tujuan'  => 'required|max:150',
            'dermaga'        => 'required|max:100',
            'tanggal_mulai'  => 'required|date',
            'status'         => 'required|in:CONTINUED,FINISHED',
        ]);

        $this->service->updateKapal((int) $id, $data, (int) Auth::id());
        $this->flash('success', 'Data pengapalan berhasil diperbarui.');
        return $this->redirect(url('/kapal/' . $id));
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->service->deleteKapal((int) $id);
        $this->flash('success', 'Data loading kapal berhasil dihapus.');
        return $this->redirect(url('/kapal'));
    }

    public function show(Request $request, string $id): Response
    {
        $authUser = Auth::user();
        $isKaryawan = Auth::isKaryawan();
        $today = date('Y-m-d');
        $showData = $this->service->getShowData((int) $id, $authUser);

        $defaultKompId = !empty($showData['opsi_kompartemen']) ? (int) $showData['opsi_kompartemen'][0]['id'] : 0;

        return $this->view('kapal.show', [
            'page_title'       => $showData['kapal']['nama_kapal'],
            'breadcrumbs'      => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Loading kapal', 'url' => url('/kapal')],
                ['label' => $showData['kapal']['nama_kapal'], 'url' => null],
            ],
            'kapal'            => $showData['kapal'],
            'muat_rows'        => $showData['muat_rows'],
            'opsi_kompartemen' => $showData['opsi_kompartemen'],
            'opsi_shift'       => Shift::opsi(),
            'is_admin'         => Auth::isAdmin(),
            'form_muat'        => [
                'action_url'       => url('/kapal/' . $id . '/muat'),
                'tanggal'          => old('tanggal', $today),
                'shift'            => old('shift', 'DAY'),
                'kompartemen_id'   => (int) old('kompartemen_id', $defaultKompId),
                'muat_ton'         => old('muat_ton', ''),
                'petugas'          => old('petugas', $authUser['nama'] ?? ''),
                'keterangan'       => old('keterangan', ''),
                'tanggal_terkunci' => $isKaryawan,
                'tanggal_max'      => $today,
            ],
        ]);
    }

    public function storeMuat(Request $request, string $id): Response
    {
        $authUser = Auth::user();
        $isKaryawan = Auth::isKaryawan();
        $today = date('Y-m-d');

        $data = [
            'tanggal'        => $isKaryawan ? $today : (string) $request->post('tanggal', $today),
            'shift'          => strtoupper(trim((string) $request->post('shift', 'DAY'))),
            'kompartemen_id' => (int) $request->post('kompartemen_id', 0),
            'muat_ton'       => $request->post('muat_ton', ''),
            'petugas'        => trim((string) $request->post('petugas', '')),
            'keterangan'     => trim((string) $request->post('keterangan', '')),
        ];

        Validator::validate($data, [
            'tanggal'        => 'required|date|max_date:today',
            'shift'          => 'required|in:DAY,NIGHT',
            'kompartemen_id' => 'required|exists:stok_kompartemen,id',
            'muat_ton'       => 'required|jumlah',
            'petugas'        => 'required|max:100',
            'keterangan'     => 'nullable|max:255',
        ]);

        $this->flash('sorot', [$this->service->storeMuat((int) $id, $data, $authUser)]);
        $this->flash('success', 'Sesi muat kapal berhasil dicatat.');
        return $this->redirect(url('/kapal/' . $id));
    }

    public function updateMuat(Request $request, string $muatId): Response
    {
        $authUser = Auth::user();
        $isKaryawan = Auth::isKaryawan();
        $today = date('Y-m-d');

        $data = [
            'tanggal'        => $isKaryawan ? $today : (string) $request->post('tanggal', $today),
            'shift'          => strtoupper(trim((string) $request->post('shift', 'DAY'))),
            'kompartemen_id' => (int) $request->post('kompartemen_id', 0),
            'muat_ton'       => $request->post('muat_ton', ''),
            'petugas'        => trim((string) $request->post('petugas', '')),
            'keterangan'     => trim((string) $request->post('keterangan', '')),
        ];

        Validator::validate($data, [
            'tanggal'        => 'required|date|max_date:today',
            'shift'          => 'required|in:DAY,NIGHT',
            'kompartemen_id' => 'required|exists:stok_kompartemen,id',
            'muat_ton'       => 'required|jumlah',
            'petugas'        => 'required|max:100',
            'keterangan'     => 'nullable|max:255',
        ]);

        $kapalId = $this->service->updateMuat((int) $muatId, $data, $authUser);
        $this->flash('sorot', [(int) $muatId]);
        $this->flash('success', 'Sesi muat kapal berhasil diperbarui.');
        return $this->redirect(url('/kapal/' . $kapalId));
    }

    public function destroyMuat(Request $request, string $muatId): Response
    {
        $kapalId = $this->service->deleteMuat((int) $muatId, Auth::user());
        $this->flash('success', 'Sesi muat kapal berhasil dihapus.');
        return $this->redirect(url('/kapal/' . $kapalId));
    }
}
