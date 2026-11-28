<?php

declare(strict_types=1);

namespace App\Domain\Enum;

enum Shift: string
{
    case Day = 'DAY';
    case Night = 'NIGHT';

    public function label(): string
    {
        return match ($this) {
            self::Day   => 'Day Shift',
            self::Night => 'Night Shift',
        };
    }

    public function reportLabel(): string
    {
        return match ($this) {
            self::Day   => 'DAY SHIFT',
            self::Night => 'NIGHT SHIFT',
        };
    }

    public static function opsi(): array
    {
        return [
            ['value' => self::Day->value,   'label' => self::Day->label()],
            ['value' => self::Night->value, 'label' => self::Night->label()],
        ];
    }

    public static function fromInput(?string $value, self $default = self::Day): self
    {
        $val = strtoupper(trim((string) $value));
        return self::tryFrom($val) ?? $default;
    }
}
