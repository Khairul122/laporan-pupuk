<?php

declare(strict_types=1);

namespace App\Domain\Enum;

enum Role: string
{
    case Admin = 'admin';
    case Karyawan = 'karyawan';

    public function label(): string
    {
        return match ($this) {
            self::Admin    => 'Administrator',
            self::Karyawan => 'Karyawan',
        };
    }
}
