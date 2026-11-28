<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\JenisPupukRepository;
use App\Services\StokService;

class StokController extends Controller
{
    private StokService $service;
    private JenisPupukRepository $jenisRepo;

    public function __construct()
    {
        $this->service = new StokService();
        $this->jenisRepo = new JenisPupukRepository();
    }

    public function index(Request $request): Response
    {
        return $this->view('stok.index', [
            'page_title'  => 'Sisa Stok Pupuk',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Sisa Stok', 'url' => null],
            ],
            'stok_rows'   => $this->service->getRingkasanRows(),
            'is_admin'    => Auth::isAdmin(),
        ]);
    }

    public function kartu(Request $request): Response
    {
        $aktifJenis = $this->jenisRepo->allActive();
        $defaultJenisId = !empty($aktifJenis) ? (int) $aktifJenis[0]['id'] : 1;

        $jenisId = (int) $request->query('jenis', $request->query('jenis_pupuk_id', (string) $defaultJenisId));
        $mulai = (string) $request->query('mulai', date('Y-m-01'));
        $selesai = (string) $request->query('selesai', date('Y-m-d'));

        $opsiJenis = array_map(function ($j) {
            return [
                'id'     => (int) $j['id'],
                'kode'   => (string) $j['kode'],
                'nama'   => (string) $j['nama'],
                'satuan' => (string) ($j['satuan_kode'] ?? ''),
            ];
        }, $this->jenisRepo->all());

        $kartuData = $this->service->getKartuStokData($jenisId, $mulai, $selesai);

        return $this->view('stok.kartu', [
            'page_title'       => 'Kartu Stok Pupuk',
            'breadcrumbs'      => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Sisa Stok', 'url' => url('/stok')],
                ['label' => 'Kartu Stok', 'url' => null],
            ],
            'filter'           => [
                'jenis_pupuk_id' => $jenisId,
                'mulai'          => $mulai,
                'selesai'        => $selesai,
            ],
            'opsi_jenis'       => $opsiJenis,
            'jenis'            => $kartuData['jenis'],
            'saldo_awal_fmt'   => $kartuData['saldo_awal_fmt'],
            'mutasi'           => $kartuData['mutasi'],
            'saldo_akhir_fmt'  => $kartuData['saldo_akhir_fmt'],
        ]);
    }

    public function sisaJson(Request $request, string $id): Response
    {
        $res = $this->service->getSisaJson((int) $id);
        if (!$res) {
            return $this->json(['error' => 'Jenis pupuk tidak ditemukan.'], 404);
        }
        return $this->json($res);
    }
}
