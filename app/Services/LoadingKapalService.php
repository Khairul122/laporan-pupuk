<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Domain\Enum\Shift;
use App\Domain\Exception\AksesDitolakException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\ValidationException;
use App\Domain\Policy\LoadingKapalPolicy;
use App\Domain\ValueObject\Jumlah;
use App\Repositories\JenisPupukRepository;
use App\Repositories\KompartemenRepository;
use App\Repositories\LoadingKapalMuatRepository;
use App\Repositories\LoadingKapalRepository;
use App\Repositories\StokRepository;

class LoadingKapalService
{
    private LoadingKapalRepository $kapalRepo;
    private LoadingKapalMuatRepository $muatRepo;
    private JenisPupukRepository $jenisRepo;
    private KompartemenRepository $kompRepo;
    private StokRepository $stokRepo;
    private StokService $stokService;
    private ActivityLogService $logService;

    public function __construct(
        ?LoadingKapalRepository $kapalRepo = null,
        ?LoadingKapalMuatRepository $muatRepo = null,
        ?JenisPupukRepository $jenisRepo = null,
        ?KompartemenRepository $kompRepo = null,
        ?StokRepository $stokRepo = null,
        ?StokService $stokService = null,
        ?ActivityLogService $logService = null
    ) {
        $this->kapalRepo = $kapalRepo ?? new LoadingKapalRepository();
        $this->muatRepo = $muatRepo ?? new LoadingKapalMuatRepository();
        $this->jenisRepo = $jenisRepo ?? new JenisPupukRepository();
        $this->kompRepo = $kompRepo ?? new KompartemenRepository();
        $this->stokRepo = $stokRepo ?? new StokRepository();
        $this->stokService = $stokService ?? new StokService($this->stokRepo, $this->jenisRepo, $this->kompRepo);
        $this->logService = $logService ?? new ActivityLogService();
    }

    public function getIndexRows(array $filter = []): array
    {
        $all = $this->kapalRepo->all($filter);
        $rows = [];
        foreach ($all as $k) {
            $party = (string) $k['party_ton'];
            $muatAwal = (string) ($k['muat_awal_ton'] ?? '0.00');
            $muatSistem = (string) ($k['total_muat_sistem'] ?? '0.00');
            $kumulatif = bcadd($muatAwal, $muatSistem, 2);
            $balance = bcsub($party, $kumulatif, 2);
            $persen = (float) $party > 0 ? min(100, max(0, (int) round(((float) $kumulatif / (float) $party) * 100))) : 0;

            $rows[] = [
                'id'                => (int) $k['id'],
                'nama_kapal'        => (string) $k['nama_kapal'],
                'jenis_kode'        => (string) $k['jenis_kode'],
                'jenis_nama'        => (string) $k['jenis_nama'],
                'party_ton'         => $party,
                'party_fmt'         => format_ton_laporan($party, 'party', '0'),
                'gudang_tujuan'     => (string) $k['gudang_tujuan'],
                'dermaga'           => (string) $k['dermaga'],
                'tanggal_mulai'     => (string) $k['tanggal_mulai'],
                'tanggal_mulai_fmt' => tanggal_indo($k['tanggal_mulai'], true),
                'tanggal_selesai'   => $k['tanggal_selesai'] ?? null,
                'tanggal_selesai_fmt'=> !empty($k['tanggal_selesai']) ? tanggal_indo($k['tanggal_selesai'], true) : null,
                'muat_awal_fmt'     => format_angka($muatAwal),
                'total_muat_fmt'    => format_angka($muatSistem),
                'kumulatif_fmt'     => format_angka($kumulatif),
                'balance'           => $balance,
                'balance_fmt'       => format_angka($balance),
                'persen'            => $persen,
                'status'            => (string) $k['status'],
                'can_edit'          => true,
            ];
        }
        return $rows;
    }

