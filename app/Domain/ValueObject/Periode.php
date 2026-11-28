<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Enum\JenisLaporan;
use DateTimeImmutable;
use InvalidArgumentException;

class Periode
{
    private JenisLaporan $jenis;
    private string $mulai;   // Y-m-d
    private string $selesai; // Y-m-d
    private string $label;   // Mis. "Tanggal 27 November 2026" atau "Bulan November 2026"
    private int $bulan;      // 1-12
    private int $tahun;      // YYYY

    public function __construct(JenisLaporan $jenis, string $mulai, string $selesai, string $label, int $bulan, int $tahun)
    {
        $this->jenis = $jenis;
        $this->mulai = $mulai;
        $this->selesai = $selesai;
        $this->label = $label;
        $this->bulan = $bulan;
        $this->tahun = $tahun;
    }

    public static function harian(string $tanggal): self
    {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $tanggal);
        if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
            throw new InvalidArgumentException("Format tanggal harian harus Y-m-d (diterima: $tanggal)");
        }

        $label = 'Tanggal ' . tanggal_indo($tanggal);
        return new self(
            JenisLaporan::Harian,
            $tanggal,
            $tanggal,
            $label,
            (int) $dt->format('n'),
            (int) $dt->format('Y')
        );
    }

    public static function bulanan(string $bulanTahun): self
    {
        // Format YYYY-MM
        if (!preg_match('/^(\d{4})-(\d{2})$/', $bulanTahun, $matches)) {
            throw new InvalidArgumentException("Format bulan harus YYYY-MM (diterima: $bulanTahun)");
        }

        $tahun = (int) $matches[1];
        $bulan = (int) $matches[2];
        if ($bulan < 1 || $bulan > 12) {
            throw new InvalidArgumentException("Bulan tidak valid ($bulan)");
        }

        $mulai = sprintf('%04d-%02d-01', $tahun, $bulan);
        $dt = new DateTimeImmutable($mulai);
        $selesai = $dt->format('Y-m-t');

        $namaBulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        $label = 'Bulan ' . ($namaBulan[$bulan] ?? '') . " $tahun";

        return new self(JenisLaporan::Bulanan, $mulai, $selesai, $label, $bulan, $tahun);
    }

    public static function tahunan(int|string $tahun): self
    {
        $th = (int) $tahun;
        if ($th < 2000 || $th > 2100) {
            throw new InvalidArgumentException("Tahun tidak valid ($tahun)");
        }

        $mulai = sprintf('%04d-01-01', $th);
        $selesai = sprintf('%04d-12-31', $th);
        $label = "Tahun $th";

        return new self(JenisLaporan::Tahunan, $mulai, $selesai, $label, 12, $th);
    }

    public function getJenis(): JenisLaporan
    {
        return $this->jenis;
    }

    public function getMulai(): string
    {
        return $this->mulai;
    }

    public function getSelesai(): string
    {
        return $this->selesai;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getBulan(): int
    {
        return $this->bulan;
    }

    public function getTahun(): int
    {
        return $this->tahun;
    }
}
