<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

class StokMasukRepository
{
    public function lockJenisId(int $id): ?int
    {
        $stmt = Database::getConnection()->prepare("SELECT jenis_pupuk_id FROM stok_masuk WHERE id = ? FOR UPDATE");
        $stmt->execute([$id]);
        $jenisId = $stmt->fetchColumn();
        return $jenisId === false ? null : (int) $jenisId;
    }

    public function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT sm.*, jp.nama AS jenis_nama, jp.kode AS jenis_kode, s.kode AS satuan,
                       sk.kode AS kompartemen_kode, sk.nama AS kompartemen_nama
                FROM stok_masuk sm
                JOIN jenis_pupuk jp ON jp.id = sm.jenis_pupuk_id
                JOIN satuan s ON s.id = jp.satuan_id
                JOIN stok_kompartemen sk ON sk.id = sm.kompartemen_id
                WHERE sm.id = ? LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function paginate(array $filter = [], int $page = 1, int $perPage = 25): array
    {
        $pdo = Database::getConnection();
        $where = ['1=1'];
        $params = [];

        if (!empty($filter['mulai'])) {
            $where[] = 'sm.tanggal >= ?';
            $params[] = $filter['mulai'];
        }
        if (!empty($filter['selesai'])) {
            $where[] = 'sm.tanggal <= ?';
            $params[] = $filter['selesai'];
        }
        if (!empty($filter['shift'])) {
            $where[] = 'sm.shift = ?';
            $params[] = strtoupper($filter['shift']);
        }
        if (!empty($filter['jenis_pupuk_id'])) {
            $where[] = 'sm.jenis_pupuk_id = ?';
            $params[] = (int) $filter['jenis_pupuk_id'];
        }

        $whereClause = implode(' AND ', $where);

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM stok_masuk sm WHERE $whereClause");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT sm.*, jp.nama AS jenis_nama, jp.kode AS jenis_kode, jp.warna, s.kode AS satuan,
                       sk.kode AS kompartemen_kode, sk.nama AS kompartemen_nama, u.nama AS dibuat_oleh
                FROM stok_masuk sm
                JOIN jenis_pupuk jp ON jp.id = sm.jenis_pupuk_id
                JOIN satuan s ON s.id = jp.satuan_id
                JOIN stok_kompartemen sk ON sk.id = sm.kompartemen_id
                JOIN users u ON u.id = sm.created_by
                WHERE $whereClause
                ORDER BY sm.tanggal DESC, FIELD(sm.shift, 'NIGHT', 'DAY') ASC, sm.id DESC
                LIMIT ? OFFSET ?";

        $stmt = $pdo->prepare($sql);
        $bindIdx = 1;
        foreach ($params as $p) {
            $stmt->bindValue($bindIdx++, $p);
        }
        $stmt->bindValue($bindIdx++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($bindIdx++, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll() ?: [];

        return [
            'data'      => $rows,
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public function create(array $data): int
    {
        $pdo = Database::getConnection();
        $sql = "INSERT INTO stok_masuk (
                    tanggal, shift, nomor_bukti, jenis_pupuk_id, kompartemen_id, jumlah, sumber, keterangan, created_by, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['tanggal'],
            $data['shift'] ?? 'DAY',
            ($data['nomor_bukti'] ?? null) ?: null,
            (int) $data['jenis_pupuk_id'],
            (int) $data['kompartemen_id'],
            $data['jumlah'],
            ($data['sumber'] ?? null) ?: null,
            ($data['keterangan'] ?? null) ?: null,
            (int) $data['created_by'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $pdo = Database::getConnection();
        $sql = "UPDATE stok_masuk SET
                    tanggal = ?, shift = ?, nomor_bukti = ?, jenis_pupuk_id = ?, kompartemen_id = ?, jumlah = ?, sumber = ?, keterangan = ?, updated_by = ?, updated_at = NOW()
                WHERE id = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['tanggal'],
            $data['shift'] ?? 'DAY',
            $data['nomor_bukti'] ?: null,
            (int) $data['jenis_pupuk_id'],
            (int) $data['kompartemen_id'],
            $data['jumlah'],
            $data['sumber'] ?: null,
            $data['keterangan'] ?: null,
            $data['updated_by'] ?? null,
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM stok_masuk WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function sumByJenisBetween(string $mulai, string $selesai): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT jenis_pupuk_id, COALESCE(SUM(jumlah), 0) AS total
                FROM stok_masuk
                WHERE tanggal BETWEEN ? AND ?
                GROUP BY jenis_pupuk_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$mulai, $selesai]);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
    }
}
