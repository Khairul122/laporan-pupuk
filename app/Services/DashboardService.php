<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Domain\Policy\PengeluaranPolicy;
use App\Repositories\JenisPupukRepository;
use App\Repositories\LoadingKapalRepository;
use App\Repositories\LokasiRepository;
use App\Repositories\PengeluaranRepository;
use App\Repositories\StokMasukRepository;
use App\Repositories\StokRepository;

class DashboardService
{
    private StokRepository $stokRepo;
    private JenisPupukRepository $jenisRepo;
    private PengeluaranRepository $pengeluaranRepo;
    private StokMasukRepository $masukRepo;
    private LokasiRepository $lokasiRepo;
    private LoadingKapalRepository $kapalRepo;

    public function __construct(
        ?StokRepository $stokRepo = null,
        ?JenisPupukRepository $jenisRepo = null,
        ?PengeluaranRepository $pengeluaranRepo = null,
        ?StokMasukRepository $masukRepo = null,
        ?LokasiRepository $lokasiRepo = null,
        ?LoadingKapalRepository $kapalRepo = null
    ) {
        $this->stokRepo = $stokRepo ?? new StokRepository();
        $this->jenisRepo = $jenisRepo ?? new JenisPupukRepository();
        $this->pengeluaranRepo = $pengeluaranRepo ?? new PengeluaranRepository();
        $this->masukRepo = $masukRepo ?? new StokMasukRepository();
        $this->lokasiRepo = $lokasiRepo ?? new LokasiRepository();
        $this->kapalRepo = $kapalRepo ?? new LoadingKapalRepository();
    }

    public function getDashboardData(): array
    {
        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);
        $today = date('Y-m-d');
        $startMonth = date('Y-m-01');
        $endMonth = date('Y-m-t');

        // 1. Stok Cards
        $activeJenis = $this->jenisRepo->allActive();
        $masukBulanIni = $this->masukRepo->sumByJenisBetween($startMonth, $endMonth);
        $keluarHariIni = $this->pengeluaranRepo->sumByJenisBetween($today, $today);
        $keluarBulanIni = $this->pengeluaranRepo->sumByJenisBetween($startMonth, $endMonth);

        $stokCards = [];
        foreach ($activeJenis as $j) {
            $jid = (int) $j['id'];
            $sisa = $this->stokRepo->getSisa($jid);
            $stokMin = (string) ($j['stok_minimum'] ?? '0.00');

            $status = 'aman';
            if (bccomp($sisa, '0.00', 2) <= 0) {
                $status = 'habis';
            } elseif (bccomp($stokMin, '0.00', 2) > 0 && bccomp($sisa, $stokMin, 2) <= 0) {
                $status = 'menipis';
            }

            $persen = null;
            if (bccomp($stokMin, '0.00', 2) > 0) {
                $persen = min(100, max(0, (int) round(((float) $sisa / (float) $stokMin) * 100)));
            }

            $stokCards[] = [
                'jenis_pupuk_id'          => $jid,
                'kode'                    => (string) $j['kode'],
                'nama'                    => (string) $j['nama'],
                'satuan'                  => (string) ($j['satuan_kode'] ?? ''),
                'warna'                   => (string) ($j['warna'] ?? '#206bc4'),
                'sisa'                    => $sisa,
                'sisa_fmt'                => format_angka($sisa),
                'stok_minimum_fmt'        => format_angka($stokMin),
                'status'                  => $status,
                'persen_terhadap_minimum' => $persen,
                'masuk_bulan_ini_fmt'     => format_angka($masukBulanIni[$jid] ?? '0.00'),
                'keluar_hari_ini_fmt'     => format_angka($keluarHariIni[$jid] ?? '0.00'),
                'keluar_bulan_ini_fmt'    => format_angka($keluarBulanIni[$jid] ?? '0.00'),
                'kompartemen'             => $this->stokRepo->getSisaKompartemenList($jid),
            ];
        }

        // 2. Ringkasan
        $lokasiAktifCount = count($this->lokasiRepo->allActive());
        $ringkasan = [
            'transaksi_hari_ini'   => $this->pengeluaranRepo->countToday(),
            'transaksi_bulan_ini'  => $this->pengeluaranRepo->countCurrentMonth(),
            'lokasi_aktif'         => $lokasiAktifCount,
            'input_saya_hari_ini'  => $this->pengeluaranRepo->countTodayByUser($userId),
        ];

        // 3. Chart Tren 30 Hari (ApexCharts Area)
        $chartTren = $this->buildChartTren($activeJenis);

