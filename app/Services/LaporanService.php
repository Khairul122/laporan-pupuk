<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Domain\Enum\JenisLaporan;
use App\Domain\Enum\Shift;
use App\Domain\ValueObject\Periode;
use App\Repositories\AkumulasiAwalRepository;
use App\Repositories\JenisPupukRepository;
use App\Repositories\LoadingKapalMuatRepository;
use App\Repositories\LoadingKapalRepository;
use App\Repositories\PengaturanRepository;
use App\Repositories\PengeluaranRepository;
use App\Repositories\StokMasukRepository;
use App\Repositories\StokRepository;

class LaporanService
{
    private PengaturanRepository $pengaturanRepo;
    private JenisPupukRepository $jenisRepo;
    private PengeluaranRepository $pengeluaranRepo;
    private StokMasukRepository $masukRepo;
    private StokRepository $stokRepo;
    private NomorLaporanService $nomorService;
    private AkumulasiAwalRepository $akumulasiRepo;
    private LoadingKapalRepository $kapalRepo;
    private LoadingKapalMuatRepository $muatRepo;

    public function __construct(
        ?PengaturanRepository $pengaturanRepo = null,
        ?JenisPupukRepository $jenisRepo = null,
        ?PengeluaranRepository $pengeluaranRepo = null,
        ?StokMasukRepository $masukRepo = null,
        ?StokRepository $stokRepo = null,
        ?NomorLaporanService $nomorService = null,
        ?AkumulasiAwalRepository $akumulasiRepo = null,
        ?LoadingKapalRepository $kapalRepo = null,
        ?LoadingKapalMuatRepository $muatRepo = null
    ) {
        $this->pengaturanRepo = $pengaturanRepo ?? new PengaturanRepository();
        $this->jenisRepo = $jenisRepo ?? new JenisPupukRepository();
        $this->pengeluaranRepo = $pengeluaranRepo ?? new PengeluaranRepository();
        $this->masukRepo = $masukRepo ?? new StokMasukRepository();
        $this->stokRepo = $stokRepo ?? new StokRepository();
        $this->nomorService = $nomorService ?? new NomorLaporanService();
        $this->akumulasiRepo = $akumulasiRepo ?? new AkumulasiAwalRepository();
        $this->kapalRepo = $kapalRepo ?? new LoadingKapalRepository();
        $this->muatRepo = $muatRepo ?? new LoadingKapalMuatRepository();
    }

