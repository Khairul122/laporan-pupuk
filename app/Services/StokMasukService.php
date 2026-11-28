<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Domain\Enum\Shift;
use App\Domain\Exception\ValidationException;
use App\Domain\ValueObject\Jumlah;
use App\Repositories\JenisPupukRepository;
use App\Repositories\KompartemenRepository;
use App\Repositories\StokMasukRepository;
use App\Repositories\StokRepository;

class StokMasukService
{
    private StokMasukRepository $masukRepo;
    private StokRepository $stokRepo;
    private JenisPupukRepository $jenisRepo;
    private KompartemenRepository $kompartemenRepo;
    private ActivityLogService $logService;

    public function __construct(
        ?StokMasukRepository $masukRepo = null,
        ?StokRepository $stokRepo = null,
        ?JenisPupukRepository $jenisRepo = null,
        ?KompartemenRepository $kompartemenRepo = null,
        ?ActivityLogService $logService = null
    ) {
        $this->masukRepo = $masukRepo ?? new StokMasukRepository();
        $this->stokRepo = $stokRepo ?? new StokRepository();
        $this->jenisRepo = $jenisRepo ?? new JenisPupukRepository();
        $this->kompartemenRepo = $kompartemenRepo ?? new KompartemenRepository();
        $this->logService = $logService ?? new ActivityLogService();
    }

    public function create(array $data, int $userId): int
    {
        $jenisId = (int) $data['jenis_pupuk_id'];
        $kompId = $this->resolveKompartemenId($jenisId, isset($data['kompartemen_id']) ? (int) $data['kompartemen_id'] : 0);

        $data['shift'] = Shift::fromInput($data['shift'] ?? 'DAY')->value;
        $data['kompartemen_id'] = $kompId;
        $normJumlah = Jumlah::from($data['jumlah'])->getRaw();
        $data['jumlah'] = $normJumlah;
        $data['created_by'] = $userId;

        $id = $this->masukRepo->create($data);
        $this->logService->log('create', 'stok_masuk', "Mencatat penerimaan stok ID {$id} sejumlah {$normJumlah}", $id, null, $data);
        return $id;
    }

    public function update(int $id, array $data, int $userId): void
    {
        Database::transaction(function () use ($id, $data, $userId) {
            $old = $this->masukRepo->findById($id);
            if (!$old) {
                throw new ValidationException(['stok_masuk' => ['Data stok masuk tidak ditemukan.']]);
            }

            $oldJenisId = (int) $old['jenis_pupuk_id'];
            $newJenisId = (int) $data['jenis_pupuk_id'];
            $oldKompId = (int) $old['kompartemen_id'];
            $newKompId = $this->resolveKompartemenId($newJenisId, isset($data['kompartemen_id']) ? (int) $data['kompartemen_id'] : $oldKompId);

            $oldJumlah = (string) $old['jumlah'];
            $newJumlah = Jumlah::from($data['jumlah'])->getRaw();

            if ($oldJenisId === $newJenisId) {
                $this->jenisRepo->lockForUpdate($newJenisId);
            } else {
                $this->jenisRepo->lockTwoForUpdate($oldJenisId, $newJenisId);
            }

            if ($oldKompId === $newKompId) {
                $sisaKomp = $this->stokRepo->getSisaKompartemen($newKompId);
                $sisaKompBaru = bcadd(bcsub($sisaKomp, $oldJumlah, 2), $newJumlah, 2);
                if (bccomp($sisaKompBaru, '0.00', 2) < 0) {
                    throw new ValidationException(['jumlah' => ['Pengurangan stok masuk menyebabkan sisa kompartemen menjadi minus (' . format_angka($sisaKompBaru) . '). Transaksi ditolak (BR-04/BR-17).']]);
                }
            } else {
                $sisaKompLama = $this->stokRepo->getSisaKompartemen($oldKompId);
                $sisaKompLamaBaru = bcsub($sisaKompLama, $oldJumlah, 2);
                if (bccomp($sisaKompLamaBaru, '0.00', 2) < 0) {
                    throw new ValidationException(['kompartemen_id' => ['Pemindahan kompartemen/jenis menyebabkan sisa kompartemen asal menjadi minus (' . format_angka($sisaKompLamaBaru) . '). Transaksi ditolak (BR-04/BR-17).']]);
                }
            }

            $data['shift'] = Shift::fromInput($data['shift'] ?? ($old['shift'] ?? 'DAY'))->value;
            $data['kompartemen_id'] = $newKompId;
            $data['jumlah'] = $newJumlah;
            $data['updated_by'] = $userId;
            $this->masukRepo->update($id, $data);
            $this->logService->log('update', 'stok_masuk', "Memperbarui stok masuk ID {$id}", $id, $old, $data);
        });
    }

    public function delete(int $id): void
    {
        Database::transaction(function () use ($id) {
            $old = $this->masukRepo->findById($id);
            if (!$old) {
                throw new ValidationException(['stok_masuk' => ['Data tidak ditemukan.']]);
            }

            $jenisId = (int) $old['jenis_pupuk_id'];
            $kompId = (int) $old['kompartemen_id'];
            $jumlah = (string) $old['jumlah'];

            $this->jenisRepo->lockForUpdate($jenisId);
            $sisaKomp = $this->stokRepo->getSisaKompartemen($kompId);
            $sisaSetelahHapus = bcsub($sisaKomp, $jumlah, 2);

            if (bccomp($sisaSetelahHapus, '0.00', 2) < 0) {
                throw new ValidationException(['stok_masuk' => [
                    'Stok masuk tidak dapat dihapus karena sudah terpakai pengeluaran/loading kapal. Sisa kompartemen akan menjadi minus (' . format_angka($sisaSetelahHapus) . ').'
                ]]);
            }

            $this->masukRepo->delete($id);
            $this->logService->log('delete', 'stok_masuk', "Menghapus stok masuk ID {$id}", $id, $old, null);
        });
    }

    private function resolveKompartemenId(int $jenisPupukId, int $kompartemenId): int
    {
        if ($kompartemenId > 0) {
            $komp = $this->kompartemenRepo->findById($kompartemenId);
            if (!$komp || (int) $komp['jenis_pupuk_id'] !== $jenisPupukId || !(bool) $komp['is_active']) {
                throw new ValidationException(['kompartemen_id' => ['Kompartemen tidak valid atau tidak sesuai dengan jenis pupuk yang dipilih.']]);
            }
            return $kompartemenId;
        }

        $list = $this->kompartemenRepo->byJenis($jenisPupukId);
        if (empty($list)) {
            throw new ValidationException(['kompartemen_id' => ['Kompartemen untuk jenis pupuk ini belum tersedia.']]);
        }
        return (int) $list[0]['id'];
    }
}
