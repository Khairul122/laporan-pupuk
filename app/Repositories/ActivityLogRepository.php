<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

class ActivityLogRepository
{
    public function create(array $data): void
    {
        $pdo = Database::getConnection();
        $sql = "INSERT INTO activity_logs (
                    user_id, aksi, modul, entitas_id, deskripsi, data_lama, data_baru, ip_address, user_agent, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['user_id'] ?? null,
            $data['aksi'],
            $data['modul'],
            $data['entitas_id'] ?? null,
            $data['deskripsi'],
            isset($data['data_lama']) ? json_encode($data['data_lama'], JSON_UNESCAPED_UNICODE) : null,
            isset($data['data_baru']) ? json_encode($data['data_baru'], JSON_UNESCAPED_UNICODE) : null,
            $data['ip_address'] ?? null,
            $data['user_agent'] ?? null,
        ]);
    }

    public function paginate(array $filter = [], int $page = 1, int $perPage = 25): array
    {
        $pdo = Database::getConnection();
        $where = ['1=1'];
        $params = [];

        if (!empty($filter['mulai'])) {
            $where[] = 'al.created_at >= ?';
            $params[] = $filter['mulai'] . ' 00:00:00';
        }
        if (!empty($filter['selesai'])) {
            $where[] = 'al.created_at <= ?';
            $params[] = $filter['selesai'] . ' 23:59:59';
        }
        if (!empty($filter['user_id'])) {
            $where[] = 'al.user_id = ?';
            $params[] = (int) $filter['user_id'];
        }
        if (!empty($filter['modul'])) {
            $where[] = 'al.modul = ?';
            $params[] = $filter['modul'];
        }

        $whereClause = implode(' AND ', $where);

        // Hitung total
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM activity_logs al WHERE $whereClause");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT al.*, u.nama AS user_nama
                FROM activity_logs al
                LEFT JOIN users u ON u.id = al.user_id
                WHERE $whereClause
                ORDER BY al.id DESC
                LIMIT ? OFFSET ?";

        $stmt = $pdo->prepare($sql);
        $bindIdx = 1;
        foreach ($params as $p) {
            $stmt->bindValue($bindIdx++, $p);
        }
        $stmt->bindValue($bindIdx++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($bindIdx++, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        return [
            'data'      => $rows,
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public function getDistinctModules(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT DISTINCT modul FROM activity_logs ORDER BY modul ASC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }
}
