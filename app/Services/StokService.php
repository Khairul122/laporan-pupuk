<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Exception\StokTidakCukupException;
use App\Repositories\JenisPupukRepository;
use App\Repositories\KompartemenRepository;
use App\Repositories\StokRepository;

class StokService
{
    private StokRepository $stokRepo;
    private JenisPupukRepository $jenisRepo;
    private KompartemenRepository $kompartemenRepo;

    public function __construct(
        ?StokRepository $stokRepo = null,
        ?JenisPupukRepository $jenisRepo = null,
        ?KompartemenRepository $kompartemenRepo = null
    ) {
        $this->stokRepo = $stokRepo ?? new StokRepository();
        $this->jenisRepo = $jenisRepo ?? new JenisPupukRepository();
        $this->kompartemenRepo = $kompartemenRepo ?? new KompartemenRepository();
    }

    /**
     * Memastikan stok global jenis pupuk cukup.
     *
     * @throws StokTidakCukupException
     */
    public function assertCukup(int $jenisPupukId, string $jumlahDibutuhkan): void
    {
        $sisa = $this->stokRepo->getSisa($jenisPupukId);
        if (bccomp($jumlahDibutuhkan, $sisa, 2) > 0) {
            $jenis = $this->jenisRepo->findById($jenisPupukId);
            $nama = $jenis['nama'] ?? 'Pupuk';
            $satuan = $jenis['satuan_kode'] ?? 'Ton';
            throw new StokTidakCukupException($nama, $sisa, $satuan);
        }
    }

    /**
     * Memastikan saldo kompartemen cukup (BR-17). Dipanggil setelah lockForUpdate.
     *
     * @throws StokTidakCukupException
     */
    public function assertKompartemenCukup(int $kompartemenId, string $jumlahDibutuhkan): void
    {
        $sisa = $this->stokRepo->getSisaKompartemen($kompartemenId);
        if (bccomp($jumlahDibutuhkan, $sisa, 2) > 0) {
            $komp = $this->kompartemenRepo->findById($kompartemenId);
            $label = ($komp['jenis_kode'] ?? 'Pupuk') . ' (' . ($komp['nama'] ?? 'Kompartemen') . ')';
            $satuan = $komp['satuan_kode'] ?? 'Ton';
            throw new StokTidakCukupException($label, $sisa, $satuan);
        }
    }

    public function getSisaJson(int $jenisPupukId): ?array
    {
        $jenis = $this->jenisRepo->findById($jenisPupukId);
        if (!$jenis) {
            return null;
        }

        $sisa = $this->stokRepo->getSisa($jenisPupukId);
        $stokMin = (string) ($jenis['stok_minimum'] ?? '0.00');

        $status = 'aman';
        if (bccomp($sisa, '0.00', 2) <= 0) {
            $status = 'habis';
        } elseif (bccomp($stokMin, '0.00', 2) > 0 && bccomp($sisa, $stokMin, 2) <= 0) {
            $status = 'menipis';
        }

        return [
            'jenis_pupuk_id' => $jenisPupukId,
            'satuan'         => (string) $jenis['satuan_kode'],
            'sisa'           => $sisa,
            'sisa_fmt'       => format_angka($sisa),
            'status'         => $status,
            'kompartemen'    => $this->stokRepo->getSisaKompartemenList($jenisPupukId),
        ];
    }

    public function getRingkasanRows(): array
    {
        $ringkasan = $this->stokRepo->getRingkasan();
        $rows = [];

        foreach ($ringkasan as $r) {
            $sisa = (string) ($r['sisa'] ?? '0.00');
            $stokMin = (string) ($r['stok_minimum'] ?? '0.00');

            $status = 'aman';
            if (bccomp($sisa, '0.00', 2) <= 0) {
                $status = 'habis';
            } elseif (bccomp($stokMin, '0.00', 2) > 0 && bccomp($sisa, $stokMin, 2) <= 0) {
                $status = 'menipis';
            }

            $rows[] = [
                'jenis_pupuk_id'   => (int) $r['jenis_pupuk_id'],
                'kode'             => (string) $r['kode'],
                'nama'             => (string) $r['nama'],
                'satuan'           => (string) $r['satuan'],
                'warna'            => (string) ($r['warna'] ?? '#206bc4'),
                'total_masuk_fmt'  => format_angka($r['total_masuk']),
                'total_keluar_fmt' => format_angka($r['total_keluar']),
                'sisa_fmt'         => format_angka($sisa),
                'stok_minimum_fmt' => format_angka($stokMin),
                'status'           => $status,
                'is_active'        => (bool) $r['is_active'],
                'kompartemen'      => $this->stokRepo->getSisaKompartemenList((int) $r['jenis_pupuk_id']),
            ];
        }

        return $rows;
    }

    public function getKartuStokData(int $jenisPupukId, string $mulai, string $selesai): array
    {
        $jenis = $this->jenisRepo->findById($jenisPupukId);
        $saldoAwal = $this->stokRepo->getSaldoSebelum($jenisPupukId, $mulai);
        $mutasiDb = $this->stokRepo->getMutasiKartuStok($jenisPupukId, $mulai, $selesai);

        $runningSaldo = $saldoAwal;
        $mutasiRows = [];

        foreach ($mutasiDb as $m) {
            $jumlah = (string) $m['jumlah'];
            if ($m['tipe'] === 'masuk') {
                $runningSaldo = bcadd($runningSaldo, $jumlah, 2);
                $masukFmt = format_angka($jumlah);
                $keluarFmt = null;
            } else {
                $runningSaldo = bcsub($runningSaldo, $jumlah, 2);
                $masukFmt = null;
                $keluarFmt = format_angka($jumlah);
            }

            $mutasiRows[] = [
                'tanggal_fmt' => tanggal_indo($m['tanggal'], true),
                'uraian'      => (string) $m['uraian'],
                'masuk_fmt'   => $masukFmt,
                'keluar_fmt'  => $keluarFmt,
                'saldo_fmt'   => format_angka($runningSaldo),
            ];
        }

        return [
            'jenis'           => [
                'id'     => $jenisPupukId,
                'kode'   => (string) ($jenis['kode'] ?? ''),
                'nama'   => (string) ($jenis['nama'] ?? ''),
                'satuan' => (string) ($jenis['satuan_kode'] ?? ''),
            ],
            'saldo_awal_fmt'  => format_angka($saldoAwal),
            'mutasi'          => $mutasiRows,
            'saldo_akhir_fmt' => format_angka($runningSaldo),
        ];
    }
}
