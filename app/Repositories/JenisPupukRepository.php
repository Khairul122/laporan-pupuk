<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

class JenisPupukRepository
{
    public function all(): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT jp.*, s.nama AS satuan_nama, s.kode AS satuan_kode
                FROM jenis_pupuk jp
                JOIN satuan s ON s.id = jp.satuan_id
                ORDER BY jp.kode ASC";
        return $pdo->query($sql)->fetchAll() ?: [];
    }

    public function allActive(): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT jp.*, s.nama AS satuan_nama, s.kode AS satuan_kode
                FROM jenis_pupuk jp
                JOIN satuan s ON s.id = jp.satuan_id
                WHERE jp.is_active = 1
                ORDER BY jp.kode ASC";
        return $pdo->query($sql)->fetchAll() ?: [];
    }

    public function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT jp.*, s.nama AS satuan_nama, s.kode AS satuan_kode
                FROM jenis_pupuk jp
                JOIN satuan s ON s.id = jp.satuan_id
                WHERE jp.id = ? LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Kunci baris jenis pupuk untuk update / transaksi stok (BR-03).
     */
    public function lockForUpdate(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM jenis_pupuk WHERE id = ? FOR UPDATE");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Kunci dua baris urut id naik untuk mencegah deadlock (BR-03).
     */
    public function lockTwoForUpdate(int $id1, int $id2): void
    {
        $ids = [$id1, $id2];
        sort($ids);
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id FROM jenis_pupuk WHERE id IN (?, ?) ORDER BY id ASC FOR UPDATE");
        $stmt->execute($ids);
    }

    public function isUsed(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt1 = $pdo->prepare("SELECT 1 FROM stok_masuk WHERE jenis_pupuk_id = ? LIMIT 1");
        $stmt1->execute([$id]);
        if ($stmt1->fetch()) {
            return true;
        }

        $stmt2 = $pdo->prepare("SELECT 1 FROM pengeluaran WHERE jenis_pupuk_id = ? LIMIT 1");
        $stmt2->execute([$id]);
        if ($stmt2->fetch()) {
            return true;
        }

        $stmt3 = $pdo->prepare("SELECT 1 FROM loading_kapal WHERE jenis_pupuk_id = ? LIMIT 1");
        $stmt3->execute([$id]);
        return (bool) $stmt3->fetch();
    }

    public function create(array $data): int
    {
        $pdo = Database::getConnection();
        $sql = "INSERT INTO jenis_pupuk (
                    kode, nama, satuan_id, stok_minimum, warna, keterangan, is_active, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['kode'],
            $data['nama'],
            (int) $data['satuan_id'],
            $data['stok_minimum'] ?? 0.00,
            $data['warna'] ?? '#206bc4',
            $data['keterangan'] ?: null,
            $data['is_active'] ?? 1,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $pdo = Database::getConnection();
        $sql = "UPDATE jenis_pupuk SET
                    kode = ?, nama = ?, satuan_id = ?, stok_minimum = ?, warna = ?, keterangan = ?, is_active = ?, updated_at = NOW()
                WHERE id = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['kode'],
            $data['nama'],
            (int) $data['satuan_id'],
            $data['stok_minimum'] ?? 0.00,
            $data['warna'] ?? '#206bc4',
            $data['keterangan'] ?: null,
            $data['is_active'] ?? 1,
            $id,
        ]);
    }

    public function toggleStatus(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE jenis_pupuk SET is_active = IF(is_active = 1, 0, 1), updated_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM jenis_pupuk WHERE id = ?");
        $stmt->execute([$id]);
    }
}