    public function build(JenisLaporan $jenis, Periode $periode, ?int $userId = null): array
    {
        $userId = $userId ?? (int) Auth::id();
        $pengaturan = $this->pengaturanRepo->get();
        $mulai = $periode->getMulai();
        $selesai = $periode->getSelesai();

        // 1. Kop
        $logoFile = null;
        if (!empty($pengaturan['logo_path'])) {
            $absPath = BASE_PATH . '/public/' . ltrim($pengaturan['logo_path'], '/');
            if (file_exists($absPath)) {
                $logoFile = $absPath;
            }
        }

        $kop = [
            'nama_instansi' => $pengaturan['nama_instansi'] ?? 'INSTANSI',
            'sub_instansi'  => $pengaturan['sub_instansi'] ?? null,
            'alamat'        => $pengaturan['alamat'] ?? '',
            'telepon'       => $pengaturan['telepon'] ?? null,
            'email'         => $pengaturan['email'] ?? null,
            'website'       => $pengaturan['website'] ?? null,
            'logo_file'     => $logoFile,
        ];

        // 2. Data Rincian Pengeluaran
        $rawPengeluaran = $this->pengeluaranRepo->getAllForExport([
            'mulai'   => $mulai,
            'selesai' => $selesai,
        ]);

        $rincian = [];
        $no = 1;
        foreach ($rawPengeluaran as $p) {
            $rincian[] = [
                'no'          => $no++,
                'tanggal_fmt' => tanggal_indo($p['tanggal'], true),
                'jenis_nama'  => (string) $p['jenis_nama'],
                'jumlah_fmt'  => format_angka($p['jumlah']),
                'satuan'      => (string) $p['satuan'],
                'lokasi_nama' => (string) $p['lokasi_nama'],
                'keperluan'   => (string) $p['keperluan'],
                'petugas'     => (string) $p['petugas'],
                'keterangan'  => $p['keterangan'] ?? null,
            ];
        }

        // 3. Rekap Stok per Jenis Pupuk (BR-13)
        $allJenis = $this->jenisRepo->all();
        $masukPeriode = $this->masukRepo->sumByJenisBetween($mulai, $selesai);
        $keluarPeriode = $this->pengeluaranRepo->sumByJenisBetween($mulai, $selesai);

        $rekap = [];
        $ringkasanPenerbitan = [];

        foreach ($allJenis as $j) {
            $jid = (int) $j['id'];
            $stokAwal = $this->stokRepo->getSaldoSebelum($jid, $mulai);
            $masuk = (string) ($masukPeriode[$jid] ?? '0.00');
            $keluar = (string) ($keluarPeriode[$jid] ?? '0.00');
            $sisaAkhir = bcsub(bcadd($stokAwal, $masuk, 2), $keluar, 2);

            $rekap[] = [
                'kode'           => (string) $j['kode'],
                'nama'           => (string) $j['nama'],
                'satuan'         => (string) ($j['satuan_kode'] ?? ''),
                'stok_awal_fmt'  => format_angka($stokAwal),
                'masuk_fmt'      => format_angka($masuk),
                'keluar_fmt'     => format_angka($keluar),
                'sisa_akhir_fmt' => format_angka($sisaAkhir),
            ];

            $ringkasanPenerbitan[] = [
                'jenis_pupuk_id' => $jid,
                'nama'           => (string) $j['nama'],
                'keluar'         => $keluar,
                'keluar_fmt'     => format_angka($keluar),
                'satuan'         => (string) ($j['satuan_kode'] ?? ''),
            ];
        }

        // 4. Rekap Tahunan per Bulan x Jenis (hanya bila tahunan)
        $rekapTahunan = null;
        if ($jenis === JenisLaporan::Tahunan) {
            $rekapTahunan = $this->buildRekapTahunan($periode->getTahun(), $allJenis);
        }

        // 5. Hitung hash isi laporan untuk nomor & revisi
        $dataForHash = [
            'jenis'         => $jenis->value,
            'mulai'         => $mulai,
            'selesai'       => $selesai,
            'rincian'       => $rawPengeluaran,
            'masuk_periode' => $masukPeriode,
        ];
        $dataHash = hash('sha256', json_encode($dataForHash, JSON_UNESCAPED_UNICODE));

        // Terbitkan nomor laporan otomatis
        $penerbitan = $this->nomorService->terbitkan($jenis, $periode, $dataHash, $ringkasanPenerbitan, $userId);

        // 6. Header Laporan
        $laporan = [
            'jenis'            => $jenis->value,
            'judul'            => $jenis->judul(),
            'nomor'            => $penerbitan['nomor_laporan'],
            'periode_label'    => $periode->getLabel(),
            'dicetak_pada_fmt' => tanggal_indo(date('Y-m-d')),
        ];

        // 7. Tanda Tangan (SPEC 4.8 & Keputusan user: Diketahui kiri, Dibuat kanan)
        $ttd = [
            'kota'        => !empty($pengaturan['kota_laporan']) ? $pengaturan['kota_laporan'] : 'Jakarta',
            'tanggal_fmt' => tanggal_indo(date('Y-m-d')),
            'diketahui'   => [
                'label'   => 'Diketahui oleh,',
                'jabatan' => $pengaturan['mengetahui_jabatan'] ?? null,
                'nama'    => $pengaturan['mengetahui_nama'] ?? null,
                'nip'     => $pengaturan['mengetahui_nip'] ?? null,
            ],
            'dibuat'      => [
                'label'   => 'Dibuat oleh,',
                'jabatan' => $pengaturan['pembuat_jabatan'] ?? null,
                'nama'    => $pengaturan['pembuat_nama'] ?? null,
                'nip'     => $pengaturan['pembuat_nip'] ?? null,
            ],
        ];

        return [
            'kop'           => $kop,
            'laporan'       => $laporan,
            'rincian'       => $rincian,
            'rekap_tahunan' => $rekapTahunan,
            'rekap'         => $rekap,
            'ttd'           => $ttd,
        ];
    }

