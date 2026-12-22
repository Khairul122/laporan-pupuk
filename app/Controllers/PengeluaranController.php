<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Domain\Enum\KategoriPengeluaran;
use App\Domain\Enum\Shift;
use App\Domain\Exception\ValidationException;
use App\Domain\Policy\PengeluaranPolicy;
use App\Domain\ValueObject\Jumlah;
use App\Repositories\JenisPupukRepository;
use App\Repositories\KompartemenRepository;
use App\Repositories\LokasiRepository;
use App\Repositories\PengeluaranRepository;
use App\Repositories\StokRepository;
use App\Services\PengeluaranService;

class PengeluaranController extends Controller
{
    private const MAKS_BARIS = 60;

    private PengeluaranService $service;
    private PengeluaranRepository $repo;
    private JenisPupukRepository $jenisRepo;
    private KompartemenRepository $kompRepo;
    private LokasiRepository $lokasiRepo;
    private StokRepository $stokRepo;

    public function __construct()
    {
        $this->service = new PengeluaranService();
        $this->repo = new PengeluaranRepository();
        $this->jenisRepo = new JenisPupukRepository();
        $this->kompRepo = new KompartemenRepository();
        $this->lokasiRepo = new LokasiRepository();
        $this->stokRepo = new StokRepository();
    }

