<?php

declare(strict_types=1);

namespace App\Domain\Policy;

class LoadingKapalPolicy
{
    public static function canEditMuat(array $user, array $muat): bool
    {
        if (($user['role'] ?? '') === 'admin') {
            return true;
        }

        $isOwner = (int) ($muat['created_by'] ?? 0) === (int) ($user['id'] ?? -1);
        $createdDate = substr((string) ($muat['created_at'] ?? ''), 0, 10);
        return $isOwner && $createdDate === date('Y-m-d');
    }

    public static function canDeleteMuat(array $user, array $muat): bool
    {
        return self::canEditMuat($user, $muat);
    }
}
