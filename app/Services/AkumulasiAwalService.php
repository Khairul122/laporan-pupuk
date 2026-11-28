<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Domain\Enum\KategoriPengeluaran;
use App\Domain\Enum\Shift;
use App\Domain\ValueObject\Jumlah;
use App\Repositories\AkumulasiAwalRepository;
use App\Repositories\JenisPupukRepository;

class AkumulasiAwalService
{
    private AkumulasiAwalRepository $repo;
    private JenisPupukRepository $jenisRepo;
    private ActivityLogService $logService;

    public function __construct(
        ?AkumulasiAwalRepository $repo = null,
        ?JenisPupukRepository $jenisRepo = null,
        ?ActivityLogService $logService = null
    ) {
        $this->repo = $repo ?? new AkumulasiAwalRepository();
        $this->jenisRepo = $jenisRepo ?? new JenisPupukRepository();
        $this->logService = $logService ?? new ActivityLogService();
    }

    public function getPageData(int $tahun): array
    {
        $existing = $this->repo->getByTahun($tahun);
        $map = [];
        $cutoffTanggal = date('Y-m-d', strtotime('-1 day'));
        $cutoffShift = 'NIGHT';

        foreach ($existing as $r) {
            $key = (int) $r['jenis_pupuk_id'] . ':' . (string) $r['kategori_pengeluaran'];
            $map[$key] = $r;
            if (!empty($r['cutoff_tanggal'])) {
                $cutoffTanggal = (string) $r['cutoff_tanggal'];
                $cutoffShift = (string) ($r['cutoff_shift'] ?? 'NIGHT');
            }
        }

        $today = date('Y-m-d');
        $rows = [];
        foreach ($this->jenisRepo->allActive() as $j) {
            $jid = (int) $j['id'];
            $opsiKat = KategoriPengeluaran::opsiForJenis((string) $j['kode']);
            foreach ($opsiKat as $kat) {
                $katKode = $kat['value'];
                $saved = $map["{$jid}:{$katKode}"] ?? null;
                $awal = $saved ? (string) $saved['jumlah_awal'] : '0.00';
                $rowCutoffTgl = $saved ? ($saved['cutoff_tanggal'] ?? null) : $cutoffTanggal;
                $rowCutoffShift = $saved ? (string) ($saved['cutoff_shift'] ?? 'NIGHT') : $cutoffShift;

                $setelah = $this->repo->sumTransaksiSetelahCutoff($tahun, $jid, $katKode, $rowCutoffTgl, $rowCutoffShift, $today, 'NIGHT');
                $total = bcadd($awal, $setelah, 2);

                $rows[] = [
                    'jenis_pupuk_id'               => $jid,
                    'jenis_kode'                   => (string) $j['kode'],
                    'jenis_nama'                   => (string) $j['nama'],
                    'kategori'                     => $katKode,
                    'kategori_label'               => $kat['label'],
                    'jumlah_awal'                  => $awal,
                    'jumlah_awal_fmt'              => format_angka($awal),
                    'transaksi_setelah_cutoff_fmt' => format_angka($setelah),
                    'total_periode_fmt'            => format_angka($total),
                ];
            }
        }

        $currentYear = (int) date('Y');
        $opsiTahun = range($currentYear - 2, $currentYear + 1);

        return [
            'tahun'          => $tahun,
            'opsi_tahun'     => $opsiTahun,
            'cutoff_tanggal' => $cutoffTanggal,
            'cutoff_shift'   => $cutoffShift,
            'rows'           => $rows,
        ];
    }

    public function saveBatch(int $tahun, ?string $cutoffTanggal, string $cutoffShift, array $items, int $userId): void
    {
        $shift = Shift::fromInput($cutoffShift, Shift::Night)->value;

        Database::transaction(function () use ($tahun, $cutoffTanggal, $shift, $items, $userId) {
            foreach ($items as $key => $rawVal) {
                if (!str_contains((string) $key, ':')) {
                    continue;
                }
                [$jidStr, $kategori] = explode(':', (string) $key, 2);
                $jid = (int) $jidStr;
                if ($jid <= 0 || KategoriPengeluaran::tryFrom($kategori) === null) {
                    continue;
                }

                $norm = Jumlah::normalize((string) $rawVal) ?? '0.00';
                $this->repo->upsert($tahun, $jid, $kategori, $norm, $cutoffTanggal, $shift, null, $userId);
            }

            $this->logService->log('update', 'akumulasi_awal', "Memperbarui akumulasi awal tahun {$tahun}", $tahun, null, ['tahun' => $tahun, 'cutoff_tanggal' => $cutoffTanggal, 'cutoff_shift' => $shift]);
        });
    }
}