    /**
     * Bangun struktur data lengkap Laporan Daily Stock v2 sesuai Kontrak §3.7 & SPEC-V2.
     */
    public function buildDailyStock(string $tanggal, string $shift = 'DAY', bool $sertakanTtd = false, ?int $userId = null): array
    {
        $userId = $userId ?? (int) Auth::id();
        $shift = Shift::fromInput($shift)->value;
        $periode = Periode::harian($tanggal);
        $tahun = $periode->getTahun();
        $pengaturan = $this->pengaturanRepo->get();
        $pdo = Database::getConnection();

        $resolveLogo = static function (?string $rel): ?string {
            if (!$rel) {
                return null;
            }
            $abs = BASE_PATH . '/public/' . ltrim($rel, '/');
            return file_exists($abs) ? $abs : null;
        };

        $kop = [
            'logo_kiri_file'  => $resolveLogo($pengaturan['logo_path'] ?? null),
            'logo_kanan_file' => $resolveLogo($pengaturan['logo_kanan_path'] ?? null),
            'judul_1'         => (string) ($pengaturan['judul_laporan_1'] ?? 'DAILY STOCK'),
            'judul_2'         => (string) ($pengaturan['judul_laporan_2'] ?? 'PENGELUARAN DAN PENJUALAN'),
            'judul_3'         => (string) ($pengaturan['judul_laporan_3'] ?? 'PUPUK NPK - H2O2'),
            'judul_4'         => 'TAHUN ' . $tahun,
            'subjudul_shift'  => hari_indo($tanggal, true) . ', ' . tanggal_indo_upper($tanggal) . ' - ' . shift_label($shift, true),
        ];

        // Cari jenis NPK dan H2O2
        $npk = null;
        $h2o2 = null;
        foreach ($this->jenisRepo->all() as $j) {
            if (strtoupper((string) $j['kode']) === 'NPK') {
                $npk = $j;
            } elseif (strtoupper((string) $j['kode']) === 'H2O2') {
                $h2o2 = $j;
            }
        }
        $npkId = (int) ($npk['id'] ?? 1);
        $h2o2Id = (int) ($h2o2['id'] ?? 2);

        // Blok NPK
        $npkKomp = $this->stokRepo->getSisaKompartemenMapSampai($npkId, $tanggal, $shift);
        $npkTrucking = $npkKomp['TRUCKING'] ?? '0.00';
        $npkCoversling = $npkKomp['COVERSLING'] ?? '0.00';
        $npkRms = $npkKomp['RMS'] ?? '0.00';
        $npkNbs = $npkKomp['NBS'] ?? '0.00';
        $npkTotalStok = bcadd(bcadd($npkTrucking, $npkCoversling, 2), bcadd($npkRms, $npkNbs, 2), 2);

        $npkMitra = $this->akumulasiRepo->getTotalPeriodeSampai($tahun, $npkId, 'MITRA_BISNIS', $tanggal, $shift);
        $npkTruk = $this->akumulasiRepo->getTotalPeriodeSampai($tahun, $npkId, 'PINDAH_STOK_TRUK', $tanggal, $shift);
        $npkKapal = $this->akumulasiRepo->getTotalPeriodeSampai($tahun, $npkId, 'PINDAH_STOK_KAPAL', $tanggal, $shift);
        $npkPromosi = $this->akumulasiRepo->getTotalPeriodeSampai($tahun, $npkId, 'PROMOSI', $tanggal, $shift);
        $npkTotalKeluar = bcadd(bcadd($npkMitra, $npkTruk, 2), bcadd($npkKapal, $npkPromosi, 2), 2);

        $npkBlok = [
            'produk_label'     => (string) ($npk['nama_laporan'] ?? 'NPK PHONSKA 15-10-12 @50 KG'),
            'stok_label'       => (string) ($npk['tipe_stok'] ?? 'INBAG'),
            'tahun'            => $tahun,
            'trucking_fmt'     => format_ton_laporan($npkTrucking, '2dec', '-'),
            'coversling_fmt'   => format_ton_laporan($npkCoversling, '2dec', '-'),
            'rms_fmt'          => format_ton_laporan($npkRms, '2dec', '-'),
            'nbs_fmt'          => format_ton_laporan($npkNbs, '2dec', '-'),
            'total_stok_fmt'   => format_ton_laporan($npkTotalStok, '2dec', '-'),
            'mitra_fmt'        => format_ton_laporan($npkMitra, '2dec', '-'),
            'truk_fmt'         => format_ton_laporan($npkTruk, '2dec', '-'),
            'kapal_fmt'        => format_ton_laporan($npkKapal, '2dec', '-'),
            'promosi_fmt'      => format_ton_laporan($npkPromosi, '2dec', '-'),
            'total_keluar_fmt' => format_ton_laporan($npkTotalKeluar, '2dec', '-'),
        ];

        // Blok H2O2
        $h2o2Komp = $this->stokRepo->getSisaKompartemenMapSampai($h2o2Id, $tanggal, $shift);
        $h2o2Ready = $h2o2Komp['READY'] ?? '0.00';
        $h2o2NotReady = $h2o2Komp['NOT_READY'] ?? '0.00';
        $h2o2TotalStok = bcadd($h2o2Ready, $h2o2NotReady, 2);

        $h2o2Mitra = $this->akumulasiRepo->getTotalPeriodeSampai($tahun, $h2o2Id, 'MITRA_BISNIS', $tanggal, $shift);
        $h2o2Promosi = $this->akumulasiRepo->getTotalPeriodeSampai($tahun, $h2o2Id, 'PROMOSI', $tanggal, $shift);
        $h2o2TotalJual = bcadd($h2o2Mitra, $h2o2Promosi, 2);

        $h2o2Blok = [
            'produk_label'   => (string) ($h2o2['nama_laporan'] ?? 'HIDROGEN PEROXIDE ( H2O2 )'),
            'stok_label'     => (string) ($h2o2['tipe_stok'] ?? 'LIQUID'),
            'tahun'          => $tahun,
            'ready_fmt'      => format_ton_laporan($h2o2Ready, '2dec', '-'),
            'not_ready_fmt'  => format_ton_laporan($h2o2NotReady, '2dec', '-'),
            'total_stok_fmt' => format_ton_laporan($h2o2TotalStok, '2dec', '-'),
            'mitra_fmt'      => format_ton_laporan($h2o2Mitra, '2dec', '-'),
            'promosi_fmt'    => format_ton_laporan($h2o2Promosi, '2dec', '-'),
            'total_jual_fmt' => format_ton_laporan($h2o2TotalJual, '2dec', '-'),
        ];

        // Rincian Kegiatan Lini I pada (tanggal, shift) - BR-22
        $stmtLok = $pdo->prepare("
            SELECT p.jenis_pupuk_id, l.nama, l.wilayah, l.urutan_tampil, SUM(p.jumlah) AS total
            FROM pengeluaran p
            JOIN lokasi l ON l.id = p.lokasi_id
            WHERE p.tanggal = ? AND p.shift = ?
              AND p.kategori_pengeluaran IN ('PINDAH_STOK_TRUK', 'MITRA_BISNIS', 'PROMOSI')
            GROUP BY p.jenis_pupuk_id, l.id, l.nama, l.wilayah, l.urutan_tampil
            ORDER BY l.urutan_tampil ASC, l.nama ASC
        ");
        $stmtLok->execute([$tanggal, $shift]);
        $lokRows = $stmtLok->fetchAll() ?: [];

        $npkLini1Total = '0.00';
        $h2o2Lini1Total = '0.00';
        $npkLokasi = [];
        $h2o2Lokasi = [];

        foreach ($lokRows as $lr) {
            $jid = (int) $lr['jenis_pupuk_id'];
            $total = (string) $lr['total'];
            $entry = [
                'nama'       => (string) $lr['nama'],
                'wilayah'    => (string) ($lr['wilayah'] ?? 'LAINNYA'),
                'jumlah_fmt' => format_ton_laporan($total, '1_or_2', '-'),
                'satuan'     => 'Ton',
            ];
            if ($jid === $npkId) {
                $npkLini1Total = bcadd($npkLini1Total, $total, 2);
                $npkLokasi[] = $entry;
            } elseif ($jid === $h2o2Id) {
                $h2o2Lini1Total = bcadd($h2o2Lini1Total, $total, 2);
                $h2o2Lokasi[] = $entry;
            }
        }

        // Loading Truck PDS/ Lokal (PINDAH_STOK_TRUK pada (tanggal, shift))
        $stmtTruk = $pdo->prepare("
            SELECT l.wilayah, COALESCE(SUM(p.jumlah_truk), 0) AS total_truk
            FROM pengeluaran p
            JOIN lokasi l ON l.id = p.lokasi_id
            WHERE p.tanggal = ? AND p.shift = ? AND p.kategori_pengeluaran = 'PINDAH_STOK_TRUK'
            GROUP BY l.wilayah
        ");
        $stmtTruk->execute([$tanggal, $shift]);
        $trukByWilayah = [];
        foreach ($stmtTruk->fetchAll() ?: [] as $tr) {
            $trukByWilayah[(string) $tr['wilayah']] = (int) $tr['total_truk'];
        }
        $trukTotalAll = array_sum($trukByWilayah);
        $wilayahUrut = ['ACEH', 'SUMUT', 'SUMBAR'];
        $trukWilayahRows = [];
        foreach ($wilayahUrut as $w) {
            $trukWilayahRows[] = [
                'nama'       => $w,
                'jumlah_fmt' => format_ton_laporan($trukByWilayah[$w] ?? 0, 'int', '-'),
            ];
        }

        $rincianKegiatan = [
            'total_lini1' => [
                'npk_label'  => (string) ($npk['nama_laporan'] ?? 'NPK PHONSKA 15-10-12 @50 KG'),
                'npk_fmt'    => format_ton_laporan($npkLini1Total, '2dec', '-'),
                'h2o2_label' => 'HIDROGEN PEROXIDE (H2O2)',
                'h2o2_fmt'   => format_ton_laporan($h2o2Lini1Total, '2dec', '-'),
            ],
            'npk_lokasi'    => $npkLokasi,
            'h2o2_lokasi'   => $h2o2Lokasi,
            'loading_truck' => [
                'total_fmt' => format_ton_laporan($trukTotalAll, 'int', '-'),
                'wilayah'   => $trukWilayahRows,
            ],
        ];

        // Loading Kapal pada tanggal T
        $kapalList = $this->kapalRepo->findForDailyReport($tanggal);
        $kapalRows = [];
        $dermagaTitle = (string) ($pengaturan['dermaga_default'] ?? 'DERMAGA TUKS II PIM');
        foreach ($kapalList as $k) {
            $kid = (int) $k['id'];
            $dermagaTitle = (string) ($k['dermaga'] ?: $dermagaTitle);
            $muatHariIni = $this->muatRepo->sumPada($kid, $tanggal, $shift);
            $muatSebelumSistem = $this->muatRepo->sumSebelum($kid, $tanggal, $shift);
            $muatSebelumnya = bcadd((string) ($k['muat_awal_ton'] ?? '0.00'), $muatSebelumSistem, 2);
            $kumulatif = bcadd($muatSebelumnya, $muatHariIni, 2);
            $party = (string) $k['party_ton'];
            $balance = bcsub($party, $kumulatif, 2);

            $status = bccomp($balance, '0.00', 2) <= 0 ? 'FINISHED' : 'CONTINUED';
            $tglSelesai = !empty($k['tanggal_selesai']) && $k['tanggal_selesai'] <= $tanggal
                ? date('d/m/Y', strtotime((string) $k['tanggal_selesai']))
                : '';

            $kapalRows[] = [
                'nama_kapal'          => (string) $k['nama_kapal'],
                'party_fmt'           => format_ton_laporan($party, 'party', '-'),
                'gudang_tujuan'       => (string) $k['gudang_tujuan'],
                'tanggal_mulai_fmt'   => date('d/m/Y', strtotime((string) $k['tanggal_mulai'])),
                'muat_hari_ini_fmt'   => format_ton_laporan($muatHariIni, '2dec', '-'),
                'muat_sebelumnya_fmt' => format_ton_laporan($muatSebelumnya, '2dec', '-'),
                'kumulatif_fmt'       => format_ton_laporan($kumulatif, '2dec', '-'),
                'balance_fmt'         => format_ton_laporan($balance, '2dec', '-'),
                'tanggal_selesai_fmt' => $tglSelesai,
                'status'              => $status,
            ];
        }

        $loadingKapal = [
            'judul_kiri'  => 'PDS VIA KAPAL - NPK SUBSIDI 15-10-12 @50KG',
            'judul_kanan' => 'LOADING KAPAL - ' . $dermagaTitle,
            'rows'        => $kapalRows,
        ];

        $dataForHash = [
            'jenis'            => 'harian',
            'tanggal'          => $tanggal,
            'shift'            => $shift,
            'npk_blok'         => $npkBlok,
            'h2o2_blok'        => $h2o2Blok,
            'rincian_kegiatan' => $rincianKegiatan,
            'loading_kapal'    => $loadingKapal,
        ];
        $dataHash = hash('sha256', json_encode($dataForHash, JSON_UNESCAPED_UNICODE));
        $penerbitan = $this->nomorService->terbitkan(
            JenisLaporan::Harian,
            $periode,
            $dataHash,
            [
                ['kode' => 'NPK', 'keluar' => $npkLini1Total, 'stok' => $npkTotalStok],
                ['kode' => 'H2O2', 'keluar' => $h2o2Lini1Total, 'stok' => $h2o2TotalStok],
            ],
            $userId,
            $shift
        );

        $ttd = [
            'kota'        => !empty($pengaturan['kota_laporan']) ? $pengaturan['kota_laporan'] : 'Lhokseumawe',
            'tanggal_fmt' => tanggal_indo(date('Y-m-d')),
            'diketahui'   => [
                'label'   => 'Diketahui oleh,',
                'jabatan' => $pengaturan['mengetahui_jabatan'] ?? null,
                'nama'    => $pengaturan['mengetahui_nama'] ?? null,
                'nip'     => $pengaturan['mengetahui_nip'] ?? null,
            ],
            'dibuat'      => [
                'label'   => 'Dibuat oleh,',
                'jabatan' => $pengaturan['pembuat_jabatan'] ?? null,
                'nama'    => $pengaturan['pembuat_nama'] ?? null,
                'nip'     => $pengaturan['pembuat_nip'] ?? null,
            ],
        ];

        return [
            'kop'              => $kop,
            'npk_blok'         => $npkBlok,
            'h2o2_blok'        => $h2o2Blok,
            'rincian_kegiatan' => $rincianKegiatan,
            'loading_kapal'    => $loadingKapal,
            'sertakan_ttd'     => $sertakanTtd,
            'ttd'              => $sertakanTtd ? $ttd : null,
            'laporan'          => [
                'jenis'       => 'harian',
                'nomor'       => $penerbitan['nomor_laporan'],
                'tahun'       => $tahun,
                'tanggal_fmt' => tanggal_indo($tanggal),
                'shift'       => $shift,
            ],
        ];
    }

    private function buildRekapTahunan(int $tahun, array $allJenis): array
    {
        $pdo = Database::getConnection();

        $sql = "SELECT MONTH(tanggal) AS bln, jenis_pupuk_id, SUM(jumlah) AS total
                FROM pengeluaran
                WHERE YEAR(tanggal) = ?
                GROUP BY MONTH(tanggal), jenis_pupuk_id";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$tahun]);
        $rows = $stmt->fetchAll() ?: [];

        $matrix = [];
        foreach ($rows as $r) {
            $m = (int) $r['bln'];
            $jid = (int) $r['jenis_pupuk_id'];
            $matrix[$m][$jid] = (string) $r['total'];
        }

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $jenisHeader = [];
        $grandTotal = [];
        foreach ($allJenis as $j) {
            $kode = (string) $j['kode'];
            $jenisHeader[] = [
                'kode'   => $kode,
                'satuan' => (string) ($j['satuan_kode'] ?? ''),
            ];
            $grandTotal[$kode] = '0.00';
        }

        $baris = [];
        for ($bln = 1; $bln <= 12; $bln++) {
            $nilaiPerJenis = [];
            foreach ($allJenis as $j) {
                $jid = (int) $j['id'];
                $kode = (string) $j['kode'];
                $val = $matrix[$bln][$jid] ?? '0.00';
                $nilaiPerJenis[$kode] = format_angka($val);
                $grandTotal[$kode] = bcadd($grandTotal[$kode], $val, 2);
            }

            $baris[] = [
                'bulan' => $namaBulan[$bln],
                'nilai' => $nilaiPerJenis,
            ];
        }

        $totalFmt = [];
        foreach ($grandTotal as $kode => $tot) {
            $totalFmt[$kode] = format_angka($tot);
        }

        return [
            'jenis' => $jenisHeader,
            'baris' => $baris,
            'total' => $totalFmt,
        ];
    }
}
