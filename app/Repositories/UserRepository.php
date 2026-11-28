<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

class UserRepository
{
    public function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByUsername(string $username): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function all(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT * FROM users ORDER BY nama ASC");
        return $stmt->fetchAll() ?: [];
    }

    public function create(array $data): int
    {
        $pdo = Database::getConnection();
        $sql = "INSERT INTO users (
                    nama, username, email, nip, jabatan, role, password_hash, is_active, must_change_password, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['nama'],
            $data['username'],
            $data['email'] ?: null,
            $data['nip'] ?: null,
            $data['jabatan'] ?: null,
            $data['role'] ?? 'karyawan',
            $data['password_hash'],
            $data['is_active'] ?? 1,
            $data['must_change_password'] ?? 0,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $pdo = Database::getConnection();
        $sql = "UPDATE users SET
                    nama = ?, username = ?, email = ?, nip = ?, jabatan = ?, role = ?, is_active = ?, updated_at = NOW()
                WHERE id = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['nama'],
            $data['username'],
            $data['email'] ?: null,
            $data['nip'] ?: null,
            $data['jabatan'] ?: null,
            $data['role'],
            $data['is_active'] ?? 1,
            $id,
        ]);
    }

    public function updateProfile(int $id, array $data): void
    {
        $pdo = Database::getConnection();
        $sql = "UPDATE users SET
                    nama = ?, email = ?, nip = ?, jabatan = ?, updated_at = NOW()
                WHERE id = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['nama'],
            $data['email'] ?: null,
            $data['nip'] ?: null,
            $data['jabatan'] ?: null,
            $id,
        ]);
    }

    public function updatePassword(int $id, string $hash, int $mustChange = 0): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, must_change_password = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$hash, $mustChange, $id]);
    }

    public function updateLastLogin(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function countActiveAdmins(): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1");
        return (int) $stmt->fetchColumn();
    }

    public function toggleStatus(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE users SET is_active = IF(is_active = 1, 0, 1), updated_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
    }
}
