<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Domain\Enum\Shift;
use App\Services\AkumulasiAwalService;

class AkumulasiAwalController extends Controller
{
    private AkumulasiAwalService $service;

    public function __construct()
    {
        $this->service = new AkumulasiAwalService();
    }

    public function index(Request $request): Response
    {
        $tahun = (int) $request->query('tahun', date('Y'));
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) date('Y');
        }

        $data = $this->service->getPageData($tahun);

        return $this->view('akumulasi.index', array_merge([
            'page_title'  => 'Akumulasi Awal Tahunan',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Akumulasi Awal', 'url' => null],
            ],
            'opsi_shift'  => Shift::opsi(),
        ], $data));
    }

    public function update(Request $request): Response
    {
        $tahun = (int) $request->post('tahun', date('Y'));
        $cutoffTanggal = trim((string) $request->post('cutoff_tanggal', ''));
        $cutoffShift = strtoupper(trim((string) $request->post('cutoff_shift', 'NIGHT')));
        $items = $request->post('jumlah_awal', []);

        Validator::validate([
            'tahun'          => (string) $tahun,
            'cutoff_tanggal' => $cutoffTanggal,
            'cutoff_shift'   => $cutoffShift,
        ], [
            'tahun'          => 'required|integer',
            'cutoff_tanggal' => 'nullable|date',
            'cutoff_shift'   => 'required|in:DAY,NIGHT',
        ]);

        if (!is_array($items)) {
            $items = [];
        }

        $this->service->saveBatch($tahun, $cutoffTanggal ?: null, $cutoffShift, $items, (int) Auth::id());
        $this->flash('success', "Saldo akumulasi awal tahun {$tahun} berhasil disimpan.");

        return $this->redirect(url('/akumulasi?tahun=' . $tahun));
    }
}
