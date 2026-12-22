<?php

declare(strict_types=1);

namespace App\Domain\Enum;

enum Shift: string
{
    case Day = 'DAY';
    case Swing = 'NIGHT';

    public function label(): string
    {
        return match ($this) {
            self::Day   => 'Day Shift',
            self::Swing => 'Swing Shift',
        };
    }

    public function reportLabel(): string
    {
        return match ($this) {
            self::Day   => 'DAY SHIFT',
            self::Swing => 'SWING SHIFT',
        };
    }

    public static function opsi(): array
    {
        return [
            ['value' => self::Day->value,   'label' => self::Day->label()],
            ['value' => self::Swing->value, 'label' => self::Swing->label()],
        ];
    }

    public static function fromInput(?string $value, self $default = self::Day): self
    {
        $val = strtoupper(trim((string) $value));
        return self::tryFrom($val) ?? $default;
    }
}
