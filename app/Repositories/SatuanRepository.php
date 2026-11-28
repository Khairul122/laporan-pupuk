<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

class SatuanRepository
{
    public function all(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT * FROM satuan ORDER BY nama ASC");
        return $stmt->fetchAll() ?: [];
    }

    public function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM satuan WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function isUsed(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt1 = $pdo->prepare("SELECT 1 FROM jenis_pupuk WHERE satuan_id = ? LIMIT 1");
        $stmt1->execute([$id]);
        if ($stmt1->fetch()) {
            return true;
        }

        $stmt2 = $pdo->prepare("SELECT 1 FROM pengeluaran WHERE satuan_id = ? LIMIT 1");
        $stmt2->execute([$id]);
        return (bool) $stmt2->fetch();
    }

    public function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("INSERT INTO satuan (kode, nama, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
        $stmt->execute([$data['kode'], $data['nama']]);
        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE satuan SET kode = ?, nama = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$data['kode'], $data['nama'], $id]);
    }

    public function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM satuan WHERE id = ?");
        $stmt->execute([$id]);
    }
}
