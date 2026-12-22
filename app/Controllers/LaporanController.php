<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Domain\Enum\JenisLaporan;
use App\Domain\Enum\Shift;
use App\Domain\Exception\AksesDitolakException;
use App\Domain\ValueObject\Periode;
use App\Repositories\LaporanCetakRepository;
use App\Repositories\PengaturanRepository;
use App\Services\ActivityLogService;
use App\Services\ExportService;
use App\Services\LaporanService;
use App\Services\PdfService;

class LaporanController extends Controller
{
    private LaporanService $laporanService;
    private PdfService $pdfService;
    private ExportService $exportService;
    private PengaturanRepository $pengaturanRepo;
    private LaporanCetakRepository $cetakRepo;
    private ActivityLogService $logService;

    public function __construct()
    {
        $this->laporanService = new LaporanService();
        $this->pdfService = new PdfService();
        $this->exportService = new ExportService();
        $this->pengaturanRepo = new PengaturanRepository();
        $this->cetakRepo = new LaporanCetakRepository();
        $this->logService = new ActivityLogService();
    }

    public function index(Request $request): Response
    {
        $pengaturan = $this->pengaturanRepo->get();
        $pengaturanLengkap = !empty($pengaturan['nama_instansi']) &&
                             $pengaturan['nama_instansi'] !== '(Isi Nama Instansi)' &&
                             !empty($pengaturan['alamat']);

        $curYear = (int) date('Y');
        $default = [
            'tanggal' => date('Y-m-d'),
            'shift'   => 'DAY',
            'bulan'   => date('Y-m'),
            'tahun'   => $curYear,
        ];

        $opsiTahun = range($curYear, $curYear - 5);

        $rawRiwayat = $this->cetakRepo->listRecent(10);
        $riwayat = [];
        foreach ($rawRiwayat as $rw) {
            $j = $rw['jenis'];
            $pdfUrl = url('/laporan/pdf?jenis=' . $j);
            if ($j === 'harian') {
                $pdfUrl .= '&tanggal=' . $rw['periode_mulai'] . '&shift=' . $rw['shift'];
            } elseif ($j === 'bulanan') {
                $pdfUrl .= '&bulan=' . substr((string) $rw['periode_mulai'], 0, 7);
            } else {
                $pdfUrl .= '&tahun=' . substr((string) $rw['periode_mulai'], 0, 4);
            }

            $periodeLabel = tanggal_indo($rw['periode_mulai']);
            if ($j === 'harian' && in_array($rw['shift'], ['DAY', 'NIGHT'], true)) {
                $periodeLabel .= ' - ' . shift_label((string) $rw['shift']);
            }
            if ($j === 'bulanan') {
                $bulanRom = bulan_romawi((int) substr((string) $rw['periode_mulai'], 5, 2));
                $periodeLabel = 'Bulan ' . tanggal_indo($rw['periode_mulai']);
            } elseif ($j === 'tahunan') {
                $periodeLabel = 'Tahun ' . substr((string) $rw['periode_mulai'], 0, 4);
            }

            $riwayat[] = [
                'nomor_laporan'    => (string) $rw['nomor_laporan'],
                'jenis'            => ucfirst($j),
                'periode_label'    => $periodeLabel,
                'jumlah_cetak'     => (int) $rw['jumlah_cetak'],
                'dicetak_oleh'     => (string) $rw['dicetak_oleh_nama'],
                'last_printed_fmt' => tanggal_indo(substr((string) $rw['last_printed_at'], 0, 10), true) . ' ' . substr((string) $rw['last_printed_at'], 11, 5),
                'pdf_url'          => $pdfUrl,
            ];
        }

        return $this->view('laporan.index', [
            'page_title'          => 'Laporan',
            'breadcrumbs'         => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Laporan', 'url' => null],
            ],
            'pengaturan_lengkap'  => $pengaturanLengkap,
            'default'             => $default,
            'opsi_shift'          => Shift::opsi(),
            'opsi_tahun'          => $opsiTahun,
            'riwayat'             => $riwayat,
        ]);
    }

    public function pdf(Request $request): void
    {
        $jenisStr = (string) $request->query('jenis', 'harian');

        if (Auth::isKaryawan() && $jenisStr !== 'harian') {
            throw new AksesDitolakException('Karyawan hanya diperbolehkan mencetak laporan harian.');
        }

        $jenis = match ($jenisStr) {
            'bulanan' => JenisLaporan::Bulanan,
            'tahunan' => JenisLaporan::Tahunan,
            default   => JenisLaporan::Harian,
        };

        if ($jenis === JenisLaporan::Harian) {
            $tanggal = (string) $request->query('tanggal', date('Y-m-d'));
            $shift = Shift::fromInput((string) $request->query('shift', 'DAY'))->value;
            $sertakanTtd = $request->query('sertakan_ttd') === '1';
            $shiftLabel = shift_label($shift);
            $filename = "Daily_Stock_{$tanggal}_" . str_replace(' ', '_', $shiftLabel) . '.pdf';

            $data = $this->laporanService->buildDailyStock($tanggal, $shift, $sertakanTtd, (int) Auth::id());
            $this->logService->log('cetak', 'laporan', "Mencetak Daily Stock {$tanggal} {$shiftLabel} No. {$data['laporan']['nomor']}");
            $this->pdfService->render('pdf.daily-stock', $data, $filename, 'P');
            return;
        }

        if ($jenis === JenisLaporan::Bulanan) {
            $bulan = (string) $request->query('bulan', date('Y-m'));
            $periode = Periode::bulanan($bulan);
            $orientation = 'L';
            $filename = 'Laporan_Bulanan_' . $bulan . '.pdf';
        } else {
            $tahun = (int) $request->query('tahun', date('Y'));
            $periode = Periode::tahunan($tahun);
            $orientation = 'L';
            $filename = 'Laporan_Tahunan_' . $tahun . '.pdf';
        }

        $data = $this->laporanService->build($jenis, $periode, (int) Auth::id());
        $this->logService->log('cetak', 'laporan', "Mencetak {$data['laporan']['judul']} No. {$data['laporan']['nomor']}");
        $this->pdfService->render('pdf.laporan', $data, $filename, $orientation);
    }

    public function exportXlsx(Request $request): void
    {
        if (!Auth::isAdmin()) {
            throw new AksesDitolakException('Hanya administrator yang dapat mengekspor data ke Excel.');
        }

        $filter = [
            'mulai'          => $request->query('mulai') ?: null,
            'selesai'        => $request->query('selesai') ?: null,
            'jenis_pupuk_id' => $request->query('jenis_pupuk_id') ? (int) $request->query('jenis_pupuk_id') : null,
            'lokasi_id'      => $request->query('lokasi_id') ? (int) $request->query('lokasi_id') : null,
            'q'              => $request->query('q') ?: null,
        ];

        $this->logService->log('export', 'laporan', 'Mengekspor data pengeluaran dan ringkasan stok ke format .xlsx');

        $this->exportService->exportXlsx($filter);
    }
}
