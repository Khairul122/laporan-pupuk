<?php

declare(strict_types=1);

namespace App\Domain\Exception;

class StokTidakCukupException extends DomainException
{
    private string $sisa;
    private string $satuan;

    public function __construct(string $jenisNama, string $sisa, string $satuan)
    {
        $this->sisa = $sisa;
        $this->satuan = $satuan;
        $sisaFmt = format_angka($sisa);
        parent::__construct("Stok {$jenisNama} tidak cukup. Sisa: {$sisaFmt} {$satuan}");
    }

    public function getSisa(): string
    {
        return $this->sisa;
    }

    public function getSatuan(): string
    {
        return $this->satuan;
    }
}