    public function index(Request $request): Response
    {
        $filter = [
            'mulai'          => $request->query('mulai') ?: null,
            'selesai'        => $request->query('selesai') ?: null,
            'shift'          => $request->query('shift') ?: null,
            'kategori'       => $request->query('kategori') ?: null,
            'jenis_pupuk_id' => $request->query('jenis_pupuk_id') ? (int) $request->query('jenis_pupuk_id') : null,
            'lokasi_id'      => $request->query('lokasi_id') ? (int) $request->query('lokasi_id') : null,
            'q'              => $request->query('q') ?: null,
        ];
        $page = max(1, (int) $request->query('page', '1'));

        $paginated = $this->repo->paginate($filter, $page, 25);
        $authUser = Auth::user();

        $rows = [];
        foreach ($paginated['data'] as $r) {
            $katKode = (string) ($r['kategori_pengeluaran'] ?? 'PINDAH_STOK_TRUK');
            $shiftKode = (string) ($r['shift'] ?? 'DAY');
            $rows[] = [
                'id'               => (int) $r['id'],
                'tanggal'          => (string) $r['tanggal'],
                'tanggal_fmt'      => tanggal_indo($r['tanggal'], true),
                'shift'            => $shiftKode,
                'shift_label'      => shift_label($shiftKode),
                'jenis_kode'       => (string) $r['jenis_kode'],
                'jenis_nama'       => (string) $r['jenis_nama'],
                'kompartemen_nama' => (string) ($r['kompartemen_nama'] ?? '-'),
                'warna'            => (string) ($r['warna'] ?? '#206bc4'),
                'jumlah'           => (string) $r['jumlah'],
                'jumlah_fmt'       => format_angka($r['jumlah']),
                'satuan'           => (string) $r['satuan'],
                'lokasi_kode'      => (string) $r['lokasi_kode'],
                'lokasi_nama'      => (string) $r['lokasi_nama'],
                'wilayah'          => (string) ($r['wilayah'] ?? 'LAINNYA'),
                'kategori_kode'    => $katKode,
                'kategori_label'   => KategoriPengeluaran::labelFor($katKode),
                'jumlah_truk'      => (int) ($r['jumlah_truk'] ?? 0),
                'keperluan'        => (string) $r['keperluan'],
                'petugas'          => (string) $r['petugas'],
                'keterangan'       => $r['keterangan'] ?? null,
                'dibuat_oleh'      => (string) $r['dibuat_oleh'],
                'dibuat_pada_fmt'  => tanggal_indo(substr((string) $r['created_at'], 0, 10), true) . ' ' . substr((string) $r['created_at'], 11, 5),
                'can_edit'         => PengeluaranPolicy::canEdit($authUser, $r),
                'can_delete'       => PengeluaranPolicy::canDelete($authUser, $r),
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

        $opsiLokasi = array_map(function ($l) {
            return [
                'id'   => (int) $l['id'],
                'kode' => (string) $l['kode'],
                'nama' => (string) $l['nama'],
            ];
        }, $this->lokasiRepo->all());

        $totalPerJenisRaw = $this->repo->sumTotalPerJenis($filter);
        $totalPerJenis = array_map(function ($t) {
            return [
                'kode'      => (string) $t['kode'],
                'nama'      => (string) $t['nama'],
                'total_fmt' => format_angka($t['total']),
                'satuan'    => (string) $t['satuan'],
            ];
        }, $totalPerJenisRaw);

        $queryParams = array_filter($filter);
        $baseUrl = url('/pengeluaran') . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');

        return $this->view('pengeluaran.index', [
            'page_title'      => 'Pengeluaran',
            'breadcrumbs'     => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Pengeluaran', 'url' => null],
            ],
            'rows'            => $rows,
            'filter'          => $filter,
            'opsi_jenis'      => $opsiJenis,
            'opsi_lokasi'     => $opsiLokasi,
            'total_per_jenis' => $totalPerJenis,
            'pagination'      => [
                'page'      => $paginated['page'],
                'per_page'  => $paginated['per_page'],
                'total'     => $paginated['total'],
                'last_page' => $paginated['last_page'],
                'base_url'  => $baseUrl,
            ],
            'can_export'      => Auth::isAdmin(),
        ]);
    }

    public function harian(Request $request): Response
    {
        $kompartemen = $this->kompRepo->allGroupedByJenis();
        $jenisAktif = $this->jenisRepo->allActive();
        usort($jenisAktif, fn (array $a, array $b): int => (int) $a['id'] <=> (int) $b['id']);
        $grup = [];
        foreach ($jenisAktif as $j) {
            if (!empty($kompartemen[(int) $j['id']])) {
                $grup[] = ['kode' => (string) $j['kode'], 'kompartemen' => $kompartemen[(int) $j['id']]];
            }
        }

        $kodeJenis = array_column($jenisAktif, 'kode', 'id');
        $lokasi = [];
        foreach ($this->lokasiRepo->allActive() as $l) {
            $lokasi[LokasiRepository::kunci((string) $l['nama'])] ??= [
                'nama'    => (string) $l['nama'],
                'wilayah' => (string) $l['wilayah'],
                'jenis'   => (string) ($kodeJenis[(int) $l['jenis_pupuk_id']] ?? ''),
            ];
        }

        $baris = old('baris', []);
        return $this->view('pengeluaran.harian', [
            'page_title'       => 'Input harian',
            'breadcrumbs'      => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Pengeluaran', 'url' => url('/pengeluaran')],
                ['label' => 'Input harian', 'url' => null],
            ],
            'tanggal'          => (string) old('tanggal', date('Y-m-d')),
            'shift'            => (string) old('shift', 'DAY'),
            'petugas'          => (string) old('petugas', Auth::user()['nama'] ?? ''),
            'baris'            => is_array($baris) ? array_values($baris) : [],
            'grup'             => $grup,
            'lokasi'           => $lokasi,
            'opsi_shift'       => Shift::opsi(),
            'opsi_kategori'    => KategoriPengeluaran::opsiHarian(),
            'tanggal_terkunci' => Auth::isKaryawan(),
            'tanggal_max'      => date('Y-m-d'),
            'maks_baris'       => self::MAKS_BARIS,
        ]);
    }

    public function storeHarian(Request $request): Response
    {
        $kepala = [
            'tanggal' => Auth::isKaryawan() ? date('Y-m-d') : (string) $request->post('tanggal', ''),
            'shift'   => strtoupper(trim((string) $request->post('shift', ''))),
            'petugas' => trim((string) $request->post('petugas', '')),
        ];
        Validator::validate($kepala, [
            'tanggal' => 'required|date|max_date:today',
            'shift'   => 'required|in:DAY,NIGHT',
            'petugas' => 'required|max:100',
        ]);

        $input = $request->post('baris', []);
        $rows = $this->bacaBaris(is_array($input) ? array_values($input) : [], $kepala);
        $ids = $this->service->createMany($rows, Auth::user());

        $this->flash('sorot', $ids);
        $this->flash('success', count($ids) . " baris pengeluaran berhasil disimpan. Periksa daftarnya, lalu cetak Daily Stock.");
        return $this->redirect(url('/pengeluaran') . '?' . http_build_query([
            'mulai' => $kepala['tanggal'], 'selesai' => $kepala['tanggal'], 'shift' => $kepala['shift'],
        ]));
    }

