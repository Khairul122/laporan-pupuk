<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class StokRepository
{
    public function getSisa(int $jenisPupukId): string
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT sisa FROM v_stok_pupuk WHERE jenis_pupuk_id = ? LIMIT 1");
        $stmt->execute([$jenisPupukId]);
        $val = $stmt->fetchColumn();
        return $val !== false && $val !== null ? (string) $val : '0.00';
    }

    public function getSisaKompartemen(int $kompartemenId): string
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT sisa FROM v_stok_kompartemen WHERE kompartemen_id = ? LIMIT 1");
        $stmt->execute([$kompartemenId]);
        $val = $stmt->fetchColumn();
        return $val !== false && $val !== null ? (string) $val : '0.00';
    }

    public function getSisaKompartemenList(int $jenisPupukId): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT kompartemen_id AS id, kode, nama, grup_nama, sisa
                FROM v_stok_kompartemen
                WHERE jenis_pupuk_id = ? AND is_active = 1
                ORDER BY urutan ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$jenisPupukId]);
        $rows = $stmt->fetchAll() ?: [];

        $out = [];
        foreach ($rows as $r) {
            $sisa = (string) ($r['sisa'] ?? '0.00');
            $out[] = [
                'id'        => (int) $r['id'],
                'kode'      => (string) $r['kode'],
                'nama'      => (string) $r['nama'],
                'grup_nama' => $r['grup_nama'] ?? null,
                'sisa'      => $sisa,
                'sisa_fmt'  => format_angka($sisa),
            ];
        }
        return $out;
    }

    public function getSisaKompartemenSampai(int $kompartemenId, string $tanggal, string $shift): string
    {
        $pdo = Database::getConnection();
        $shift = strtoupper($shift) === 'NIGHT' ? 'NIGHT' : 'DAY';

        $cond = "(tanggal < ? OR (tanggal = ? AND FIELD(shift, 'DAY', 'NIGHT') <= FIELD(?, 'DAY', 'NIGHT')))";

        $stmtIn = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) FROM stok_masuk WHERE kompartemen_id = ? AND {$cond}");
        $stmtIn->execute([$kompartemenId, $tanggal, $tanggal, $shift]);
        $in = (string) $stmtIn->fetchColumn();

        $stmtOut = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) FROM pengeluaran WHERE kompartemen_id = ? AND {$cond}");
        $stmtOut->execute([$kompartemenId, $tanggal, $tanggal, $shift]);
        $out = (string) $stmtOut->fetchColumn();

        $stmtShip = $pdo->prepare("SELECT COALESCE(SUM(muat_ton), 0) FROM loading_kapal_muat WHERE kompartemen_id = ? AND {$cond}");
        $stmtShip->execute([$kompartemenId, $tanggal, $tanggal, $shift]);
        $ship = (string) $stmtShip->fetchColumn();

        return bcsub($in, bcadd($out, $ship, 2), 2);
    }

    public function getSisaKompartemenMapSampai(int $jenisPupukId, string $tanggal, string $shift): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id, kode, nama, grup_nama FROM stok_kompartemen WHERE jenis_pupuk_id = ? AND is_active = 1 ORDER BY urutan ASC");
        $stmt->execute([$jenisPupukId]);
        $rows = $stmt->fetchAll() ?: [];

        $map = [];
        foreach ($rows as $r) {
            $kid = (int) $r['id'];
            $kode = (string) $r['kode'];
            $map[$kode] = $this->getSisaKompartemenSampai($kid, $tanggal, $shift);
        }
        return $map;
    }

    public function getRingkasan(): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT v.*, jp.warna
                FROM v_stok_pupuk v
                JOIN jenis_pupuk jp ON jp.id = v.jenis_pupuk_id
                ORDER BY v.kode ASC";
        return $pdo->query($sql)->fetchAll() ?: [];
    }

    public function getSaldoSebelum(int $jenisPupukId, string $tanggal): string
    {
        $pdo = Database::getConnection();

        $stmtIn = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) FROM stok_masuk WHERE jenis_pupuk_id = ? AND tanggal < ?");
        $stmtIn->execute([$jenisPupukId, $tanggal]);
        $in = (string) $stmtIn->fetchColumn();

        $stmtOut = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) FROM pengeluaran WHERE jenis_pupuk_id = ? AND tanggal < ?");
        $stmtOut->execute([$jenisPupukId, $tanggal]);
        $out = (string) $stmtOut->fetchColumn();

        $stmtShip = $pdo->prepare("
            SELECT COALESCE(SUM(lkm.muat_ton), 0)
            FROM loading_kapal_muat lkm
            JOIN loading_kapal lk ON lk.id = lkm.loading_kapal_id
            WHERE lk.jenis_pupuk_id = ? AND lkm.tanggal < ?
        ");
        $stmtShip->execute([$jenisPupukId, $tanggal]);
        $ship = (string) $stmtShip->fetchColumn();

        return bcsub($in, bcadd($out, $ship, 2), 2);
    }

    public function sumKeluarByJenisBetween(string $mulai, string $selesai): array
    {
        $total = [];
        foreach ($this->getKeluarHarian($mulai, $selesai) as $r) {
            $jid = (int) $r['jenis_pupuk_id'];
            $total[$jid] = bcadd($total[$jid] ?? '0.00', (string) $r['total'], 2);
        }
        return $total;
    }

    public function getKeluarHarian(string $mulai, string $selesai): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT k.tanggal, k.jenis_pupuk_id, SUM(k.jumlah) AS total
                FROM (
                    SELECT tanggal, jenis_pupuk_id, jumlah
                    FROM pengeluaran
                    WHERE tanggal BETWEEN ? AND ?
                    UNION ALL
                    SELECT lkm.tanggal, lk.jenis_pupuk_id, lkm.muat_ton
                    FROM loading_kapal_muat lkm
                    JOIN loading_kapal lk ON lk.id = lkm.loading_kapal_id
                    WHERE lkm.tanggal BETWEEN ? AND ?
                ) k
                GROUP BY k.tanggal, k.jenis_pupuk_id
                ORDER BY k.tanggal ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$mulai, $selesai, $mulai, $selesai]);
        return $stmt->fetchAll() ?: [];
    }

    public function getMutasiKartuStok(int $jenisPupukId, string $mulai, string $selesai): array
    {
        $pdo = Database::getConnection();

        $sql = "SELECT sm.tanggal, sm.created_at, 'masuk' AS tipe, sm.jumlah,
                       CONCAT('Penerimaan [', sm.shift, ' - ', sk.nama, '] - ', COALESCE(sm.sumber, 'Pemasok'),
                              IF(sm.nomor_bukti IS NOT NULL AND sm.nomor_bukti != '', CONCAT(' (No. ', sm.nomor_bukti, ')'), '')) AS uraian
                FROM stok_masuk sm
                JOIN stok_kompartemen sk ON sk.id = sm.kompartemen_id
                WHERE sm.jenis_pupuk_id = ? AND sm.tanggal BETWEEN ? AND ?

                UNION ALL

                SELECT p.tanggal, p.created_at, 'keluar' AS tipe, p.jumlah,
                       CONCAT('Pengeluaran [', p.shift, ' - ', sk.nama, '] ke ', l.nama, ' (', p.keperluan, ')') AS uraian
                FROM pengeluaran p
                JOIN lokasi l ON l.id = p.lokasi_id
                JOIN stok_kompartemen sk ON sk.id = p.kompartemen_id
                WHERE p.jenis_pupuk_id = ? AND p.tanggal BETWEEN ? AND ?

                UNION ALL

                SELECT lkm.tanggal, lkm.created_at, 'keluar' AS tipe, lkm.muat_ton AS jumlah,
                       CONCAT('Loading Kapal [', lkm.shift, ' - ', sk.nama, '] ', lk.nama_kapal, ' (', lk.gudang_tujuan, ')') AS uraian
                FROM loading_kapal_muat lkm
                JOIN loading_kapal lk ON lk.id = lkm.loading_kapal_id
                JOIN stok_kompartemen sk ON sk.id = lkm.kompartemen_id
                WHERE lk.jenis_pupuk_id = ? AND lkm.tanggal BETWEEN ? AND ?

                ORDER BY tanggal ASC, created_at ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$jenisPupukId, $mulai, $selesai, $jenisPupukId, $mulai, $selesai, $jenisPupukId, $mulai, $selesai]);
        return $stmt->fetchAll() ?: [];
    }
}
