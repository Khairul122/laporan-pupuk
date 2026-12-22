<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

class LoadingKapalRepository
{
    public function all(array $filter = []): array
    {
        $pdo = Database::getConnection();
        $where = ['1=1'];
        $params = [];

        if (!empty($filter['status'])) {
            $where[] = 'lk.status = ?';
            $params[] = strtoupper($filter['status']);
        }
        if (!empty($filter['q'])) {
            $q = '%' . trim($filter['q']) . '%';
            $where[] = '(lk.nama_kapal LIKE ? OR lk.gudang_tujuan LIKE ? OR lk.dermaga LIKE ?)';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }

        $whereSql = implode(' AND ', $where);
        $sql = "SELECT lk.*, jp.kode AS jenis_kode, jp.nama AS jenis_nama,
                       COALESCE(m.total_muat, 0) AS total_muat_sistem
                FROM loading_kapal lk
                JOIN jenis_pupuk jp ON jp.id = lk.jenis_pupuk_id
                LEFT JOIN (
                    SELECT loading_kapal_id, SUM(muat_ton) AS total_muat
                    FROM loading_kapal_muat
                    GROUP BY loading_kapal_id
                ) m ON m.loading_kapal_id = lk.id
                WHERE {$whereSql}
                ORDER BY FIELD(lk.status, 'CONTINUED', 'FINISHED') ASC, lk.tanggal_mulai DESC, lk.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public function lockJenisId(int $id): ?int
    {
        $stmt = Database::getConnection()->prepare("SELECT jenis_pupuk_id FROM loading_kapal WHERE id = ? FOR UPDATE");
        $stmt->execute([$id]);
        $jenisId = $stmt->fetchColumn();
        return $jenisId === false ? null : (int) $jenisId;
    }

    public function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT lk.*, jp.kode AS jenis_kode, jp.nama AS jenis_nama
                FROM loading_kapal lk
                JOIN jenis_pupuk jp ON jp.id = lk.jenis_pupuk_id
                WHERE lk.id = ? LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findForDailyReport(string $tanggal): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT lk.*, jp.kode AS jenis_kode, jp.nama AS jenis_nama
                FROM loading_kapal lk
                JOIN jenis_pupuk jp ON jp.id = lk.jenis_pupuk_id
                WHERE lk.tanggal_mulai <= ?
                  AND (lk.tanggal_selesai IS NULL OR lk.tanggal_selesai >= ?)
                ORDER BY FIELD(lk.status, 'CONTINUED', 'FINISHED') ASC, lk.tanggal_mulai ASC, lk.id ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$tanggal, $tanggal]);
        return $stmt->fetchAll() ?: [];
    }

    public function getActiveSummary(): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT lk.*, COALESCE(m.total_muat, 0) AS total_muat_sistem
                FROM loading_kapal lk
                LEFT JOIN (
                    SELECT loading_kapal_id, SUM(muat_ton) AS total_muat
                    FROM loading_kapal_muat
                    GROUP BY loading_kapal_id
                ) m ON m.loading_kapal_id = lk.id
                WHERE lk.status = 'CONTINUED'
                ORDER BY lk.tanggal_mulai DESC, lk.id DESC";
        return $pdo->query($sql)->fetchAll() ?: [];
    }

    public function findForPeriod(string $mulai, string $selesai): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT lk.*, jp.kode AS jenis_kode, jp.nama AS jenis_nama,
                       COALESCE(m.total_muat, 0) AS total_muat_periode,
                       COALESCE(mall.total_muat, 0) AS total_muat_sistem
                FROM loading_kapal lk
                JOIN jenis_pupuk jp ON jp.id = lk.jenis_pupuk_id
                LEFT JOIN (
                    SELECT loading_kapal_id, SUM(muat_ton) AS total_muat
                    FROM loading_kapal_muat
                    WHERE tanggal BETWEEN ? AND ?
                    GROUP BY loading_kapal_id
                ) m ON m.loading_kapal_id = lk.id
                LEFT JOIN (
                    SELECT loading_kapal_id, SUM(muat_ton) AS total_muat
                    FROM loading_kapal_muat
                    GROUP BY loading_kapal_id
                ) mall ON mall.loading_kapal_id = lk.id
                WHERE (lk.tanggal_mulai <= ? AND (lk.tanggal_selesai IS NULL OR lk.tanggal_selesai >= ?))
                   OR m.total_muat > 0
                ORDER BY lk.tanggal_mulai ASC, lk.id ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$mulai, $selesai, $selesai, $mulai]);
        return $stmt->fetchAll() ?: [];
    }

    public function create(array $data): int
    {
        $pdo = Database::getConnection();
        $sql = "INSERT INTO loading_kapal (
                    jenis_pupuk_id, nama_kapal, party_ton, gudang_tujuan, dermaga,
                    tanggal_mulai, muat_awal_ton, tanggal_selesai, status, keterangan,
                    created_by, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            (int) $data['jenis_pupuk_id'],
            $data['nama_kapal'],
            $data['party_ton'],
            $data['gudang_tujuan'],
            $data['dermaga'],
            $data['tanggal_mulai'],
            $data['muat_awal_ton'] ?? '0.00',
            $data['tanggal_selesai'] ?: null,
            $data['status'] ?? 'CONTINUED',
            $data['keterangan'] ?: null,
            (int) $data['created_by'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $pdo = Database::getConnection();
        $sql = "UPDATE loading_kapal SET
                    jenis_pupuk_id = ?, nama_kapal = ?, party_ton = ?, gudang_tujuan = ?, dermaga = ?,
                    tanggal_mulai = ?, muat_awal_ton = ?, tanggal_selesai = ?, status = ?, keterangan = ?,
                    updated_by = ?, updated_at = NOW()
                WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            (int) $data['jenis_pupuk_id'],
            $data['nama_kapal'],
            $data['party_ton'],
            $data['gudang_tujuan'],
            $data['dermaga'],
            $data['tanggal_mulai'],
            $data['muat_awal_ton'] ?? '0.00',
            $data['tanggal_selesai'] ?: null,
            $data['status'] ?? 'CONTINUED',
            $data['keterangan'] ?: null,
            $data['updated_by'] ?? null,
            $id,
        ]);
    }

    public function setStatus(int $id, string $status, ?string $tanggalSelesai, ?int $updatedBy = null): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE loading_kapal SET status = ?, tanggal_selesai = ?, updated_by = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $tanggalSelesai, $updatedBy, $id]);
    }

    public function hasMuat(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT 1 FROM loading_kapal_muat WHERE loading_kapal_id = ? LIMIT 1");
        $stmt->execute([$id]);
        return (bool) $stmt->fetch();
    }

    public function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM loading_kapal WHERE id = ?");
        $stmt->execute([$id]);
    }
}
