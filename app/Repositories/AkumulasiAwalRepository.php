<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class AkumulasiAwalRepository
{
    public function getByTahun(int $tahun): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT * FROM akumulasi_awal_tahunan WHERE tahun = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$tahun]);
        return $stmt->fetchAll() ?: [];
    }

    public function findRow(int $tahun, int $jenisPupukId, string $kategori): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM akumulasi_awal_tahunan WHERE tahun = ? AND jenis_pupuk_id = ? AND kategori_pengeluaran = ? LIMIT 1");
        $stmt->execute([$tahun, $jenisPupukId, $kategori]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function upsert(
        int $tahun,
        int $jenisPupukId,
        string $kategori,
        string $jumlahAwal,
        ?string $cutoffTanggal,
        string $cutoffShift,
        ?string $keterangan,
        int $userId
    ): void {
        $pdo = Database::getConnection();
        $sql = "INSERT INTO akumulasi_awal_tahunan (
                    tahun, jenis_pupuk_id, kategori_pengeluaran, jumlah_awal, cutoff_tanggal, cutoff_shift, keterangan, updated_by, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ON DUPLICATE KEY UPDATE
                    jumlah_awal = VALUES(jumlah_awal),
                    cutoff_tanggal = VALUES(cutoff_tanggal),
                    cutoff_shift = VALUES(cutoff_shift),
                    keterangan = VALUES(keterangan),
                    updated_by = VALUES(updated_by),
                    updated_at = NOW()";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $tahun,
            $jenisPupukId,
            $kategori,
            $jumlahAwal,
            $cutoffTanggal ?: null,
            $cutoffShift,
            $keterangan ?: null,
            $userId,
        ]);
    }

    /**
     * Hitung total transaksi tahun $tahun setelah (cutoff_tanggal, cutoff_shift) s.d. (sampaiTgl, sampaiShift) (BR-18).
     */
    public function sumTransaksiSetelahCutoff(
        int $tahun,
        int $jenisPupukId,
        string $kategori,
        ?string $cutoffTgl,
        string $cutoffShift,
        string $sampaiTgl,
        string $sampaiShift
    ): string {
        $pdo = Database::getConnection();
        $sampaiShift = strtoupper($sampaiShift) === 'NIGHT' ? 'NIGHT' : 'DAY';
        $cutoffShift = strtoupper($cutoffShift) === 'DAY' ? 'DAY' : 'NIGHT';

        $params = [$tahun, $jenisPupukId, $kategori];
        $where = "YEAR(p.tanggal) = ? AND p.jenis_pupuk_id = ? AND p.kategori_pengeluaran = ?";

        if ($cutoffTgl !== null && $cutoffTgl !== '') {
            $where .= " AND (p.tanggal > ? OR (p.tanggal = ? AND FIELD(p.shift, 'DAY', 'NIGHT') > FIELD(?, 'DAY', 'NIGHT')))";
            $params[] = $cutoffTgl;
            $params[] = $cutoffTgl;
            $params[] = $cutoffShift;
        }

        $where .= " AND (p.tanggal < ? OR (p.tanggal = ? AND FIELD(p.shift, 'DAY', 'NIGHT') <= FIELD(?, 'DAY', 'NIGHT')))";
        $params[] = $sampaiTgl;
        $params[] = $sampaiTgl;
        $params[] = $sampaiShift;

        $stmt = $pdo->prepare("SELECT COALESCE(SUM(p.jumlah), 0) FROM pengeluaran p WHERE {$where}");
        $stmt->execute($params);
        $total = (string) $stmt->fetchColumn();

        if ($kategori === 'PINDAH_STOK_KAPAL') {
            $paramsShip = [$tahun, $jenisPupukId];
            $whereShip = "YEAR(lkm.tanggal) = ? AND lk.jenis_pupuk_id = ?";

            if ($cutoffTgl !== null && $cutoffTgl !== '') {
                $whereShip .= " AND (lkm.tanggal > ? OR (lkm.tanggal = ? AND FIELD(lkm.shift, 'DAY', 'NIGHT') > FIELD(?, 'DAY', 'NIGHT')))";
                $paramsShip[] = $cutoffTgl;
                $paramsShip[] = $cutoffTgl;
                $paramsShip[] = $cutoffShift;
            }

            $whereShip .= " AND (lkm.tanggal < ? OR (lkm.tanggal = ? AND FIELD(lkm.shift, 'DAY', 'NIGHT') <= FIELD(?, 'DAY', 'NIGHT')))";
            $paramsShip[] = $sampaiTgl;
            $paramsShip[] = $sampaiTgl;
            $paramsShip[] = $sampaiShift;

            $stmtShip = $pdo->prepare("
                SELECT COALESCE(SUM(lkm.muat_ton), 0)
                FROM loading_kapal_muat lkm
                JOIN loading_kapal lk ON lk.id = lkm.loading_kapal_id
                WHERE {$whereShip}
            ");
            $stmtShip->execute($paramsShip);
            $shipTotal = (string) $stmtShip->fetchColumn();
            $total = bcadd($total, $shipTotal, 2);
        }

        return $total;
    }

    /**
     * Hitung total periode tahunan (akumulasi_awal + transaksi setelah cutoff s.d. tanggal & shift).
     */
    public function getTotalPeriodeSampai(int $tahun, int $jenisPupukId, string $kategori, string $sampaiTgl, string $sampaiShift): string
    {
        $row = $this->findRow($tahun, $jenisPupukId, $kategori);
        $awal = $row ? (string) $row['jumlah_awal'] : '0.00';
        $cutoffTgl = $row ? ($row['cutoff_tanggal'] ?? null) : null;
        $cutoffShift = $row ? (string) ($row['cutoff_shift'] ?? 'NIGHT') : 'NIGHT';

        // Jika tanggal laporan berada sebelum/sama dengan cutoff, hanya kembalikan transaksi murni s.d. tanggal tsb bila tanpa cutoff, atau hitung proporsional
        $setelahCutoff = $this->sumTransaksiSetelahCutoff($tahun, $jenisPupukId, $kategori, $cutoffTgl, $cutoffShift, $sampaiTgl, $sampaiShift);
        return bcadd($awal, $setelahCutoff, 2);
    }
}
