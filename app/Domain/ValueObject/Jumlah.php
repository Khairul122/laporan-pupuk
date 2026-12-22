<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Exception\DomainException;
use InvalidArgumentException;

class Jumlah
{
    private string $raw;

    public function __construct(string|int|float $value)
    {
        $normalized = self::normalize($value);
        if ($normalized === null) {
            throw new InvalidArgumentException('Format jumlah tidak valid.');
        }

        if (bccomp($normalized, '0.00', 2) <= 0) {
            throw new InvalidArgumentException('Jumlah harus lebih besar dari 0.');
        }

        if (bccomp($normalized, '9999999999.99', 2) > 0) {
            throw new InvalidArgumentException('Jumlah melebihi batas maksimum 9.999.999.999,99.');
        }

        $this->raw = $normalized;
    }

    public static function from(string|int|float $value): self
    {
        return new self($value);
    }

    public static function normalize(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $str = trim((string) $value);

        if (str_contains($str, '.') && str_contains($str, ',')) {
            $lastDot = strrpos($str, '.');
            $lastComma = strrpos($str, ',');
            if ($lastComma > $lastDot) {
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif (str_contains($str, ',')) {
            $str = str_replace(',', '.', $str);
        } elseif (preg_match('/^[1-9]\d{0,2}(\.\d{3})+$/', $str)) {
            $str = str_replace('.', '', $str);
        }

        if (!is_numeric($str)) {
            return null;
        }

        $floatVal = (float) $str;
        return number_format($floatVal, 2, '.', '');
    }

    public function getRaw(): string
    {
        return $this->raw;
    }

    public function getFormatted(): string
    {
        return format_angka($this->raw, 2);
    }

    public function __toString(): string
    {
        return $this->raw;
    }
}
