<?php

declare(strict_types=1);

namespace App\Domain\Policy;

class UserPolicy
{
    /**
     * Admin terakhir tidak dapat dinonaktifkan atau diturunkan role-nya.
     */
    public static function canDeactivate(int $targetUserId, int $activeAdminCount, int $currentUserId): bool
    {
        if ($targetUserId === $currentUserId && $activeAdminCount <= 1) {
            return false;
        }
        return true;
    }

    public static function canChangeRole(int $targetUserId, string $newRole, int $activeAdminCount, int $currentUserId): bool
    {
        if ($newRole !== 'admin' && $targetUserId === $currentUserId && $activeAdminCount <= 1) {
            return false;
        }
        return true;
    }
}
