<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

class PengaturanRepository
{
    public function get(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT * FROM pengaturan WHERE id = 1 LIMIT 1");
        $row = $stmt->fetch();
        return $row ?: [];
    }

    public function update(array $data, ?int $updatedBy = null): void
    {
        $pdo = Database::getConnection();
        $sql = "UPDATE pengaturan SET
                    nama_instansi = ?,
                    sub_instansi = ?,
                    alamat = ?,
                    telepon = ?,
                    email = ?,
                    website = ?,
                    logo_path = ?,
                    logo_kanan_path = ?,
                    kota_laporan = ?,
                    prefix_nomor = ?,
                    judul_laporan_1 = ?,
                    judul_laporan_2 = ?,
                    judul_laporan_3 = ?,
                    dermaga_default = ?,
                    pembuat_nama = ?,
                    pembuat_jabatan = ?,
                    pembuat_nip = ?,
                    mengetahui_nama = ?,
                    mengetahui_jabatan = ?,
                    mengetahui_nip = ?,
                    updated_by = ?,
                    updated_at = NOW()
                WHERE id = 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['nama_instansi'],
            $data['sub_instansi'] ?: null,
            $data['alamat'],
            $data['telepon'] ?: null,
            $data['email'] ?: null,
            $data['website'] ?: null,
            $data['logo_path'] ?? null,
            $data['logo_kanan_path'] ?? null,
            $data['kota_laporan'],
            $data['prefix_nomor'] ?: 'LAP-PUPUK',
            $data['judul_laporan_1'] ?: 'DAILY STOCK',
            $data['judul_laporan_2'] ?: 'PENGELUARAN DAN PENJUALAN',
            $data['judul_laporan_3'] ?: 'PUPUK NPK - H2O2',
            $data['dermaga_default'] ?: 'DERMAGA TUKS II PIM',
            $data['pembuat_nama'] ?: null,
            $data['pembuat_jabatan'] ?: null,
            $data['pembuat_nip'] ?: null,
            $data['mengetahui_nama'] ?: null,
            $data['mengetahui_jabatan'] ?: null,
            $data['mengetahui_nip'] ?: null,
            $updatedBy,
        ]);
    }
}
