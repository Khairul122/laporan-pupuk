<?php

declare(strict_types=1);

namespace App\Domain\Enum;

enum JenisLaporan: string
{
    case Harian  = 'harian';
    case Bulanan = 'bulanan';
    case Tahunan = 'tahunan';

    public function kode(): string
    {
        return match ($this) {
            self::Harian  => 'H',
            self::Bulanan => 'B',
            self::Tahunan => 'T',
        };
    }

    public function judul(): string
    {
        return match ($this) {
            self::Harian  => 'LAPORAN HARIAN PENGELUARAN PUPUK NPK & H2O2',
            self::Bulanan => 'LAPORAN BULANAN PENGELUARAN PUPUK NPK & H2O2',
            self::Tahunan => 'LAPORAN TAHUNAN PENGELUARAN PUPUK NPK & H2O2',
        };
    }
}
