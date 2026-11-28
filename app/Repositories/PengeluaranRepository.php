<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

class PengeluaranRepository
{
    public function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT p.*, jp.nama AS jenis_nama, jp.kode AS jenis_kode, jp.warna,
                       s.kode AS satuan, l.nama AS lokasi_nama, l.kode AS lokasi_kode, l.wilayah,
                       sk.kode AS kompartemen_kode, sk.nama AS kompartemen_nama,
                       u.nama AS pembuat_nama
                FROM pengeluaran p
                JOIN jenis_pupuk jp ON jp.id = p.jenis_pupuk_id
                JOIN satuan s ON s.id = p.satuan_id
                JOIN lokasi l ON l.id = p.lokasi_id
                JOIN stok_kompartemen sk ON sk.id = p.kompartemen_id
                JOIN users u ON u.id = p.created_by
                WHERE p.id = ? LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function paginate(array $filter = [], int $page = 1, int $perPage = 25): array
    {
        $pdo = Database::getConnection();
        [$whereClause, $params] = $this->buildFilterConditions($filter);

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM pengeluaran p JOIN lokasi l ON l.id = p.lokasi_id WHERE $whereClause");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT p.*, jp.nama AS jenis_nama, jp.kode AS jenis_kode, jp.warna,
                       s.kode AS satuan, l.nama AS lokasi_nama, l.kode AS lokasi_kode, l.wilayah,
                       sk.kode AS kompartemen_kode, sk.nama AS kompartemen_nama,
                       u.nama AS dibuat_oleh
                FROM pengeluaran p
                JOIN jenis_pupuk jp ON jp.id = p.jenis_pupuk_id
                JOIN satuan s ON s.id = p.satuan_id
                JOIN lokasi l ON l.id = p.lokasi_id
                JOIN stok_kompartemen sk ON sk.id = p.kompartemen_id
                JOIN users u ON u.id = p.created_by
                WHERE $whereClause
                ORDER BY p.tanggal DESC, FIELD(p.shift, 'NIGHT', 'DAY') ASC, p.id DESC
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

    public function sumTotalPerJenis(array $filter = []): array
    {
        $pdo = Database::getConnection();
        [$whereClause, $params] = $this->buildFilterConditions($filter);

        $sql = "SELECT jp.id, jp.kode, jp.nama, s.kode AS satuan, COALESCE(SUM(p.jumlah), 0) AS total
                FROM jenis_pupuk jp
                JOIN satuan s ON s.id = jp.satuan_id
                LEFT JOIN (
                    SELECT p.jenis_pupuk_id, p.jumlah
                    FROM pengeluaran p
                    JOIN lokasi l ON l.id = p.lokasi_id
                    WHERE $whereClause
                ) p ON p.jenis_pupuk_id = jp.id
                GROUP BY jp.id, jp.kode, jp.nama, s.kode
                ORDER BY jp.kode ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public function getAllForExport(array $filter = []): array
    {
        $pdo = Database::getConnection();
        [$whereClause, $params] = $this->buildFilterConditions($filter);

        $sql = "SELECT p.*, jp.nama AS jenis_nama, jp.kode AS jenis_kode,
                       s.kode AS satuan, l.nama AS lokasi_nama, l.kode AS lokasi_kode, l.wilayah,
                       sk.kode AS kompartemen_kode, sk.nama AS kompartemen_nama,
                       u.nama AS dibuat_oleh
                FROM pengeluaran p
                JOIN jenis_pupuk jp ON jp.id = p.jenis_pupuk_id
                JOIN satuan s ON s.id = p.satuan_id
                JOIN lokasi l ON l.id = p.lokasi_id
                JOIN stok_kompartemen sk ON sk.id = p.kompartemen_id
                JOIN users u ON u.id = p.created_by
                WHERE $whereClause
                ORDER BY p.tanggal ASC, FIELD(p.shift, 'DAY', 'NIGHT') ASC, p.id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public function create(array $data): int
    {
        $pdo = Database::getConnection();
        $sql = "INSERT INTO pengeluaran (
                    tanggal, shift, jenis_pupuk_id, kompartemen_id, jumlah, satuan_id, lokasi_id,
                    kategori_pengeluaran, jumlah_truk, keperluan, petugas, keterangan, created_by, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['tanggal'],
            $data['shift'] ?? 'DAY',
            (int) $data['jenis_pupuk_id'],
            (int) $data['kompartemen_id'],
            $data['jumlah'],
            (int) $data['satuan_id'],
            (int) $data['lokasi_id'],
            $data['kategori_pengeluaran'] ?? 'PINDAH_STOK_TRUK',
            (int) ($data['jumlah_truk'] ?? 0),
            $data['keperluan'],
            $data['petugas'],
            $data['keterangan'] ?? null,
            (int) $data['created_by'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $pdo = Database::getConnection();
        $sql = "UPDATE pengeluaran SET
                    tanggal = ?, shift = ?, jenis_pupuk_id = ?, kompartemen_id = ?, jumlah = ?, satuan_id = ?, lokasi_id = ?,
                    kategori_pengeluaran = ?, jumlah_truk = ?, keperluan = ?, petugas = ?, keterangan = ?, updated_by = ?, updated_at = NOW()
                WHERE id = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['tanggal'],
            $data['shift'] ?? 'DAY',
            (int) $data['jenis_pupuk_id'],
            (int) $data['kompartemen_id'],
            $data['jumlah'],
            (int) $data['satuan_id'],
            (int) $data['lokasi_id'],
            $data['kategori_pengeluaran'] ?? 'PINDAH_STOK_TRUK',
            (int) ($data['jumlah_truk'] ?? 0),
            $data['keperluan'],
            $data['petugas'],
            $data['keterangan'] ?: null,
            $data['updated_by'] ?? null,
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM pengeluaran WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function sumByJenisBetween(string $mulai, string $selesai): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT jenis_pupuk_id, COALESCE(SUM(jumlah), 0) AS total
                FROM pengeluaran
                WHERE tanggal BETWEEN ? AND ?
                GROUP BY jenis_pupuk_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$mulai, $selesai]);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
    }

    public function getRecent(int $limit = 5): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT p.*, jp.nama AS jenis_nama, jp.kode AS jenis_kode, jp.warna,
                       s.kode AS satuan, l.nama AS lokasi_nama, l.kode AS lokasi_kode,
                       u.nama AS dibuat_oleh
                FROM pengeluaran p
                JOIN jenis_pupuk jp ON jp.id = p.jenis_pupuk_id
                JOIN satuan s ON s.id = p.satuan_id
                JOIN lokasi l ON l.id = p.lokasi_id
                JOIN users u ON u.id = p.created_by
                ORDER BY p.tanggal DESC, p.id DESC
                LIMIT ?";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    public function getDailyTrend(int $days = 30): array
    {
        $pdo = Database::getConnection();
        $startDate = date('Y-m-d', strtotime("-{$days} days"));

        $sql = "SELECT p.tanggal, p.jenis_pupuk_id, SUM(p.jumlah) AS total
                FROM pengeluaran p
                WHERE p.tanggal >= ?
                GROUP BY p.tanggal, p.jenis_pupuk_id
                ORDER BY p.tanggal ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$startDate]);
        return $stmt->fetchAll() ?: [];
    }