    public function getShowData(int $id, array $authUser): array
    {
        $k = $this->kapalRepo->findById($id);
        if (!$k) {
            throw new NotFoundException('Data loading kapal tidak ditemukan.');
        }

        $party = (string) $k['party_ton'];
        $muatAwal = (string) ($k['muat_awal_ton'] ?? '0.00');
        $muatSistem = $this->muatRepo->sumByKapal($id);
        $kumulatif = bcadd($muatAwal, $muatSistem, 2);
        $balance = bcsub($party, $kumulatif, 2);
        $persen = (float) $party > 0 ? min(100, max(0, (int) round(((float) $kumulatif / (float) $party) * 100))) : 0;

        $kapal = [
            'id'                  => $id,
            'nama_kapal'          => (string) $k['nama_kapal'],
            'jenis_pupuk_id'      => (int) $k['jenis_pupuk_id'],
            'jenis_nama'          => (string) $k['jenis_nama'],
            'dermaga'             => (string) $k['dermaga'],
            'gudang_tujuan'       => (string) $k['gudang_tujuan'],
            'tanggal_mulai_fmt'   => tanggal_indo($k['tanggal_mulai'], true),
            'tanggal_selesai_fmt' => !empty($k['tanggal_selesai']) ? tanggal_indo($k['tanggal_selesai'], true) : null,
            'party_ton'           => $party,
            'party_fmt'           => format_ton_laporan($party, 'party', '0'),
            'muat_awal_ton'       => $muatAwal,
            'muat_awal_fmt'       => format_angka($muatAwal),
            'total_muat_sistem'   => $muatSistem,
            'total_muat_sistem_fmt'=> format_angka($muatSistem),
            'kumulatif'           => $kumulatif,
            'kumulatif_fmt'       => format_angka($kumulatif),
            'balance'             => $balance,
            'balance_fmt'         => format_angka($balance),
            'persen'              => $persen,
            'status'              => (string) $k['status'],
        ];

        $muatRaw = $this->muatRepo->byKapal($id);
        $muatRows = [];
        foreach ($muatRaw as $m) {
            $shiftKode = (string) $m['shift'];
            $muatRows[] = [
                'id'               => (int) $m['id'],
                'tanggal'          => (string) $m['tanggal'],
                'tanggal_fmt'      => tanggal_indo($m['tanggal'], true),
                'shift'            => $shiftKode,
                'shift_label'      => shift_label($shiftKode),
                'kompartemen_nama' => (string) $m['kompartemen_nama'],
                'muat_ton'         => (string) $m['muat_ton'],
                'muat_fmt'         => format_angka($m['muat_ton']),
                'petugas'          => (string) $m['petugas'],
                'keterangan'       => $m['keterangan'] ?? null,
                'dibuat_oleh'      => (string) $m['dibuat_oleh'],
                'can_edit'         => LoadingKapalPolicy::canEditMuat($authUser, $m),
                'can_delete'       => LoadingKapalPolicy::canDeleteMuat($authUser, $m),
            ];
        }

        return [
            'kapal'            => $kapal,
            'muat_rows'        => $muatRows,
            'opsi_kompartemen' => $this->stokRepo->getSisaKompartemenList((int) $k['jenis_pupuk_id']),
        ];
    }

    public function createKapal(array $data, int $userId): int
    {
        $party = Jumlah::from($data['party_ton'])->getRaw();
        $muatAwal = Jumlah::normalize($data['muat_awal_ton'] ?? '0') ?? '0.00';

        if (bccomp($muatAwal, $party, 2) > 0) {
            throw new ValidationException(['muat_awal_ton' => ['Muat awal tidak boleh melebihi Party (Ton).']]);
        }

        $data['party_ton'] = $party;
        $data['muat_awal_ton'] = $muatAwal;
        $data['status'] = bccomp($muatAwal, $party, 2) === 0 ? 'FINISHED' : ($data['status'] ?? 'CONTINUED');
        $data['created_by'] = $userId;

        $id = $this->kapalRepo->create($data);
        $this->logService->log('create', 'loading_kapal', "Menambah data loading kapal {$data['nama_kapal']}", $id, null, $data);
        return $id;
    }

    public function updateKapal(int $id, array $data, int $userId): void
    {
        $old = $this->kapalRepo->findById($id);
        if (!$old) {
            throw new NotFoundException('Data loading kapal tidak ditemukan.');
        }

        $party = Jumlah::from($data['party_ton'])->getRaw();
        $muatAwal = Jumlah::normalize($data['muat_awal_ton'] ?? '0') ?? '0.00';
        $muatSistem = $this->muatRepo->sumByKapal($id);
        $kumulatif = bcadd($muatAwal, $muatSistem, 2);

        if (bccomp($kumulatif, $party, 2) > 0) {
            throw new ValidationException(['party_ton' => ['Party (Ton) tidak boleh lebih kecil dari total kumulatif yang sudah dimuat (' . format_angka($kumulatif) . ' Ton).']]);
        }

        $data['party_ton'] = $party;
        $data['muat_awal_ton'] = $muatAwal;
        $data['updated_by'] = $userId;
        if (bccomp($kumulatif, $party, 2) === 0) {
            $data['status'] = 'FINISHED';
            $data['tanggal_selesai'] = $data['tanggal_selesai'] ?: date('Y-m-d');
        }

        $this->kapalRepo->update($id, $data);
        $this->logService->log('update', 'loading_kapal', "Memperbarui data loading kapal {$data['nama_kapal']}", $id, $old, $data);
    }