    private function bacaBaris(array $input, array $kepala): array
    {
        if (count($input) > self::MAKS_BARIS) {
            throw new ValidationException(['baris-0-lokasi' => ['Maksimal ' . self::MAKS_BARIS . ' baris sekali simpan.']]);
        }

        $lokasi = [];
        foreach ($this->lokasiRepo->allActive() as $l) {
            $lokasi[LokasiRepository::kunci((string) $l['nama'])] ??= $l;
        }
        $jenisKomp = [];
        foreach ($this->kompRepo->allActive() as $k) {
            $jenisKomp[(int) $k['id']] = (int) $k['jenis_pupuk_id'];
        }

        $rows = [];
        $errors = [];
        foreach ($input as $i => $b) {
            $b = array_map(fn (mixed $v): string => is_scalar($v) ? trim((string) $v) : '', is_array($b) ? $b : []);
            $nama = $b['lokasi'] ?? '';
            $jumlah = $b['jumlah'] ?? '';
            $truk = $b['truk'] ?? '';
            if ($nama === '' && $jumlah === '' && $truk === '') {
                continue;
            }

            $no = 'Baris ' . ($i + 1) . ': ';
            $tujuan = $lokasi[LokasiRepository::kunci($nama)] ?? null;
            $kompId = (int) ($b['kompartemen'] ?? 0);
            $kategori = $b['kategori'] ?? '';

            if ($nama === '') {
                $errors["baris-{$i}-lokasi"] = [$no . 'lokasi belum diisi.'];
            } elseif (!$tujuan) {
                $errors["baris-{$i}-lokasi"] = [$no . "lokasi \"{$nama}\" belum terdaftar." . $this->saranLokasi($nama, $lokasi)];
            }
            $angka = Jumlah::normalize($jumlah);
            if ($angka === null || bccomp($angka, '0.00', 2) <= 0 || bccomp($angka, '9999999999.99', 2) > 0) {
                $errors["baris-{$i}-jumlah"] = [$no . 'jumlah harus berupa angka lebih dari 0.'];
            }
            if ($truk !== '' && (!ctype_digit($truk) || (int) $truk > 9999)) {
                $errors["baris-{$i}-truk"] = [$no . 'jumlah truk harus angka bulat.'];
            }
            if (!isset($jenisKomp[$kompId])) {
                $errors["baris-{$i}-kompartemen"] = [$no . 'pilih asal stok.'];
            }
            if (!in_array($kategori, array_column(KategoriPengeluaran::opsiHarian(), 'value'), true)) {
                $errors["baris-{$i}-kategori"] = [$no . 'pilih kategori.'];
            }
            if (!$tujuan || $errors) {
                continue;
            }

            $rows[$i] = $kepala + [
                'jenis_pupuk_id'       => $jenisKomp[$kompId],
                'kompartemen_id'       => $kompId,
                'kategori_pengeluaran' => $kategori,
                'jumlah'               => $jumlah,
                'jumlah_truk'          => (int) $truk,
                'lokasi_id'            => (int) $tujuan['id'],
                'keperluan'            => KategoriPengeluaran::labelFor($kategori) . ' - ' . $tujuan['nama'],
                'keterangan'           => '',
            ];
        }

        if ($errors) {
            throw new ValidationException($errors);
        }
        if (!$rows) {
            throw new ValidationException(['baris-0-lokasi' => ['Isi minimal satu baris.']]);
        }
        return $rows;
    }

