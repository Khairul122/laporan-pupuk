<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

class KompartemenRepository
{
    public function allActive(): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT sk.*, jp.kode AS jenis_kode, jp.nama AS jenis_nama
                FROM stok_kompartemen sk
                JOIN jenis_pupuk jp ON jp.id = sk.jenis_pupuk_id
                WHERE sk.is_active = 1
                ORDER BY sk.jenis_pupuk_id ASC, sk.urutan ASC";
        return $pdo->query($sql)->fetchAll() ?: [];
    }

    public function byJenis(int $jenisPupukId): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT * FROM stok_kompartemen
                WHERE jenis_pupuk_id = ? AND is_active = 1
                ORDER BY urutan ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$jenisPupukId]);
        return $stmt->fetchAll() ?: [];
    }

    public function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT sk.*, jp.kode AS jenis_kode, jp.nama AS jenis_nama, s.kode AS satuan_kode
                FROM stok_kompartemen sk
                JOIN jenis_pupuk jp ON jp.id = sk.jenis_pupuk_id
                JOIN satuan s ON s.id = jp.satuan_id
                WHERE sk.id = ? LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByKode(int $jenisPupukId, string $kode): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM stok_kompartemen WHERE jenis_pupuk_id = ? AND kode = ? LIMIT 1");
        $stmt->execute([$jenisPupukId, $kode]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function allGroupedByJenis(): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT v.*
                FROM v_stok_kompartemen v
                WHERE v.is_active = 1
                ORDER BY v.jenis_pupuk_id ASC, v.urutan ASC";
        $rows = $pdo->query($sql)->fetchAll() ?: [];

        $grouped = [];
        foreach ($rows as $r) {
            $jid = (int) $r['jenis_pupuk_id'];
            $grouped[$jid][] = [
                'id'        => (int) $r['kompartemen_id'],
                'kode'      => (string) $r['kode'],
                'nama'      => (string) $r['nama'],
                'grup_nama' => $r['grup_nama'] ?? null,
                'sisa'      => (string) $r['sisa'],
                'sisa_fmt'  => format_angka($r['sisa']),
            ];
        }
        return $grouped;
    }
}
