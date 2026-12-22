<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Domain\Enum\KategoriPengeluaran;
use App\Domain\Enum\Shift;
use App\Domain\Exception\AksesDitolakException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\StokTidakCukupException;
use App\Domain\Exception\ValidationException;
use App\Domain\Policy\PengeluaranPolicy;
use App\Domain\ValueObject\Jumlah;
use App\Repositories\JenisPupukRepository;
use App\Repositories\KompartemenRepository;
use App\Repositories\PengeluaranRepository;
use App\Repositories\StokRepository;

class PengeluaranService
{
    private PengeluaranRepository $pengeluaranRepo;
    private JenisPupukRepository $jenisRepo;
    private KompartemenRepository $kompartemenRepo;
    private StokRepository $stokRepo;
    private StokService $stokService;
    private ActivityLogService $logService;

    public function __construct(
        ?PengeluaranRepository $pengeluaranRepo = null,
        ?JenisPupukRepository $jenisRepo = null,
        ?KompartemenRepository $kompartemenRepo = null,
        ?StokRepository $stokRepo = null,
        ?StokService $stokService = null,
        ?ActivityLogService $logService = null
    ) {
        $this->pengeluaranRepo = $pengeluaranRepo ?? new PengeluaranRepository();
        $this->jenisRepo = $jenisRepo ?? new JenisPupukRepository();
        $this->kompartemenRepo = $kompartemenRepo ?? new KompartemenRepository();
        $this->stokRepo = $stokRepo ?? new StokRepository();
        $this->stokService = $stokService ?? new StokService($this->stokRepo, $this->jenisRepo, $this->kompartemenRepo);
        $this->logService = $logService ?? new ActivityLogService();
    }

    public function create(array $data, array $authUser): int
    {
        return Database::transaction(function () use ($data, $authUser) {
            $today = date('Y-m-d');
            $tanggal = $data['tanggal'];

            if ($tanggal > $today) {
                throw new ValidationException(['tanggal' => ['Tanggal tidak boleh di masa depan (BR-06).']]);
            }
            if ($authUser['role'] === 'karyawan' && $tanggal !== $today) {
                throw new ValidationException(['tanggal' => ['Karyawan hanya diperbolehkan menginput pengeluaran untuk tanggal hari ini (BR-06).']]);
            }

            $normJumlah = Jumlah::from($data['jumlah'])->getRaw();
            $jenisId = (int) $data['jenis_pupuk_id'];

            $jenis = $this->jenisRepo->lockForUpdate($jenisId);
            if (!$jenis || !(bool) $jenis['is_active']) {
                throw new ValidationException(['jenis_pupuk_id' => ['Jenis pupuk tidak valid atau sudah nonaktif.']]);
            }

            $kompId = $this->resolveKompartemenId($jenisId, isset($data['kompartemen_id']) ? (int) $data['kompartemen_id'] : 0);
            $kategori = $this->resolveAndValidateKategori($data['kategori_pengeluaran'] ?? null, (string) $jenis['kode']);

            $this->stokService->assertKompartemenCukup($kompId, $normJumlah);

            $data['shift'] = Shift::fromInput($data['shift'] ?? 'DAY')->value;
            $data['kompartemen_id'] = $kompId;
            $data['kategori_pengeluaran'] = $kategori;
            $data['jumlah_truk'] = strtoupper((string) $jenis['kode']) === 'H2O2'
                ? 0
                : max(0, (int) ($data['jumlah_truk'] ?? 0));
            $data['satuan_id'] = (int) $jenis['satuan_id'];
            $data['jumlah'] = $normJumlah;
            $data['created_by'] = (int) $authUser['id'];

            $id = $this->pengeluaranRepo->create($data);
            $this->logService->log('create', 'pengeluaran', "Mencatat pengeluaran pupuk ID {$id} sejumlah {$normJumlah}", $id, null, $data);

            return $id;
        });
    }

    public function createMany(array $rows, array $authUser): array
    {
        return Database::transaction(function () use ($rows, $authUser) {
            $jenisIds = array_unique(array_map(fn (array $r): int => (int) $r['jenis_pupuk_id'], $rows));
            sort($jenisIds);
            foreach ($jenisIds as $jenisId) {
                $this->jenisRepo->lockForUpdate($jenisId);
            }

            $ids = [];
            foreach ($rows as $i => $row) {
                try {
                    $ids[] = $this->create($row, $authUser);
                } catch (StokTidakCukupException $e) {
                    throw new ValidationException(["baris-{$i}-jumlah" => ['Baris ' . ($i + 1) . ': ' . $e->getMessage()]]);
                } catch (ValidationException $e) {
                    $pesan = array_values($e->getErrors())[0][0] ?? $e->getMessage();
                    throw new ValidationException(["baris-{$i}-lokasi" => ['Baris ' . ($i + 1) . ': ' . $pesan]]);
                }
            }

            return $ids;
        });
    }

