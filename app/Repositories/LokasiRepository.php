<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

class LokasiRepository
{
    public static function kunci(string $nama): string
    {
        $nama = preg_replace(['/^GUDANG/', '/\s2$/'], ['GD', ' II'], strtoupper(trim($nama)));
        return (string) preg_replace('/[^A-Z0-9]/', '', (string) $nama);
    }

    public function all(): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT l.*, jp.kode AS jenis_kode, jp.nama AS jenis_nama
                FROM lokasi l
                LEFT JOIN jenis_pupuk jp ON jp.id = l.jenis_pupuk_id
                ORDER BY l.urutan_tampil ASC, l.kode ASC";
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll() ?: [];
    }

    public function allActive(): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT l.*, jp.kode AS jenis_kode, jp.nama AS jenis_nama
                FROM lokasi l
                LEFT JOIN jenis_pupuk jp ON jp.id = l.jenis_pupuk_id
                WHERE l.is_active = 1
                ORDER BY l.urutan_tampil ASC, l.kode ASC";
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll() ?: [];
    }

    public function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM lokasi WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function isUsed(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT 1 FROM pengeluaran WHERE lokasi_id = ? LIMIT 1");
        $stmt->execute([$id]);
        return (bool) $stmt->fetch();
    }

    public function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("INSERT INTO lokasi (kode, nama, wilayah, jenis_pupuk_id, urutan_tampil, keterangan, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([
            $data['kode'],
            $data['nama'],
            $data['wilayah'] ?? 'LAINNYA',
            !empty($data['jenis_pupuk_id']) ? (int) $data['jenis_pupuk_id'] : null,
            (int) ($data['urutan_tampil'] ?? 100),
            $data['keterangan'] ?: null,
            $data['is_active'] ?? 1,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE lokasi SET kode = ?, nama = ?, wilayah = ?, jenis_pupuk_id = ?, urutan_tampil = ?, keterangan = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([
            $data['kode'],
            $data['nama'],
            $data['wilayah'] ?? 'LAINNYA',
            !empty($data['jenis_pupuk_id']) ? (int) $data['jenis_pupuk_id'] : null,
            (int) ($data['urutan_tampil'] ?? 100),
            $data['keterangan'] ?: null,
            $data['is_active'] ?? 1,
            $id,
        ]);
    }

    public function toggleStatus(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE lokasi SET is_active = IF(is_active = 1, 0, 1), updated_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM lokasi WHERE id = ?");
        $stmt->execute([$id]);
    }
}