        // 4. Chart Lokasi (ApexCharts Bar)
        $chartLokasi = $this->buildChartLokasi($activeJenis);

        // 5. Chart Keperluan (ApexCharts Donat per jenis pupuk)
        $chartKeperluan = $this->buildChartKeperluan();
        $chartKeperluanPerJenis = $this->buildChartKeperluanPerJenis($activeJenis);

        // 6. Pengeluaran Terbaru (5 baris)
        $recentRows = $this->pengeluaranRepo->getRecent(5);
        $pengeluaranTerbaru = [];
        foreach ($recentRows as $r) {
            $pengeluaranTerbaru[] = [
                'id'              => (int) $r['id'],
                'tanggal'         => (string) $r['tanggal'],
                'tanggal_fmt'     => tanggal_indo($r['tanggal'], true),
                'jenis_kode'      => (string) $r['jenis_kode'],
                'jenis_nama'      => (string) $r['jenis_nama'],
                'warna'           => (string) ($r['warna'] ?? '#206bc4'),
                'jumlah'          => (string) $r['jumlah'],
                'jumlah_fmt'      => format_angka($r['jumlah']),
                'satuan'          => (string) $r['satuan'],
                'lokasi_kode'     => (string) $r['lokasi_kode'],
                'lokasi_nama'     => (string) $r['lokasi_nama'],
                'keperluan'       => (string) $r['keperluan'],
                'petugas'         => (string) $r['petugas'],
                'keterangan'      => $r['keterangan'] ?? null,
                'dibuat_oleh'     => (string) $r['dibuat_oleh'],
                'dibuat_pada_fmt' => tanggal_indo(substr((string) $r['created_at'], 0, 10), true) . ' ' . substr((string) $r['created_at'], 11, 5),
                'can_edit'        => PengeluaranPolicy::canEdit($user, $r),
                'can_delete'      => PengeluaranPolicy::canDelete($user, $r),
            ];
        }

        $namaBulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        $bulanLabel = ($namaBulan[(int) date('n')] ?? '') . ' ' . date('Y');

        // 7. Ringkasan Lini I Hari Ini & Kapal Aktif (v2)
        $npkId = null;
        $h2o2Id = null;
        foreach ($activeJenis as $aj) {
            if (strtoupper((string) $aj['kode']) === 'NPK') {
                $npkId = (int) $aj['id'];
            } elseif (strtoupper((string) $aj['kode']) === 'H2O2') {
                $h2o2Id = (int) $aj['id'];
            }
        }

        $pdo = Database::getConnection();
        $stmtTruk = $pdo->prepare("SELECT COALESCE(SUM(jumlah_truk), 0) FROM pengeluaran WHERE tanggal = ? AND kategori_pengeluaran = 'PINDAH_STOK_TRUK'");
        $stmtTruk->execute([$today]);
        $totalTrukToday = (int) $stmtTruk->fetchColumn();

        $ringkasanLini1 = [
            'tanggal_fmt'         => tanggal_indo($today),
            'npk_hari_ini_fmt'    => format_angka($npkId !== null ? ($keluarHariIni[$npkId] ?? '0.00') : '0.00'),
            'h2o2_hari_ini_fmt'   => format_angka($h2o2Id !== null ? ($keluarHariIni[$h2o2Id] ?? '0.00') : '0.00'),
            'total_truk_hari_ini' => $totalTrukToday,
        ];

        $kapalAktif = [];
        foreach ($this->kapalRepo->getActiveSummary() as $k) {
            $party = (string) $k['party_ton'];
            $kumulatif = bcadd((string) ($k['muat_awal_ton'] ?? '0.00'), (string) ($k['total_muat_sistem'] ?? '0.00'), 2);
            $balance = bcsub($party, $kumulatif, 2);
            $persen = (float) $party > 0 ? min(100, max(0, (int) round(((float) $kumulatif / (float) $party) * 100))) : 0;

            $kapalAktif[] = [
                'id'            => (int) $k['id'],
                'nama_kapal'    => (string) $k['nama_kapal'],
                'gudang_tujuan' => (string) $k['gudang_tujuan'],
                'party_fmt'     => format_ton_laporan($party, 'party', '0'),
                'kumulatif_fmt' => format_angka($kumulatif),
                'balance_fmt'   => format_angka($balance),
                'persen'        => $persen,
            ];
        }

