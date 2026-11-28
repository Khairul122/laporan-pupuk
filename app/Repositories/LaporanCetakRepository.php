<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

class LaporanCetakRepository
{
    public function findLatestByPeriode(string $jenis, string $mulai, string $selesai, string $shift = 'ALL'): ?array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT * FROM laporan_cetak
                WHERE jenis = ? AND shift = ? AND periode_mulai = ? AND periode_selesai = ?
                ORDER BY revisi DESC LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$jenis, $shift, $mulai, $selesai]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function nextNomorUrut(int $tahun): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT COALESCE(MAX(nomor_urut), 0) + 1 FROM laporan_cetak WHERE tahun = ? FOR UPDATE");
        $stmt->execute([$tahun]);
        return (int) $stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $pdo = Database::getConnection();
        $sql = "INSERT INTO laporan_cetak (
                    tahun, nomor_urut, revisi, nomor_laporan, jenis, shift, periode_mulai, periode_selesai,
                    data_hash, ringkasan_json, jumlah_cetak, dicetak_oleh, created_at, last_printed_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, NOW(), NOW())";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            (int) $data['tahun'],
            (int) $data['nomor_urut'],
            (int) ($data['revisi'] ?? 0),
            $data['nomor_laporan'],
            $data['jenis'],
            $data['shift'] ?? 'ALL',
            $data['periode_mulai'],
            $data['periode_selesai'],
            $data['data_hash'],
            json_encode($data['ringkasan_json'], JSON_UNESCAPED_UNICODE),
            (int) $data['dicetak_oleh'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function touch(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE laporan_cetak SET jumlah_cetak = jumlah_cetak + 1, last_printed_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function listRecent(int $limit = 10): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT lc.*, u.nama AS dicetak_oleh_nama
                FROM laporan_cetak lc
                JOIN users u ON u.id = lc.dicetak_oleh
                ORDER BY lc.last_printed_at DESC
                LIMIT ?";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }
}