    public function getByLokasiCurrentMonth(): array
    {
        $pdo = Database::getConnection();
        $start = date('Y-m-01');
        $end = date('Y-m-t');

        $sql = "SELECT l.nama AS lokasi_nama, p.jenis_pupuk_id, SUM(p.jumlah) AS total
                FROM pengeluaran p
                JOIN lokasi l ON l.id = p.lokasi_id
                WHERE p.tanggal BETWEEN ? AND ?
                GROUP BY l.id, l.nama, p.jenis_pupuk_id
                ORDER BY l.nama ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$start, $end]);
        return $stmt->fetchAll() ?: [];
    }

    public function getKeperluanDistributionCurrentMonth(int $limit = 10): array
    {
        $pdo = Database::getConnection();
        $start = date('Y-m-01');
        $end = date('Y-m-t');

        $sql = "SELECT p.keperluan, SUM(p.jumlah) AS total
                FROM pengeluaran p
                WHERE p.tanggal BETWEEN ? AND ?
                GROUP BY p.keperluan
                ORDER BY total DESC
                LIMIT ?";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(1, $start);
        $stmt->bindValue(2, $end);
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    public function getKeperluanDistributionByJenisCurrentMonth(): array
    {
        $pdo = Database::getConnection();
        $start = date('Y-m-01');
        $end = date('Y-m-t');

        $sql = "SELECT p.jenis_pupuk_id, p.keperluan, SUM(p.jumlah) AS total
                FROM pengeluaran p
                WHERE p.tanggal BETWEEN ? AND ?
                GROUP BY p.jenis_pupuk_id, p.keperluan
                ORDER BY p.jenis_pupuk_id ASC, total DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$start, $end]);
        return $stmt->fetchAll() ?: [];
    }

    public function countToday(): int
    {
        $pdo = Database::getConnection();
        $today = date('Y-m-d');
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM pengeluaran WHERE tanggal = ?");
        $stmt->execute([$today]);
        return (int) $stmt->fetchColumn();
    }

    public function countCurrentMonth(): int
    {
        $pdo = Database::getConnection();
        $start = date('Y-m-01');
        $end = date('Y-m-t');
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM pengeluaran WHERE tanggal BETWEEN ? AND ?");
        $stmt->execute([$start, $end]);
        return (int) $stmt->fetchColumn();
    }

    public function countTodayByUser(int $userId): int
    {
        $pdo = Database::getConnection();
        $today = date('Y-m-d');
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM pengeluaran WHERE created_by = ? AND tanggal = ?");
        $stmt->execute([$userId, $today]);
        return (int) $stmt->fetchColumn();
    }

    private function buildFilterConditions(array $filter): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filter['mulai'])) {
            $where[] = 'p.tanggal >= ?';
            $params[] = $filter['mulai'];
        }
        if (!empty($filter['selesai'])) {
            $where[] = 'p.tanggal <= ?';
            $params[] = $filter['selesai'];
        }
        if (!empty($filter['shift'])) {
            $where[] = 'p.shift = ?';
            $params[] = strtoupper($filter['shift']);
        }
        if (!empty($filter['kategori'])) {
            $where[] = 'p.kategori_pengeluaran = ?';
            $params[] = strtoupper($filter['kategori']);
        }
        if (!empty($filter['jenis_pupuk_id'])) {
            $where[] = 'p.jenis_pupuk_id = ?';
            $params[] = (int) $filter['jenis_pupuk_id'];
        }
        if (!empty($filter['lokasi_id'])) {
            $where[] = 'p.lokasi_id = ?';
            $params[] = (int) $filter['lokasi_id'];
        }
        if (!empty($filter['q'])) {
            $search = '%' . trim($filter['q']) . '%';
            $where[] = '(p.keperluan LIKE ? OR p.petugas LIKE ? OR p.keterangan LIKE ? OR l.nama LIKE ?)';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        return [implode(' AND ', $where), $params];
    }
}