    public function deleteKapal(int $id): void
    {
        $old = $this->kapalRepo->findById($id);
        if (!$old) {
            throw new NotFoundException('Data loading kapal tidak ditemukan.');
        }
        if ($this->kapalRepo->hasMuat($id)) {
            throw new ValidationException(['kapal' => ['Kapal sudah memiliki riwayat sesi muat. Hapus sesi muat terlebih dahulu.']]);
        }
        $this->kapalRepo->delete($id);
        $this->logService->log('delete', 'loading_kapal', "Menghapus data kapal {$old['nama_kapal']}", $id, $old, null);
    }

    public function storeMuat(int $kapalId, array $data, array $authUser): int
    {
        return Database::transaction(function () use ($kapalId, $data, $authUser) {
            $kapal = $this->kapalRepo->findById($kapalId);
            if (!$kapal) {
                throw new NotFoundException('Data loading kapal tidak ditemukan.');
            }
            if ($kapal['status'] === 'FINISHED') {
                throw new ValidationException(['muat_ton' => ['Kapal sudah berstatus FINISHED dan tidak menerima muat baru (BR-19).']]);
            }

            $today = date('Y-m-d');
            $tanggal = $data['tanggal'];
            if ($tanggal > $today) {
                throw new ValidationException(['tanggal' => ['Tanggal tidak boleh di masa depan (BR-06).']]);
            }
            if ($authUser['role'] === 'karyawan' && $tanggal !== $today) {
                throw new ValidationException(['tanggal' => ['Karyawan hanya diperbolehkan menginput muat kapal untuk tanggal hari ini (BR-06).']]);
            }

            $jenisId = (int) $kapal['jenis_pupuk_id'];
            $this->jenisRepo->lockForUpdate($jenisId);

            $kompId = (int) ($data['kompartemen_id'] ?? 0);
            $komp = $this->kompRepo->findById($kompId);
            if (!$komp || (int) $komp['jenis_pupuk_id'] !== $jenisId || !(bool) $komp['is_active']) {
                throw new ValidationException(['kompartemen_id' => ['Kompartemen tidak valid untuk produk kapal ini.']]);
            }

            $muatTon = Jumlah::from($data['muat_ton'])->getRaw();

            // BR-17: Cek kecukupan stok kompartemen
            $this->stokService->assertKompartemenCukup($kompId, $muatTon);

            // BR-19: Cek tidak melebihi party_ton
            $muatSistem = $this->muatRepo->sumByKapal($kapalId);
            $kumulatifBaru = bcadd(bcadd((string) $kapal['muat_awal_ton'], $muatSistem, 2), $muatTon, 2);
            $party = (string) $kapal['party_ton'];
            if (bccomp($kumulatifBaru, $party, 2) > 0) {
                $sisaBalance = bcsub($party, bcadd((string) $kapal['muat_awal_ton'], $muatSistem, 2), 2);
                throw new ValidationException(['muat_ton' => ['Muat melebihi sisa balance party kapal. Sisa balance: ' . format_angka($sisaBalance) . ' Ton (BR-19).']]);
            }

            $payload = [
                'loading_kapal_id' => $kapalId,
                'tanggal'          => $tanggal,
                'shift'            => Shift::fromInput($data['shift'] ?? 'DAY')->value,
                'kompartemen_id'   => $kompId,
                'muat_ton'         => $muatTon,
                'petugas'          => $data['petugas'],
                'keterangan'       => $data['keterangan'] ?? null,
                'created_by'       => (int) $authUser['id'],
            ];

            $muatId = $this->muatRepo->create($payload);

            // Jika balance = 0.00 -> auto FINISHED (BR-19)
            if (bccomp($kumulatifBaru, $party, 2) === 0) {
                $this->kapalRepo->setStatus($kapalId, 'FINISHED', $tanggal, (int) $authUser['id']);
            }

            $this->logService->log('create', 'loading_kapal_muat', "Mencatat muat kapal {$kapal['nama_kapal']} sejumlah {$muatTon} Ton", $muatId, null, $payload);
            return $muatId;
        });
    }

