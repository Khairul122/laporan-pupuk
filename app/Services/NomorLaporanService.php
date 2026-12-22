<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Domain\Enum\JenisLaporan;
use App\Domain\ValueObject\Periode;
use App\Repositories\LaporanCetakRepository;
use App\Repositories\PengaturanRepository;

class NomorLaporanService
{
    private LaporanCetakRepository $repo;
    private PengaturanRepository $pengaturanRepo;

    public function __construct(?LaporanCetakRepository $repo = null, ?PengaturanRepository $pengaturanRepo = null)
    {
        $this->repo = $repo ?? new LaporanCetakRepository();
        $this->pengaturanRepo = $pengaturanRepo ?? new PengaturanRepository();
    }

    public function terbitkan(
        JenisLaporan $jenis,
        Periode $periode,
        string $dataHash,
        array $ringkasan,
        int $userId,
        string $shift = 'ALL'
    ): array {
        return Database::transaction(function () use ($jenis, $periode, $dataHash, $ringkasan, $userId, $shift) {
            $pengaturan = $this->pengaturanRepo->get();
            $prefix = !empty($pengaturan['prefix_nomor']) ? trim($pengaturan['prefix_nomor']) : 'LAP-PUPUK';

            $mulai = $periode->getMulai();
            $selesai = $periode->getSelesai();
            $tahunCetak = (int) date('Y');
            $bulanRomawi = bulan_romawi($periode->getBulan());
            $kodeJenis = $jenis->kode();
            $shift = in_array(strtoupper($shift), ['DAY', 'NIGHT'], true) ? strtoupper($shift) : 'ALL';

            $existing = $this->repo->findLatestByPeriode($jenis->value, $mulai, $selesai, $shift);

            if ($existing !== null) {
                if ($existing['data_hash'] === $dataHash) {
                    $this->repo->touch((int) $existing['id']);
                    return [
                        'id'            => (int) $existing['id'],
                        'nomor_laporan' => (string) $existing['nomor_laporan'],
                        'revisi'        => (int) $existing['revisi'],
                        'is_new'        => false,
                    ];
                }

                $nomorUrut = (int) $existing['nomor_urut'];
                $tahun = (int) $existing['tahun'];
                $newRevisi = (int) $existing['revisi'] + 1;

                $nomorUrutStr = sprintf('%03d', $nomorUrut);
                $nomorLaporan = "{$nomorUrutStr}/{$prefix}/{$kodeJenis}/{$bulanRomawi}/{$tahun}/R{$newRevisi}";

                $insertData = [
                    'tahun'           => $tahun,
                    'nomor_urut'      => $nomorUrut,
                    'revisi'          => $newRevisi,
                    'nomor_laporan'   => $nomorLaporan,
                    'jenis'           => $jenis->value,
                    'shift'           => $shift,
                    'periode_mulai'   => $mulai,
                    'periode_selesai' => $selesai,
                    'data_hash'       => $dataHash,
                    'ringkasan_json'  => $ringkasan,
                    'dicetak_oleh'    => $userId,
                ];

                $id = $this->repo->create($insertData);
                return [
                    'id'            => $id,
                    'nomor_laporan' => $nomorLaporan,
                    'revisi'        => $newRevisi,
                    'is_new'        => true,
                ];
            }

            $nomorUrut = $this->repo->nextNomorUrut($tahunCetak);
            $nomorUrutStr = sprintf('%03d', $nomorUrut);
            $nomorLaporan = "{$nomorUrutStr}/{$prefix}/{$kodeJenis}/{$bulanRomawi}/{$tahunCetak}";

            $insertData = [
                'tahun'           => $tahunCetak,
                'nomor_urut'      => $nomorUrut,
                'revisi'          => 0,
                'nomor_laporan'   => $nomorLaporan,
                'jenis'           => $jenis->value,
                'shift'           => $shift,
                'periode_mulai'   => $mulai,
                'periode_selesai' => $selesai,
                'data_hash'       => $dataHash,
                'ringkasan_json'  => $ringkasan,
                'dicetak_oleh'    => $userId,
            ];

            $id = $this->repo->create($insertData);
            return [
                'id'            => $id,
                'nomor_laporan' => $nomorLaporan,
                'revisi'        => 0,
                'is_new'        => true,
            ];
        });
    }
}
