<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class LoadingKapalMuatRepository
{
    public function byKapal(int $kapalId): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT lkm.*, sk.nama AS kompartemen_nama, sk.kode AS kompartemen_kode, u.nama AS dibuat_oleh
                FROM loading_kapal_muat lkm
                JOIN stok_kompartemen sk ON sk.id = lkm.kompartemen_id
                JOIN users u ON u.id = lkm.created_by
                WHERE lkm.loading_kapal_id = ?
                ORDER BY lkm.tanggal DESC, FIELD(lkm.shift, 'NIGHT', 'DAY') ASC, lkm.id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$kapalId]);
        return $stmt->fetchAll() ?: [];
    }

    public function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT lkm.*, lk.jenis_pupuk_id, lk.party_ton, lk.muat_awal_ton, lk.status AS kapal_status
                FROM loading_kapal_muat lkm
                JOIN loading_kapal lk ON lk.id = lkm.loading_kapal_id
                WHERE lkm.id = ? LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getForRincian(string $mulai, string $selesai): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT lkm.tanggal, lkm.shift, lkm.muat_ton AS jumlah, lkm.petugas, lkm.keterangan,
                       jp.nama AS jenis_nama, s.kode AS satuan, lk.gudang_tujuan AS lokasi_nama,
                       CONCAT('Loading Kapal ', lk.nama_kapal) AS keperluan
                FROM loading_kapal_muat lkm
                JOIN loading_kapal lk ON lk.id = lkm.loading_kapal_id
                JOIN jenis_pupuk jp ON jp.id = lk.jenis_pupuk_id
                JOIN satuan s ON s.id = jp.satuan_id
                WHERE lkm.tanggal BETWEEN ? AND ?
                ORDER BY lkm.tanggal ASC, FIELD(lkm.shift, 'DAY', 'NIGHT') ASC, lkm.id ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$mulai, $selesai]);
        return $stmt->fetchAll() ?: [];
    }

    public function lockKapalId(int $id): ?int
    {
        $stmt = Database::getConnection()->prepare("SELECT loading_kapal_id FROM loading_kapal_muat WHERE id = ? FOR UPDATE");
        $stmt->execute([$id]);
        $kapalId = $stmt->fetchColumn();
        return $kapalId === false ? null : (int) $kapalId;
    }

    public function sumByKapal(int $kapalId): string
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(muat_ton), 0) FROM loading_kapal_muat WHERE loading_kapal_id = ?");
        $stmt->execute([$kapalId]);
        return (string) $stmt->fetchColumn();
    }

    public function sumSebelum(int $kapalId, string $tanggal, string $shift): string
    {
        $pdo = Database::getConnection();
        $shift = strtoupper($shift) === 'NIGHT' ? 'NIGHT' : 'DAY';
        $sql = "SELECT COALESCE(SUM(muat_ton), 0)
                FROM loading_kapal_muat
                WHERE loading_kapal_id = ?
                  AND (tanggal < ? OR (tanggal = ? AND FIELD(shift, 'DAY', 'NIGHT') < FIELD(?, 'DAY', 'NIGHT')))";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$kapalId, $tanggal, $tanggal, $shift]);
        return (string) $stmt->fetchColumn();
    }

    public function sumPada(int $kapalId, string $tanggal, string $shift): string
    {
        $pdo = Database::getConnection();
        $shift = strtoupper($shift) === 'NIGHT' ? 'NIGHT' : 'DAY';
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(muat_ton), 0) FROM loading_kapal_muat WHERE loading_kapal_id = ? AND tanggal = ? AND shift = ?");
        $stmt->execute([$kapalId, $tanggal, $shift]);
        return (string) $stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $pdo = Database::getConnection();
        $sql = "INSERT INTO loading_kapal_muat (
                    loading_kapal_id, tanggal, shift, kompartemen_id, muat_ton, petugas, keterangan,
                    created_by, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            (int) $data['loading_kapal_id'],
            $data['tanggal'],
            $data['shift'] ?? 'DAY',
            (int) $data['kompartemen_id'],
            $data['muat_ton'],
            $data['petugas'],
            $data['keterangan'] ?: null,
            (int) $data['created_by'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $pdo = Database::getConnection();
        $sql = "UPDATE loading_kapal_muat SET
                    tanggal = ?, shift = ?, kompartemen_id = ?, muat_ton = ?, petugas = ?, keterangan = ?,
                    updated_by = ?, updated_at = NOW()
                WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['tanggal'],
            $data['shift'] ?? 'DAY',
            (int) $data['kompartemen_id'],
            $data['muat_ton'],
            $data['petugas'],
            $data['keterangan'] ?: null,
            $data['updated_by'] ?? null,
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM loading_kapal_muat WHERE id = ?");
        $stmt->execute([$id]);
    }
}