    public function updateMuat(int $muatId, array $data, array $authUser): int
    {
        return Database::transaction(function () use ($muatId, $data, $authUser) {
            $old = $this->muatRepo->findById($muatId);
            if (!$old) {
                throw new NotFoundException('Sesi muat kapal tidak ditemukan.');
            }
            if (!LoadingKapalPolicy::canEditMuat($authUser, $old)) {
                throw new AksesDitolakException('Anda tidak berhak mengedit sesi muat ini.');
            }

            $kapalId = (int) $old['loading_kapal_id'];
            $kapal = $this->kapalRepo->findById($kapalId);
            $jenisId = (int) $kapal['jenis_pupuk_id'];
            $this->jenisRepo->lockForUpdate($jenisId);

            $today = date('Y-m-d');
            $tanggal = $data['tanggal'];
            if ($tanggal > $today) {
                throw new ValidationException(['tanggal' => ['Tanggal tidak boleh di masa depan (BR-06).']]);
            }
            if ($authUser['role'] === 'karyawan' && $tanggal !== $today) {
                throw new ValidationException(['tanggal' => ['Karyawan hanya dapat mencatat tanggal hari ini (BR-06).']]);
            }

            $oldKompId = (int) $old['kompartemen_id'];
            $newKompId = (int) ($data['kompartemen_id'] ?? $oldKompId);
            $komp = $this->kompRepo->findById($newKompId);
            if (!$komp || (int) $komp['jenis_pupuk_id'] !== $jenisId || !(bool) $komp['is_active']) {
                throw new ValidationException(['kompartemen_id' => ['Kompartemen tidak valid.']]);
            }

            $oldMuat = (string) $old['muat_ton'];
            $newMuat = Jumlah::from($data['muat_ton'])->getRaw();

            if ($oldKompId === $newKompId) {
                $delta = bcsub($newMuat, $oldMuat, 2);
                if (bccomp($delta, '0.00', 2) > 0) {
                    $this->stokService->assertKompartemenCukup($newKompId, $delta);
                }
            } else {
                $this->stokService->assertKompartemenCukup($newKompId, $newMuat);
            }

            $muatSistem = $this->muatRepo->sumByKapal($kapalId);
            $kumulatifBaru = bcadd(bcadd((string) $kapal['muat_awal_ton'], bcsub($muatSistem, $oldMuat, 2), 2), $newMuat, 2);
            $party = (string) $kapal['party_ton'];
            if (bccomp($kumulatifBaru, $party, 2) > 0) {
                throw new ValidationException(['muat_ton' => ['Total kumulatif muat melebihi Party kapal (' . format_angka($party) . ' Ton).']]);
            }

            $payload = [
                'tanggal'        => $tanggal,
                'shift'          => Shift::fromInput($data['shift'] ?? $old['shift'])->value,
                'kompartemen_id' => $newKompId,
                'muat_ton'       => $newMuat,
                'petugas'        => $data['petugas'],
                'keterangan'     => $data['keterangan'] ?? null,
                'updated_by'     => (int) $authUser['id'],
            ];

            $this->muatRepo->update($muatId, $payload);

            if (bccomp($kumulatifBaru, $party, 2) === 0) {
                $this->kapalRepo->setStatus($kapalId, 'FINISHED', $tanggal, (int) $authUser['id']);
            } elseif ($kapal['status'] === 'FINISHED') {
                $this->kapalRepo->setStatus($kapalId, 'CONTINUED', null, (int) $authUser['id']);
            }

            $this->logService->log('update', 'loading_kapal_muat', "Memperbarui sesi muat ID {$muatId}", $muatId, $old, $payload);
            return $kapalId;
        });
    }

    public function deleteMuat(int $muatId, array $authUser): int
    {
        return Database::transaction(function () use ($muatId, $authUser) {
            $old = $this->muatRepo->findById($muatId);
            if (!$old) {
                throw new NotFoundException('Sesi muat kapal tidak ditemukan.');
            }
            if (!LoadingKapalPolicy::canDeleteMuat($authUser, $old)) {
                throw new AksesDitolakException('Anda tidak berhak menghapus sesi muat ini.');
            }

            $kapalId = (int) $old['loading_kapal_id'];
            $this->muatRepo->delete($muatId);

            $kapal = $this->kapalRepo->findById($kapalId);
            if ($kapal && $kapal['status'] === 'FINISHED') {
                $this->kapalRepo->setStatus($kapalId, 'CONTINUED', null, (int) $authUser['id']);
            }

            $this->logService->log('delete', 'loading_kapal_muat', "Menghapus sesi muat ID {$muatId}", $muatId, $old, null);
            return $kapalId;
        });
    }
}