    private function saranLokasi(string $nama, array $lokasi): string
    {
        $kunci = LokasiRepository::kunci(mb_substr($nama, 0, 100));
        $terdekat = null;
        $jarak = 4;
        foreach ($lokasi as $k => $l) {
            $d = levenshtein($kunci, (string) $k);
            if ($d < $jarak) {
                [$jarak, $terdekat] = [$d, (string) $l['nama']];
            }
        }
        return $terdekat !== null ? " Maksudnya {$terdekat}?" : ' Pilih dari daftar atau minta admin menambahkannya.';
    }

    public function create(Request $request): Response
    {
        $authUser = Auth::user();
        $isKaryawan = Auth::isKaryawan();
        $today = date('Y-m-d');

        $activeJenis = $this->jenisRepo->allActive();
        $opsiJenis = [];
        foreach ($activeJenis as $j) {
            $jid = (int) $j['id'];
            $sisa = $this->stokRepo->getSisa($jid);
            $opsiJenis[] = [
                'id'       => $jid,
                'kode'     => (string) $j['kode'],
                'nama'     => (string) $j['nama'],
                'satuan'   => (string) ($j['satuan_kode'] ?? ''),
                'sisa'     => $sisa,
                'sisa_fmt' => format_angka($sisa),
            ];
        }

        $opsiLokasi = array_map(function ($l) {
            return [
                'id'             => (int) $l['id'],
                'kode'           => (string) $l['kode'],
                'nama'           => (string) $l['nama'],
                'wilayah'        => (string) ($l['wilayah'] ?? 'LAINNYA'),
                'jenis_pupuk_id' => !empty($l['jenis_pupuk_id']) ? (int) $l['jenis_pupuk_id'] : null,
            ];
        }, $this->lokasiRepo->allActive());

        $opsiKategoriByJenis = [];
        foreach ($activeJenis as $j) {
            $opsiKategoriByJenis[(int) $j['id']] = KategoriPengeluaran::opsiForJenis((string) $j['kode']);
        }

        return $this->view('pengeluaran.form', [
            'page_title'               => 'Catat pengeluaran',
            'breadcrumbs'              => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Pengeluaran', 'url' => url('/pengeluaran')],
                ['label' => 'Input', 'url' => null],
            ],
            'mode'                     => 'create',
            'action_url'               => url('/pengeluaran'),
            'item'                     => [
                'id'                   => null,
                'tanggal'              => old('tanggal', $today),
                'shift'                => old('shift', 'DAY'),
                'jenis_pupuk_id'       => old('jenis_pupuk_id', ''),
                'kompartemen_id'       => old('kompartemen_id', ''),
                'kategori_pengeluaran' => old('kategori_pengeluaran', 'PINDAH_STOK_TRUK'),
                'jumlah'               => old('jumlah', ''),
                'jumlah_truk'          => old('jumlah_truk', '0'),
                'lokasi_id'            => old('lokasi_id', ''),
                'keperluan'            => old('keperluan', ''),
                'petugas'              => old('petugas', $authUser['nama'] ?? ''),
                'keterangan'           => old('keterangan', ''),
            ],
            'opsi_jenis'               => $opsiJenis,
            'opsi_lokasi'              => $opsiLokasi,
            'opsi_shift'               => Shift::opsi(),
            'opsi_kompartemen_by_jenis'=> $this->kompRepo->allGroupedByJenis(),
            'opsi_kategori_by_jenis'   => $opsiKategoriByJenis,
            'tanggal_terkunci'         => $isKaryawan,
            'tanggal_max'              => $today,
            'stok_api_url'             => url('/api/stok/'),
        ]);
    }

    public function store(Request $request): Response
    {
        $authUser = Auth::user();
        $isKaryawan = Auth::isKaryawan();
        $today = date('Y-m-d');

        $tanggalInput = $isKaryawan ? $today : (string) $request->post('tanggal', $today);

        $data = [
            'tanggal'              => $tanggalInput,
            'shift'                => strtoupper(trim((string) $request->post('shift', 'DAY'))),
            'jenis_pupuk_id'       => (int) $request->post('jenis_pupuk_id', 0),
            'kompartemen_id'       => (int) $request->post('kompartemen_id', 0),
            'kategori_pengeluaran' => strtoupper(trim((string) $request->post('kategori_pengeluaran', 'PINDAH_STOK_TRUK'))),
            'jumlah'               => $request->post('jumlah', ''),
            'jumlah_truk'          => max(0, (int) $request->post('jumlah_truk', 0)),
            'lokasi_id'            => (int) $request->post('lokasi_id', 0),
            'keperluan'            => trim((string) $request->post('keperluan', '')),
            'petugas'              => trim((string) $request->post('petugas', '')),
            'keterangan'           => trim((string) $request->post('keterangan', '')),
        ];

        Validator::validate($data, [
            'tanggal'              => 'required|date|max_date:today',
            'shift'                => 'required|in:DAY,NIGHT',
            'jenis_pupuk_id'       => 'required|exists:jenis_pupuk,id',
            'kompartemen_id'       => 'required|exists:stok_kompartemen,id',
            'kategori_pengeluaran' => 'required|in:MITRA_BISNIS,PINDAH_STOK_TRUK,PINDAH_STOK_KAPAL,PROMOSI',
            'jumlah'               => 'required|jumlah',
            'lokasi_id'            => 'required|exists:lokasi,id',
            'keperluan'            => 'required|max:255',
            'petugas'              => 'required|max:100',
            'keterangan'           => 'nullable|max:500',
        ]);

        $this->flash('sorot', [$this->service->create($data, $authUser)]);
        $this->flash('success', 'Pengeluaran pupuk berhasil dicatat.');
        return $this->redirect(url('/pengeluaran'));
    }

    public function edit(Request $request, string $id): Response
    {
        $item = $this->repo->findById((int) $id);
        if (!$item) {
            $this->flash('error', 'Data pengeluaran tidak ditemukan.');
            return $this->redirect(url('/pengeluaran'));
        }

        $authUser = Auth::user();
        if (!PengeluaranPolicy::canEdit($authUser, $item)) {
            $this->flash('error', 'Anda tidak berhak mengedit data pengeluaran ini.');
            return $this->redirect(url('/pengeluaran'));
        }

        $isKaryawan = Auth::isKaryawan();
        $today = date('Y-m-d');

        $activeJenis = $this->jenisRepo->all();
        $opsiJenis = [];
        foreach ($activeJenis as $j) {
            if ($j['is_active'] || (int) $j['id'] === (int) $item['jenis_pupuk_id']) {
                $jid = (int) $j['id'];
                $sisa = $this->stokRepo->getSisa($jid);
                $opsiJenis[] = [
                    'id'       => $jid,
                    'kode'     => (string) $j['kode'],
                    'nama'     => (string) $j['nama'],
                    'satuan'   => (string) ($j['satuan_kode'] ?? ''),
                    'sisa'     => $sisa,
                    'sisa_fmt' => format_angka($sisa),
                ];
            }
        }

        $activeLokasi = $this->lokasiRepo->all();
        $opsiLokasi = [];
        foreach ($activeLokasi as $l) {
            if ($l['is_active'] || (int) $l['id'] === (int) $item['lokasi_id']) {
                $opsiLokasi[] = [
                    'id'             => (int) $l['id'],
                    'kode'           => (string) $l['kode'],
                    'nama'           => (string) $l['nama'],
                    'wilayah'        => (string) ($l['wilayah'] ?? 'LAINNYA'),
                    'jenis_pupuk_id' => !empty($l['jenis_pupuk_id']) ? (int) $l['jenis_pupuk_id'] : null,
                ];
            }
        }

        $opsiKategoriByJenis = [];
        foreach ($activeJenis as $j) {
            $opsiKategoriByJenis[(int) $j['id']] = KategoriPengeluaran::opsiForJenis((string) $j['kode']);
        }

        return $this->view('pengeluaran.form', [
            'page_title'               => 'Ubah pengeluaran',
            'breadcrumbs'              => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Pengeluaran', 'url' => url('/pengeluaran')],
                ['label' => 'Edit', 'url' => null],
            ],
            'mode'                     => 'edit',
            'stok_lama'                => ['kompartemen_id' => (int) $item['kompartemen_id'], 'jumlah' => (string) $item['jumlah']],
            'action_url'               => url('/pengeluaran/' . $id . '/update'),
            'item'                     => [
                'id'                   => $item['id'],
                'tanggal'              => old('tanggal', $item['tanggal']),
                'shift'                => old('shift', $item['shift'] ?? 'DAY'),
                'jenis_pupuk_id'       => old('jenis_pupuk_id', $item['jenis_pupuk_id']),
                'kompartemen_id'       => old('kompartemen_id', $item['kompartemen_id'] ?? ''),
                'kategori_pengeluaran' => old('kategori_pengeluaran', $item['kategori_pengeluaran'] ?? 'PINDAH_STOK_TRUK'),
                'jumlah'               => old('jumlah', $item['jumlah']),
                'jumlah_truk'          => old('jumlah_truk', (string) ($item['jumlah_truk'] ?? 0)),
                'lokasi_id'            => old('lokasi_id', $item['lokasi_id']),
                'keperluan'            => old('keperluan', $item['keperluan']),
                'petugas'              => old('petugas', $item['petugas']),
                'keterangan'           => old('keterangan', $item['keterangan'] ?? ''),
            ],
            'opsi_jenis'               => $opsiJenis,
            'opsi_lokasi'              => $opsiLokasi,
            'opsi_shift'               => Shift::opsi(),
            'opsi_kompartemen_by_jenis'=> $this->kompRepo->allGroupedByJenis(),
            'opsi_kategori_by_jenis'   => $opsiKategoriByJenis,
            'tanggal_terkunci'         => $isKaryawan,
            'tanggal_max'              => $today,
            'stok_api_url'             => url('/api/stok/'),
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $authUser = Auth::user();
        $isKaryawan = Auth::isKaryawan();
        $today = date('Y-m-d');

        $tanggalInput = $isKaryawan ? $today : (string) $request->post('tanggal', $today);

        $data = [
            'tanggal'              => $tanggalInput,
            'shift'                => strtoupper(trim((string) $request->post('shift', 'DAY'))),
            'jenis_pupuk_id'       => (int) $request->post('jenis_pupuk_id', 0),
            'kompartemen_id'       => (int) $request->post('kompartemen_id', 0),
            'kategori_pengeluaran' => strtoupper(trim((string) $request->post('kategori_pengeluaran', 'PINDAH_STOK_TRUK'))),
            'jumlah'               => $request->post('jumlah', ''),
            'jumlah_truk'          => max(0, (int) $request->post('jumlah_truk', 0)),
            'lokasi_id'            => (int) $request->post('lokasi_id', 0),
            'keperluan'            => trim((string) $request->post('keperluan', '')),
            'petugas'              => trim((string) $request->post('petugas', '')),
            'keterangan'           => trim((string) $request->post('keterangan', '')),
        ];

        Validator::validate($data, [
            'tanggal'              => 'required|date|max_date:today',
            'shift'                => 'required|in:DAY,NIGHT',
            'jenis_pupuk_id'       => 'required|exists:jenis_pupuk,id',
            'kompartemen_id'       => 'required|exists:stok_kompartemen,id',
            'kategori_pengeluaran' => 'required|in:MITRA_BISNIS,PINDAH_STOK_TRUK,PINDAH_STOK_KAPAL,PROMOSI',
            'jumlah'               => 'required|jumlah',
            'lokasi_id'            => 'required|exists:lokasi,id',
            'keperluan'            => 'required|max:255',
            'petugas'              => 'required|max:100',
            'keterangan'           => 'nullable|max:500',
        ]);

        $this->service->update((int) $id, $data, $authUser);
        $this->flash('sorot', [(int) $id]);
        $this->flash('success', 'Data pengeluaran berhasil diperbarui.');
        return $this->redirect(url('/pengeluaran'));
    }

    public function destroy(Request $request, string $id): Response
    {
        $authUser = Auth::user();
        $this->service->delete((int) $id, $authUser);
        $this->flash('success', 'Data pengeluaran berhasil dihapus.');
        return $this->redirect(url('/pengeluaran'));
    }
}
