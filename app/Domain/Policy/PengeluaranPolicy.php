<?php

declare(strict_types=1);

namespace App\Domain\Policy;

use DateTimeImmutable;

class PengeluaranPolicy
{
    /**
     * Karyawan hanya boleh mengedit/menghapus pengeluaran miliknya pada hari yang sama (WIB).
     * Admin boleh mengedit/menghapus semua data.
     */
    public static function canModify(array $user, array $pengeluaran, ?DateTimeImmutable $now = null): bool
    {
        if (($user['role'] ?? '') === 'admin') {
            return true;
        }

        $now = $now ?? new DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta'));
        $today = $now->format('Y-m-d');

        $isOwner = (int) ($pengeluaran['created_by'] ?? 0) === (int) ($user['id'] ?? -1);
        $createdAt = substr((string) ($pengeluaran['created_at'] ?? ''), 0, 10);

        return $isOwner && $createdAt === $today;
    }

    public static function canEdit(array $user, array $pengeluaran, ?DateTimeImmutable $now = null): bool
    {
        return self::canModify($user, $pengeluaran, $now);
    }

    public static function canDelete(array $user, array $pengeluaran, ?DateTimeImmutable $now = null): bool
    {
        return self::canModify($user, $pengeluaran, $now);
    }
}
