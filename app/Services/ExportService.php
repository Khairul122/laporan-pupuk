<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Domain\Enum\KategoriPengeluaran;
use App\Repositories\LoadingKapalRepository;
use App\Repositories\PengaturanRepository;
use App\Repositories\PengeluaranRepository;
use App\Repositories\StokRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportService
{
    private PengeluaranRepository $pengeluaranRepo;
    private StokRepository $stokRepo;
    private PengaturanRepository $pengaturanRepo;
    private LoadingKapalRepository $kapalRepo;

    public function __construct(
        ?PengeluaranRepository $pengeluaranRepo = null,
        ?StokRepository $stokRepo = null,
        ?PengaturanRepository $pengaturanRepo = null,
        ?LoadingKapalRepository $kapalRepo = null
    ) {
        $this->pengeluaranRepo = $pengeluaranRepo ?? new PengeluaranRepository();
        $this->stokRepo = $stokRepo ?? new StokRepository();
        $this->pengaturanRepo = $pengaturanRepo ?? new PengaturanRepository();
        $this->kapalRepo = $kapalRepo ?? new LoadingKapalRepository();
    }

    public function buildSpreadsheet(array $filter = []): Spreadsheet
    {
        $pengaturan = $this->pengaturanRepo->get();
        $namaInstansi = $pengaturan['nama_instansi'] ?? 'INSTANSI';

        $dataRows = $this->pengeluaranRepo->getAllForExport($filter);
        $stokRows = $this->stokRepo->getRingkasan();
        $kompRows = Database::getConnection()->query("SELECT * FROM v_stok_kompartemen ORDER BY jenis_pupuk_id ASC, urutan ASC")->fetchAll() ?: [];
        $kapalRows = $this->kapalRepo->all();

        $spreadsheet = new Spreadsheet();

        $headerStyle = [
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF206BC4']],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFCCCCCC']]],
        ];
        $dataBorderStyle = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE2E8F0']]],
        ];

        // ---------------------------------------------------------------
        // SHEET 1: DATA PENGELUARAN
        // ---------------------------------------------------------------
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Data Pengeluaran');

        $sheet1->setCellValue('A1', strtoupper($namaInstansi));
        $sheet1->setCellValue('A2', 'LAPORAN DATA PENGELUARAN PUPUK NPK & H2O2');

        $periodeStr = 'Semua Periode';
        if (!empty($filter['mulai']) && !empty($filter['selesai'])) {
            $periodeStr = tanggal_indo($filter['mulai']) . ' s/d ' . tanggal_indo($filter['selesai']);
        } elseif (!empty($filter['mulai'])) {
            $periodeStr = 'Mulai ' . tanggal_indo($filter['mulai']);
        } elseif (!empty($filter['selesai'])) {
            $periodeStr = 'Sampai ' . tanggal_indo($filter['selesai']);
        }
        $sheet1->setCellValue('A3', 'Periode: ' . $periodeStr . ' | Diekspor pada: ' . date('d-m-Y H:i:s'));
        $sheet1->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet1->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet1->getStyle('A3')->getFont()->setItalic(true)->setSize(10)->getColor()->setARGB('FF555555');

        $headers1 = [
            'A5' => 'No',
            'B5' => 'Tanggal',
            'C5' => 'Shift',
            'D5' => 'Kode Pupuk',
            'E5' => 'Nama Pupuk',
            'F5' => 'Kompartemen',
            'G5' => 'Kategori',
            'H5' => 'Jumlah',
            'I5' => 'Satuan',
            'J5' => 'Jml Truk',
            'K5' => 'Lokasi / Tujuan',
            'L5' => 'Keperluan',
            'M5' => 'Petugas',
            'N5' => 'Keterangan',
            'O5' => 'Dicatat Oleh',
        ];
        foreach ($headers1 as $cell => $text) {
            $sheet1->setCellValue($cell, $text);
        }
        $sheet1->getStyle('A5:O5')->applyFromArray($headerStyle);
        $sheet1->getRowDimension(5)->setRowHeight(26);

        $rowIdx = 6;
        $no = 1;
        foreach ($dataRows as $r) {
            $sheet1->setCellValue("A{$rowIdx}", $no++);
            $sheet1->setCellValue("B{$rowIdx}", $r['tanggal']);
            $sheet1->setCellValue("C{$rowIdx}", shift_label((string) ($r['shift'] ?? 'DAY')));
            $sheet1->setCellValue("D{$rowIdx}", $r['jenis_kode']);
            $sheet1->setCellValue("E{$rowIdx}", $r['jenis_nama']);
            $sheet1->setCellValue("F{$rowIdx}", $r['kompartemen_nama'] ?? '-');
            $sheet1->setCellValue("G{$rowIdx}", KategoriPengeluaran::labelFor((string) ($r['kategori_pengeluaran'] ?? 'PINDAH_STOK_TRUK')));
            $sheet1->setCellValue("H{$rowIdx}", (float) $r['jumlah']);
            $sheet1->setCellValue("I{$rowIdx}", $r['satuan']);
            $sheet1->setCellValue("J{$rowIdx}", (int) ($r['jumlah_truk'] ?? 0));
            $sheet1->setCellValue("K{$rowIdx}", $r['lokasi_nama']);
            $sheet1->setCellValue("L{$rowIdx}", $r['keperluan']);
            $sheet1->setCellValue("M{$rowIdx}", $r['petugas']);
            $sheet1->setCellValue("N{$rowIdx}", $r['keterangan'] ?? '-');
            $sheet1->setCellValue("O{$rowIdx}", $r['dibuat_oleh']);

            $sheet1->getStyle("A{$rowIdx}:D{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet1->getStyle("H{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet1->getStyle("I{$rowIdx}:J{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowIdx++;
        }

        $lastDataRow = max(6, $rowIdx - 1);
        $sheet1->getStyle("A6:O{$lastDataRow}")->applyFromArray($dataBorderStyle);
        foreach (range('A', 'O') as $col) {
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }

        // ---------------------------------------------------------------
        // SHEET 2: RINGKASAN STOK & KOMPARTEMEN
        // ---------------------------------------------------------------
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Ringkasan Stok');

        $sheet2->setCellValue('A1', strtoupper($namaInstansi));
        $sheet2->setCellValue('A2', 'RINGKASAN STATUS STOK PUPUK & KOMPARTEMEN');
        $sheet2->setCellValue('A3', 'Per tanggal: ' . date('d-m-Y H:i:s'));
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->getStyle('A2')->getFont()->setBold(true)->setSize(12);

        $stokHeaders = [
            'A5' => 'No',
            'B5' => 'Kode',
            'C5' => 'Nama Jenis Pupuk',
            'D5' => 'Satuan',
            'E5' => 'Total Penerimaan',
            'F5' => 'Total Pengeluaran',
            'G5' => 'Sisa Stok Saat Ini',
            'H5' => 'Stok Minimum',
            'I5' => 'Status',
        ];
        foreach ($stokHeaders as $cell => $text) {
            $sheet2->setCellValue($cell, $text);
        }
        $sheet2->getStyle('A5:I5')->applyFromArray($headerStyle);
        $sheet2->getRowDimension(5)->setRowHeight(26);

        $sRow = 6;
        $sNo = 1;
        foreach ($stokRows as $sr) {
            $sisa = (float) $sr['sisa'];
            $stokMin = (float) $sr['stok_minimum'];
            $status = $sisa <= 0 ? 'Habis' : (($stokMin > 0 && $sisa <= $stokMin) ? 'Menipis' : 'Aman');

            $sheet2->setCellValue("A{$sRow}", $sNo++);
            $sheet2->setCellValue("B{$sRow}", $sr['kode']);
            $sheet2->setCellValue("C{$sRow}", $sr['nama']);
            $sheet2->setCellValue("D{$sRow}", $sr['satuan']);
            $sheet2->setCellValue("E{$sRow}", (float) $sr['total_masuk']);
            $sheet2->setCellValue("F{$sRow}", (float) $sr['total_keluar']);
            $sheet2->setCellValue("G{$sRow}", $sisa);
            $sheet2->setCellValue("H{$sRow}", $stokMin);
            $sheet2->setCellValue("I{$sRow}", $status);
            $sheet2->getStyle("E{$sRow}:H{$sRow}")->getNumberFormat()->setFormatCode('#,##0.00');
            $sRow++;
        }
        $lastStokRow = max(6, $sRow - 1);
        $sheet2->getStyle("A6:I{$lastStokRow}")->applyFromArray($dataBorderStyle);

        // Tabel Kompartemen di bawahnya
        $kStart = $lastStokRow + 3;
        $sheet2->setCellValue("A{$kStart}", 'RINCIAN STOK PER KOMPARTEMEN');
        $sheet2->getStyle("A{$kStart}")->getFont()->setBold(true)->setSize(11);
        $kHeaderRow = $kStart + 1;
        $kompHeaders = [
            "A{$kHeaderRow}" => 'No',
            "B{$kHeaderRow}" => 'Produk',
            "C{$kHeaderRow}" => 'Kompartemen',
            "D{$kHeaderRow}" => 'Grup',
            "E{$kHeaderRow}" => 'Total Masuk (Ton)',
            "F{$kHeaderRow}" => 'Keluar Truk/Lokal',
            "G{$kHeaderRow}" => 'Keluar Kapal',
            "H{$kHeaderRow}" => 'Sisa (Ton)',
        ];
        foreach ($kompHeaders as $cell => $text) {
            $sheet2->setCellValue($cell, $text);
        }
        $sheet2->getStyle("A{$kHeaderRow}:H{$kHeaderRow}")->applyFromArray($headerStyle);

        $kRow = $kHeaderRow + 1;
        $kNo = 1;
        foreach ($kompRows as $kr) {
            $sheet2->setCellValue("A{$kRow}", $kNo++);
            $sheet2->setCellValue("B{$kRow}", $kr['jenis_kode']);
            $sheet2->setCellValue("C{$kRow}", $kr['nama']);
            $sheet2->setCellValue("D{$kRow}", $kr['grup_nama'] ?? '-');
            $sheet2->setCellValue("E{$kRow}", (float) $kr['total_masuk']);
            $sheet2->setCellValue("F{$kRow}", (float) $kr['total_keluar_pengeluaran']);
            $sheet2->setCellValue("G{$kRow}", (float) $kr['total_keluar_kapal']);
            $sheet2->setCellValue("H{$kRow}", (float) $kr['sisa']);
            $sheet2->getStyle("E{$kRow}:H{$kRow}")->getNumberFormat()->setFormatCode('#,##0.00');
            $kRow++;
        }
        $lastKompRow = max($kHeaderRow + 1, $kRow - 1);
        $sheet2->getStyle("A" . ($kHeaderRow + 1) . ":H{$lastKompRow}")->applyFromArray($dataBorderStyle);
        foreach (range('A', 'I') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        // ---------------------------------------------------------------
        // SHEET 3: LOADING KAPAL
        // ---------------------------------------------------------------
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle('Loading Kapal');

        $sheet3->setCellValue('A1', strtoupper($namaInstansi));
        $sheet3->setCellValue('A2', 'REKAP LOADING KAPAL');
        $sheet3->setCellValue('A3', 'Per tanggal: ' . date('d-m-Y H:i:s'));
        $sheet3->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet3->getStyle('A2')->getFont()->setBold(true)->setSize(12);

        $kapalHeaders = [
            'A5' => 'No',
            'B5' => 'Nama Kapal',
            'C5' => 'Produk',
            'D5' => 'Party (Ton)',
            'E5' => 'Gudang Tujuan',
            'F5' => 'Dermaga',
            'G5' => 'Tgl Mulai',
            'H5' => 'Muat Awal (Ton)',
            'I5' => 'Muat Sistem (Ton)',
            'J5' => 'Kumulatif (Ton)',
            'K5' => 'Balance (Ton)',
            'L5' => 'Tgl Selesai',
            'M5' => 'Status',
        ];
        foreach ($kapalHeaders as $cell => $text) {
            $sheet3->setCellValue($cell, $text);
        }
        $sheet3->getStyle('A5:M5')->applyFromArray($headerStyle);
        $sheet3->getRowDimension(5)->setRowHeight(26);

        $cRow = 6;
        $cNo = 1;
        foreach ($kapalRows as $k) {
            $party = (float) $k['party_ton'];
            $awal = (float) ($k['muat_awal_ton'] ?? 0);
            $sistem = (float) ($k['total_muat_sistem'] ?? 0);
            $kumulatif = $awal + $sistem;
            $balance = $party - $kumulatif;

            $sheet3->setCellValue("A{$cRow}", $cNo++);
            $sheet3->setCellValue("B{$cRow}", $k['nama_kapal']);
            $sheet3->setCellValue("C{$cRow}", $k['jenis_kode']);
            $sheet3->setCellValue("D{$cRow}", $party);
            $sheet3->setCellValue("E{$cRow}", $k['gudang_tujuan']);
            $sheet3->setCellValue("F{$cRow}", $k['dermaga']);
            $sheet3->setCellValue("G{$cRow}", $k['tanggal_mulai']);
            $sheet3->setCellValue("H{$cRow}", $awal);
            $sheet3->setCellValue("I{$cRow}", $sistem);
            $sheet3->setCellValue("J{$cRow}", $kumulatif);
            $sheet3->setCellValue("K{$cRow}", $balance);
            $sheet3->setCellValue("L{$cRow}", $k['tanggal_selesai'] ?? '-');
            $sheet3->setCellValue("M{$cRow}", $k['status']);
            $sheet3->getStyle("D{$cRow}")->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet3->getStyle("H{$cRow}:K{$cRow}")->getNumberFormat()->setFormatCode('#,##0.00');
            $cRow++;
        }
        $lastKapalRow = max(6, $cRow - 1);
        $sheet3->getStyle("A6:M{$lastKapalRow}")->applyFromArray($dataBorderStyle);
        foreach (range('A', 'M') as $col) {
            $sheet3->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);
        return $spreadsheet;
    }

    /**
     * Generate dan stream download file .xlsx asli dengan PhpSpreadsheet.
     */
    public function exportXlsx(array $filter = []): void
    {
        $spreadsheet = $this->buildSpreadsheet($filter);
        $filename = 'Laporan_Pengeluaran_Pupuk_' . date('Ymd_His') . '.xlsx';

        if (!headers_sent()) {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            header('Cache-Control: max-age=1');
            header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
            header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
            header('Cache-Control: cache, must-revalidate');
            header('Pragma: public');
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
