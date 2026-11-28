<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Exception\ValidationException;
use App\Domain\ValueObject\Jumlah;
use App\Repositories\JenisPupukRepository;
use App\Repositories\LokasiRepository;
use App\Repositories\SatuanRepository;

class MasterDataService
{
    private JenisPupukRepository $jenisRepo;
    private SatuanRepository $satuanRepo;
    private LokasiRepository $lokasiRepo;
    private ActivityLogService $logService;

    public function __construct(
        ?JenisPupukRepository $jenisRepo = null,
        ?SatuanRepository $satuanRepo = null,
        ?LokasiRepository $lokasiRepo = null,
        ?ActivityLogService $logService = null
    ) {
        $this->jenisRepo = $jenisRepo ?? new JenisPupukRepository();
        $this->satuanRepo = $satuanRepo ?? new SatuanRepository();
        $this->lokasiRepo = $lokasiRepo ?? new LokasiRepository();
        $this->logService = $logService ?? new ActivityLogService();
    }

    // --- SATUAN ---
    public function getSatuanRows(): array
    {
        $all = $this->satuanRepo->all();
        $rows = [];
        foreach ($all as $s) {
            $id = (int) $s['id'];
            $rows[] = [
                'id'        => $id,
                'kode'      => (string) $s['kode'],
                'nama'      => (string) $s['nama'],
                'is_active' => true,
                'dipakai'   => $this->satuanRepo->isUsed($id),
            ];
        }
        return $rows;
    }

    public function createSatuan(array $data): int
    {
        $id = $this->satuanRepo->create($data);
        $this->logService->log('create', 'satuan', "Menambah satuan: {$data['nama']} ({$data['kode']})", $id, null, $data);
        return $id;
    }

    public function updateSatuan(int $id, array $data): void
    {
        $old = $this->satuanRepo->findById($id);
        $this->satuanRepo->update($id, $data);
        $this->logService->log('update', 'satuan', "Memperbarui satuan: {$data['nama']} ({$data['kode']})", $id, $old, $data);
    }

    public function deleteSatuan(int $id): void
    {
        if ($this->satuanRepo->isUsed($id)) {
            throw new ValidationException(['satuan' => ['Satuan ini sudah digunakan dalam data jenis pupuk atau transaksi dan tidak dapat dihapus.']]);
        }
        $old = $this->satuanRepo->findById($id);
        $this->satuanRepo->delete($id);
        $this->logService->log('delete', 'satuan', "Menghapus satuan ID: {$id}", $id, $old, null);
    }

    // --- JENIS PUPUK ---
    public function getJenisPupukRows(): array
    {
        $all = $this->jenisRepo->all();
        $rows = [];
        foreach ($all as $j) {
            $id = (int) $j['id'];
            $stokMin = (string) ($j['stok_minimum'] ?? '0.00');
            $rows[] = [
                'id'               => $id,
                'kode'             => (string) $j['kode'],
                'nama'             => (string) $j['nama'],
                'satuan'           => (string) ($j['satuan_kode'] ?? ''),
                'stok_minimum_fmt' => format_angka($stokMin),
                'warna'            => (string) ($j['warna'] ?? '#206bc4'),
                'keterangan'       => $j['keterangan'] ?? null,
                'is_active'        => (bool) $j['is_active'],
                'dipakai'          => $this->jenisRepo->isUsed($id),
            ];
        }
        return $rows;
    }

    public function createJenisPupuk(array $data): int
    {
        $normStokMin = Jumlah::normalize($data['stok_minimum'] ?? '0') ?? '0.00';
        $data['stok_minimum'] = $normStokMin;

        $id = $this->jenisRepo->create($data);
        $this->logService->log('create', 'jenis_pupuk', "Menambah jenis pupuk: {$data['nama']} ({$data['kode']})", $id, null, $data);
        return $id;
    }

    public function updateJenisPupuk(int $id, array $data): void
    {
        $old = $this->jenisRepo->findById($id);
        $normStokMin = Jumlah::normalize($data['stok_minimum'] ?? '0') ?? '0.00';
        $data['stok_minimum'] = $normStokMin;

        $this->jenisRepo->update($id, $data);
        $this->logService->log('update', 'jenis_pupuk', "Memperbarui jenis pupuk: {$data['nama']} ({$data['kode']})", $id, $old, $data);
    }

    public function toggleJenisPupuk(int $id): void
    {
        $old = $this->jenisRepo->findById($id);
        $this->jenisRepo->toggleStatus($id);
        $newStatus = $old['is_active'] ? 'nonaktif' : 'aktif';
        $this->logService->log('update', 'jenis_pupuk', "Mengubah status jenis pupuk ID {$id} menjadi {$newStatus}", $id);
    }

    public function deleteJenisPupuk(int $id): void
    {
        if ($this->jenisRepo->isUsed($id)) {
            throw new ValidationException(['jenis_pupuk' => ['Jenis pupuk sudah dipakai dalam transaksi stok. Nonaktifkan saja jika tidak ingin digunakan lagi.']]);
        }
        $old = $this->jenisRepo->findById($id);
        $this->jenisRepo->delete($id);
        $this->logService->log('delete', 'jenis_pupuk', "Menghapus jenis pupuk ID {$id}", $id, $old, null);
    }

    // --- LOKASI ---
    public function getLokasiRows(): array
    {
        $all = $this->lokasiRepo->all();
        $rows = [];
        foreach ($all as $l) {
            $id = (int) $l['id'];
            $rows[] = [
                'id'             => $id,
                'kode'           => (string) $l['kode'],
                'nama'           => (string) $l['nama'],
                'wilayah'        => (string) ($l['wilayah'] ?? 'LAINNYA'),
                'jenis_pupuk_id' => !empty($l['jenis_pupuk_id']) ? (int) $l['jenis_pupuk_id'] : null,
                'jenis_kode'     => $l['jenis_kode'] ?? null,
                'urutan_tampil'  => (int) ($l['urutan_tampil'] ?? 100),
                'keterangan'     => $l['keterangan'] ?? null,
                'is_active'      => (bool) $l['is_active'],
                'dipakai'        => $this->lokasiRepo->isUsed($id),
            ];
        }
        return $rows;
    }

    public function createLokasi(array $data): int
    {
        $id = $this->lokasiRepo->create($data);
        $this->logService->log('create', 'lokasi', "Menambah lokasi/blok: {$data['nama']} ({$data['kode']})", $id, null, $data);
        return $id;
    }

    public function updateLokasi(int $id, array $data): void
    {
        $old = $this->lokasiRepo->findById($id);
        $this->lokasiRepo->update($id, $data);
        $this->logService->log('update', 'lokasi', "Memperbarui lokasi/blok: {$data['nama']} ({$data['kode']})", $id, $old, $data);
    }

    public function toggleLokasi(int $id): void
    {
        $old = $this->lokasiRepo->findById($id);
        $this->lokasiRepo->toggleStatus($id);
        $newStatus = $old['is_active'] ? 'nonaktif' : 'aktif';
        $this->logService->log('update', 'lokasi', "Mengubah status lokasi ID {$id} menjadi {$newStatus}", $id);
    }

    public function deleteLokasi(int $id): void
    {
        if ($this->lokasiRepo->isUsed($id)) {
            throw new ValidationException(['lokasi' => ['Lokasi ini sudah digunakan dalam transaksi pengeluaran. Nonaktifkan saja jika tidak dipakai.']]);
        }
        $old = $this->lokasiRepo->findById($id);
        $this->lokasiRepo->delete($id);
        $this->logService->log('delete', 'lokasi', "Menghapus lokasi ID {$id}", $id, $old, null);
    }
}
