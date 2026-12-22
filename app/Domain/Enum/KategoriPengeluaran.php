<?php

declare(strict_types=1);

namespace App\Domain\Enum;

enum KategoriPengeluaran: string
{
    case MitraBisnis = 'MITRA_BISNIS';
    case PindahStokTruk = 'PINDAH_STOK_TRUK';
    case PindahStokKapal = 'PINDAH_STOK_KAPAL';
    case Promosi = 'PROMOSI';

    public function label(): string
    {
        return match ($this) {
            self::MitraBisnis     => 'Mitra Bisnis',
            self::PindahStokTruk  => 'Pindah Stok (Truk)',
            self::PindahStokKapal => 'Pindah Stok (Kapal)',
            self::Promosi         => 'Promosi',
        };
    }

    public static function opsiForJenis(string $kodeJenis): array
    {
        $kode = strtoupper(trim($kodeJenis));
        if ($kode === 'H2O2') {
            return [
                ['value' => self::MitraBisnis->value, 'label' => self::MitraBisnis->label()],
                ['value' => self::Promosi->value,     'label' => self::Promosi->label()],
            ];
        }

        return [
            ['value' => self::PindahStokTruk->value,  'label' => self::PindahStokTruk->label()],
            ['value' => self::MitraBisnis->value,     'label' => self::MitraBisnis->label()],
            ['value' => self::Promosi->value,         'label' => self::Promosi->label()],
            ['value' => self::PindahStokKapal->value, 'label' => self::PindahStokKapal->label()],
        ];
    }

    public static function opsiHarian(): array
    {
        return array_map(
            fn (self $k): array => ['value' => $k->value, 'label' => $k->label()],
            [self::PindahStokTruk, self::MitraBisnis, self::Promosi]
        );
    }

    public static function isAllowedForJenis(string $kategori, string $kodeJenis): bool
    {
        $kode = strtoupper(trim($kodeJenis));
        if ($kode === 'H2O2') {
            return in_array($kategori, [self::MitraBisnis->value, self::Promosi->value], true);
        }
        return self::tryFrom($kategori) !== null;
    }

    public static function labelFor(string $value): string
    {
        return self::tryFrom($value)?->label() ?? $value;
    }
}