        return [
            'stok_cards'                => $stokCards,
            'ringkasan'                 => $ringkasan,
            'ringkasan_lini1'           => $ringkasanLini1,
            'kapal_aktif'               => $kapalAktif,
            'chart_tren'                => $chartTren,
            'chart_lokasi'              => $chartLokasi,
            'chart_keperluan'           => $chartKeperluan,
            'chart_keperluan_per_jenis' => $chartKeperluanPerJenis,
            'pengeluaran_terbaru'       => $pengeluaranTerbaru,
            'bulan_label'               => $bulanLabel,
        ];
    }

    private function buildChartTren(array $activeJenis): array
    {
        $categories = [];
        $dateMap = [];

        // 30 hari ke belakang sampai hari ini
        for ($i = 29; $i >= 0; $i--) {
            $tgl = date('Y-m-d', strtotime("-{$i} days"));
            $categories[] = tanggal_indo($tgl, true);
            $dateMap[$tgl] = 29 - $i;
        }

        $dailyData = $this->pengeluaranRepo->getDailyTrend(30);

        // Susun data per jenis
        $series = [];
        foreach ($activeJenis as $j) {
            $jid = (int) $j['id'];
            $dataPoints = array_fill(0, 30, 0.0);

            foreach ($dailyData as $row) {
                if ((int) $row['jenis_pupuk_id'] === $jid && isset($dateMap[$row['tanggal']])) {
                    $idx = $dateMap[$row['tanggal']];
                    $dataPoints[$idx] = (float) $row['total'];
                }
            }

            $series[] = [
                'name'  => (string) $j['nama'],
                'color' => (string) ($j['warna'] ?? '#206bc4'),
                'data'  => $dataPoints,
            ];
        }

        return [
            'categories' => $categories,
            'series'     => $series,
        ];
    }

    private function buildChartLokasi(array $activeJenis): array
    {
        $lokasiData = $this->pengeluaranRepo->getByLokasiCurrentMonth();

        // Kumpulkan daftar lokasi unik
        $categories = [];
        foreach ($lokasiData as $row) {
            if (!in_array($row['lokasi_nama'], $categories, true)) {
                $categories[] = (string) $row['lokasi_nama'];
            }
        }

        $series = [];
        foreach ($activeJenis as $j) {
            $jid = (int) $j['id'];
            $points = [];
            foreach ($categories as $cat) {
                $val = 0.0;
                foreach ($lokasiData as $row) {
                    if ($row['lokasi_nama'] === $cat && (int) $row['jenis_pupuk_id'] === $jid) {
                        $val = (float) $row['total'];
                        break;
                    }
                }
                $points[] = $val;
            }

            $series[] = [
                'name'  => (string) $j['nama'],
                'color' => (string) ($j['warna'] ?? '#206bc4'),
                'data'  => $points,
            ];
        }

        return [
            'categories' => $categories,
            'series'     => $series,
        ];
    }

    private function buildChartKeperluan(): array
    {
        $kepData = $this->pengeluaranRepo->getKeperluanDistributionCurrentMonth(10);
        $labels = [];
        $series = [];

        foreach ($kepData as $row) {
            $labels[] = (string) $row['keperluan'];
            $series[] = (float) $row['total'];
        }

        return [
            'labels' => $labels,
            'series' => $series,
        ];
    }

    private function buildChartKeperluanPerJenis(array $activeJenis): array
    {
        $rows = $this->pengeluaranRepo->getKeperluanDistributionByJenisCurrentMonth();
        $byJenis = [];
        foreach ($rows as $row) {
            $jid = (int) $row['jenis_pupuk_id'];
            $byJenis[$jid][] = $row;
        }

        $result = [];
        foreach ($activeJenis as $j) {
            $jid = (int) $j['id'];
            $labels = [];
            $series = [];
            $total = '0.00';

            foreach ($byJenis[$jid] ?? [] as $idx => $r) {
                $total = bcadd($total, (string) $r['total'], 2);
                if ($idx < 10) {
                    $labels[] = (string) $r['keperluan'];
                    $series[] = (float) $r['total'];
                }
            }

            $result[] = [
                'jenis_pupuk_id' => $jid,
                'kode'           => (string) $j['kode'],
                'nama'           => (string) $j['nama'],
                'satuan'         => (string) ($j['satuan_kode'] ?? ''),
                'warna'          => (string) ($j['warna'] ?? '#206bc4'),
                'labels'         => $labels,
                'series'         => $series,
                'total_fmt'      => format_angka($total),
            ];
        }

        return $result;
    }
}