    public function update(int $id, array $data, array $authUser): void
    {
        Database::transaction(function () use ($id, $data, $authUser) {
            $newJenisId = (int) $data['jenis_pupuk_id'];
            $this->jenisRepo->lockTwoForUpdate($this->pengeluaranRepo->lockJenisId($id) ?? $newJenisId, $newJenisId);

            $old = $this->pengeluaranRepo->findById($id);
            if (!$old) {
                throw new NotFoundException('Data pengeluaran tidak ditemukan.');
            }

            if (!PengeluaranPolicy::canEdit($authUser, $old)) {
                throw new AksesDitolakException('Anda tidak berhak mengedit data pengeluaran ini.');
            }

            $today = date('Y-m-d');
            $tanggal = $data['tanggal'];
            if ($tanggal > $today) {
                throw new ValidationException(['tanggal' => ['Tanggal tidak boleh di masa depan (BR-06).']]);
            }
            if ($authUser['role'] === 'karyawan' && $tanggal !== $today) {
                throw new ValidationException(['tanggal' => ['Karyawan hanya dapat mencatat tanggal hari ini (BR-06).']]);
            }

            $normJumlah = Jumlah::from($data['jumlah'])->getRaw();
            $oldKompId = (int) $old['kompartemen_id'];
            $oldJumlah = (string) $old['jumlah'];

            $jenis = $this->jenisRepo->findById($newJenisId);
            if (!$jenis || !(bool) $jenis['is_active']) {
                throw new ValidationException(['jenis_pupuk_id' => ['Jenis pupuk baru tidak valid atau nonaktif.']]);
            }

            $newKompId = $this->resolveKompartemenId($newJenisId, isset($data['kompartemen_id']) ? (int) $data['kompartemen_id'] : $oldKompId);
            $kategori = $this->resolveAndValidateKategori($data['kategori_pengeluaran'] ?? ($old['kategori_pengeluaran'] ?? null), (string) $jenis['kode']);

            if ($oldKompId === $newKompId) {
                $delta = bcsub($normJumlah, $oldJumlah, 2);
                if (bccomp($delta, '0.00', 2) > 0) {
                    $this->stokService->assertKompartemenCukup($newKompId, $delta);
                }
            } else {
                $this->stokService->assertKompartemenCukup($newKompId, $normJumlah);
            }

            $data['shift'] = Shift::fromInput($data['shift'] ?? ($old['shift'] ?? 'DAY'))->value;
            $data['kompartemen_id'] = $newKompId;
            $data['kategori_pengeluaran'] = $kategori;
            $data['jumlah_truk'] = strtoupper((string) $jenis['kode']) === 'H2O2'
                ? 0
                : max(0, (int) ($data['jumlah_truk'] ?? 0));
            $data['satuan_id'] = (int) $jenis['satuan_id'];
            $data['jumlah'] = $normJumlah;
            $data['updated_by'] = (int) $authUser['id'];

            $this->pengeluaranRepo->update($id, $data);
            $this->logService->log('update', 'pengeluaran', "Memperbarui pengeluaran ID {$id}", $id, $old, $data);
        });
    }

    public function delete(int $id, array $authUser): void
    {
        $old = $this->pengeluaranRepo->findById($id);
        if (!$old) {
            throw new NotFoundException('Data pengeluaran tidak ditemukan.');
        }

        if (!PengeluaranPolicy::canDelete($authUser, $old)) {
            throw new AksesDitolakException('Anda tidak berhak menghapus data pengeluaran ini.');
        }

        $this->pengeluaranRepo->delete($id);
        $this->logService->log('delete', 'pengeluaran', "Menghapus pengeluaran ID {$id}", $id, $old, null);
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

    private function resolveAndValidateKategori(?string $input, string $kodeJenis): string
    {
        $kode = strtoupper(trim($kodeJenis));
        $kat = strtoupper(trim((string) $input));
        if ($kat === '') {
            $kat = $kode === 'H2O2' ? KategoriPengeluaran::MitraBisnis->value : KategoriPengeluaran::PindahStokTruk->value;
        }

        if (!KategoriPengeluaran::isAllowedForJenis($kat, $kode)) {
            throw new ValidationException(['kategori_pengeluaran' => ["Kategori {$kat} tidak diperbolehkan untuk produk {$kode} (BR-21)."]]);
        }
        return $kat;
    }
}
