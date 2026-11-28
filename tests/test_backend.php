<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Env;
use App\Core\ErrorHandler;
use App\Core\Request;
use App\Core\View;
use App\Domain\Enum\JenisLaporan;
use App\Domain\Exception\AksesDitolakException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\StokTidakCukupException;
use App\Domain\Exception\ValidationException;
use App\Domain\Policy\LoadingKapalPolicy;
use App\Domain\Policy\PengeluaranPolicy;
use App\Domain\ValueObject\Jumlah;
use App\Domain\ValueObject\Periode;
use App\Repositories\KompartemenRepository;
use App\Repositories\StokRepository;
use App\Services\AkumulasiAwalService;
use App\Services\AuthService;
use App\Services\DashboardService;
use App\Services\ExportService;
use App\Services\LaporanService;
use App\Services\LoadingKapalService;
use App\Services\PdfService;
use App\Services\PengeluaranService;
use App\Services\StokMasukService;
use App\Services\StokService;
use Mpdf\Output\Destination;

Env::load(BASE_PATH . '/config/.env');
Env::set('DB_NAME', 'db_laporan_pupuk_test');
date_default_timezone_set('Asia/Jakarta');

// Siapkan ulang database tes terpisah (idempoten, tidak menyentuh db_laporan_pupuk)
$dbHost = Env::get('DB_HOST', 'localhost');
$dbPort = (int) Env::get('DB_PORT', '3306');
$dbUser = Env::get('DB_USER', 'root');
$dbPass = Env::get('DB_PASS', '');

$setupPdo = new PDO(
    "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4",
    $dbUser,
    $dbPass,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$sqlSchema = file_get_contents(BASE_PATH . '/docs/database.sql');
if ($sqlSchema === false) {
    throw new RuntimeException('Gagal membaca docs/database.sql');
}
$sqlTest = preg_replace('/\bdb_laporan_pupuk\b/', 'db_laporan_pupuk_test', $sqlSchema);
$setupPdo->exec((string) $sqlTest);
unset($setupPdo);

$activeDb = Database::getConnection()->query('SELECT DATABASE()')->fetchColumn();
assert($activeDb === 'db_laporan_pupuk_test', 'Koneksi tes harus mengarah ke db_laporan_pupuk_test!');

echo "=== MEMULAI TEST BACKEND v2 LAPORAN PUPUK (DB: {$activeDb}) ===\n\n";

// 1. Test ValueObject & Helpers v2 (CC-V2-03)
echo "[1] Test ValueObject & Helpers v2...\n";
$j1 = Jumlah::from('1.250,5');
assert($j1->getRaw() === '1250.50');
assert($j1->getFormatted() === '1.250,50');
assert(format_ton_laporan('0.00', '2dec', '-') === '-');
assert(format_ton_laporan('60.00', '1_or_2', '-') === '60,0');
assert(format_ton_laporan('47.12', '1_or_2', '-') === '47,12');
assert(format_ton_laporan('4200.00', 'party', '-') === '4.200');
assert(format_ton_laporan('101', 'int', '-') === '101');
assert(hari_indo('2026-11-24', true) === 'SELASA');
assert(shift_label('DAY', true) === 'DAY SHIFT');
echo "    -> ValueObject & Helpers v2: LULUS!\n";

// 2. Test Login Admin Default
echo "[2] Test Login Admin...\n";
$authService = new AuthService();
$adminUser = $authService->attempt('admin', 'Admin#2026', '127.0.0.1');
assert($adminUser['username'] === 'admin');
assert(Auth::check() === true && Auth::isAdmin() === true);
echo "    -> Login admin berhasil: {$adminUser['nama']}\n";

// 3. Test Seed 24 Nov 2026 & Daily Stock Report (CC-V2-02, CC-V2-11)
echo "[3] Test Seed 24 Nov 2026 & Daily Stock Exact Match...\n";
$stokService = new StokService();
$stokJsonNpk = $stokService->getSisaJson(1);
assert($stokJsonNpk !== null && $stokJsonNpk['sisa'] === '7237.35');
assert(count($stokJsonNpk['kompartemen']) === 4);

$laporanService = new LaporanService();
$daily = $laporanService->buildDailyStock('2026-11-24', 'DAY', false, (int) $adminUser['id']);
assert($daily['kop']['subjudul_shift'] === 'SELASA, 24 NOVEMBER 2026 - DAY SHIFT');
assert($daily['npk_blok']['trucking_fmt'] === '4.368,35');
assert($daily['npk_blok']['coversling_fmt'] === '2.869,00');
assert($daily['npk_blok']['total_stok_fmt'] === '7.237,35');
assert($daily['npk_blok']['truk_fmt'] === '289.859,30');
assert($daily['npk_blok']['kapal_fmt'] === '86.133,20');
assert($daily['npk_blok']['total_keluar_fmt'] === '375.992,50');
assert($daily['h2o2_blok']['ready_fmt'] === '381,47');
assert($daily['h2o2_blok']['total_jual_fmt'] === '3.608,85');
assert($daily['rincian_kegiatan']['total_lini1']['npk_fmt'] === '1.749,10');
assert($daily['rincian_kegiatan']['total_lini1']['h2o2_fmt'] === '47,12');
assert($daily['rincian_kegiatan']['loading_truck']['total_fmt'] === '101');
assert($daily['loading_kapal']['rows'][0]['nama_kapal'] === 'KM. SAHABAT SEJATI 8');
assert($daily['loading_kapal']['rows'][0]['party_fmt'] === '4.200');
assert($daily['loading_kapal']['rows'][0]['muat_hari_ini_fmt'] === '920,75');
assert($daily['loading_kapal']['rows'][0]['muat_sebelumnya_fmt'] === '512,45');
assert($daily['loading_kapal']['rows'][0]['kumulatif_fmt'] === '1.433,20');
assert($daily['loading_kapal']['rows'][0]['balance_fmt'] === '2.766,80');
assert($daily['loading_kapal']['rows'][0]['status'] === 'CONTINUED');

$pdfService = new PdfService();
$contohDir = BASE_PATH . '/docs/contoh-pdf';
if (!is_dir($contohDir)) {
    mkdir($contohDir, 0755, true);
}
$dailyPdf = $pdfService->render('pdf.daily-stock', $daily, 'daily-stock.pdf', 'P', Destination::STRING_RETURN);
file_put_contents($contohDir . '/contoh-daily-stock-24nov2026.pdf', $dailyPdf);
assert(strlen($dailyPdf) > 1000);
echo "    -> Daily Stock 24 Nov 2026 exact match & PDF generated (" . strlen($dailyPdf) . " bytes): LULUS!\n";

// 4. Test Kompartemen, Shift, Kategori BR-17 & BR-21 (CC-V2-06, CC-V2-07)
echo "[4] Test Kompartemen, Shift, & Validasi BR-17/BR-21...\n";
$pengeluaranService = new PengeluaranService();
$stokMasukService = new StokMasukService();
$kompRepo = new KompartemenRepository();
$stokRepo = new StokRepository();

$rmsKomp = $kompRepo->findByKode(1, 'RMS');
assert($rmsKomp !== null);

// Coba pengeluaran dari RMS (saldo 0) -> harus ditolak StokTidakCukupException (BR-17)
try {
    $pengeluaranService->create([
        'tanggal'              => date('Y-m-d'),
        'shift'                => 'DAY',
        'jenis_pupuk_id'       => 1,
        'kompartemen_id'       => (int) $rmsKomp['id'],
        'kategori_pengeluaran' => 'PINDAH_STOK_TRUK',
        'jumlah'               => '10',
        'jumlah_truk'          => 1,
        'lokasi_id'            => 1,
        'keperluan'            => 'Uji RMS kosong',
        'petugas'              => 'Administrator',
    ], $adminUser);
    throw new Exception('Harusnya gagal karena RMS kosong!');
} catch (StokTidakCukupException) {
    echo "    - [LULUS] Pengeluaran dari kompartemen RMS (0,00 Ton) ditolak (BR-17)\n";
}

// Coba kategori kapal pada H2O2 -> harus ditolak ValidationException (BR-21)
try {
    $pengeluaranService->create([
        'tanggal'              => date('Y-m-d'),
        'shift'                => 'DAY',
        'jenis_pupuk_id'       => 2,
        'kompartemen_id'       => 5,
        'kategori_pengeluaran' => 'PINDAH_STOK_TRUK',
        'jumlah'               => '5',
        'lokasi_id'            => 12,
        'keperluan'            => 'Uji kategori terlarang',
        'petugas'              => 'Administrator',
    ], $adminUser);
    throw new Exception('Harusnya gagal karena H2O2 tidak boleh PINDAH_STOK_TRUK!');
} catch (ValidationException) {
    echo "    - [LULUS] Kategori PINDAH_STOK_TRUK untuk H2O2 ditolak (BR-21)\n";
}

// Tambah stok masuk ke RMS 100 Ton lalu keluarkan 20 Ton -> sisa RMS 80 Ton
$smRmsId = $stokMasukService->create([
    'tanggal'        => date('Y-m-d'),
    'shift'          => 'NIGHT',
    'nomor_bukti'    => 'SM-RMS-01',
    'jenis_pupuk_id' => 1,
    'kompartemen_id' => (int) $rmsKomp['id'],
    'jumlah'         => '100',
    'sumber'         => 'Bagging',
], (int) $adminUser['id']);

$pengeluaranService->create([
    'tanggal'              => date('Y-m-d'),
    'shift'                => 'NIGHT',
    'jenis_pupuk_id'       => 1,
    'kompartemen_id'       => (int) $rmsKomp['id'],
    'kategori_pengeluaran' => 'MITRA_BISNIS',
    'jumlah'               => '20',
    'jumlah_truk'          => 0,
    'lokasi_id'            => 1,
    'keperluan'            => 'Uji RMS terisi',
    'petugas'              => 'Administrator',
], $adminUser);
assert($stokRepo->getSisaKompartemen((int) $rmsKomp['id']) === '80.00');

try {
    $stokMasukService->delete($smRmsId);
    throw new Exception('Hapus stok masuk RMS terpakai harusnya ditolak!');
} catch (ValidationException) {
    echo "    - [LULUS] Hapus stok masuk RMS terpakai ditolak (BR-04/BR-17)\n";
}

// 5. Test Loading Kapal & Auto FINISHED (CC-V2-08, BR-19)
echo "[5] Test Loading Kapal (BR-19)...\n";
$kapalService = new LoadingKapalService();
try {
    $kapalService->storeMuat(1, [
        'tanggal'        => date('Y-m-d'),
        'shift'          => 'DAY',
        'kompartemen_id' => 1,
        'muat_ton'       => '3000',
        'petugas'        => 'Administrator',
    ], $adminUser);
    throw new Exception('Muat melebihi sisa balance 2.766,80 harus ditolak!');
} catch (ValidationException) {
    echo "    - [LULUS] Muat melebihi party kapal ditolak (BR-19)\n";
}

$kapalService->storeMuat(1, [
    'tanggal'        => date('Y-m-d'),
    'shift'          => 'NIGHT',
    'kompartemen_id' => 1,
    'muat_ton'       => '2766.80',
    'petugas'        => 'Administrator',
], $adminUser);

$showKapal = $kapalService->getShowData(1, $adminUser);
assert($showKapal['kapal']['status'] === 'FINISHED');
assert($showKapal['kapal']['balance'] === '0.00');

try {
    $kapalService->storeMuat(1, [
        'tanggal'        => date('Y-m-d'),
        'shift'          => 'DAY',
        'kompartemen_id' => 1,
        'muat_ton'       => '1',
        'petugas'        => 'Administrator',
    ], $adminUser);
    throw new Exception('Kapal FINISHED harus menolak muat baru!');
} catch (ValidationException) {
    echo "    - [LULUS] Balance 0 otomatis FINISHED & menolak muat baru (BR-19)\n";
}

assert(LoadingKapalPolicy::canEditMuat(['id' => 2, 'role' => 'karyawan'], ['created_by' => 2, 'created_at' => date('Y-m-d H:i:s')]) === true);
assert(LoadingKapalPolicy::canEditMuat(['id' => 2, 'role' => 'karyawan'], ['created_by' => 3, 'created_at' => date('Y-m-d H:i:s')]) === false);

// 6. Test Akumulasi Awal, Dashboard v2, Export 3 Sheet (CC-V2-09, CC-V2-10)
echo "[6] Test Akumulasi Awal, Dashboard v2, & Export 3 Sheet...\n";
$akumService = new AkumulasiAwalService();
$akumData = $akumService->getPageData(2026);
assert(count($akumData['rows']) >= 6);

$dashData = (new DashboardService())->getDashboardData();
assert(isset($dashData['ringkasan_lini1'], $dashData['kapal_aktif'], $dashData['chart_keperluan_per_jenis']));
assert(isset($dashData['stok_cards'][0]['kompartemen']));

$exportService = new ExportService();
$spreadsheet = $exportService->buildSpreadsheet();
assert($spreadsheet->getSheetCount() === 3);
assert($spreadsheet->getSheet(0)->getTitle() === 'Data Pengeluaran');
assert($spreadsheet->getSheet(1)->getTitle() === 'Ringkasan Stok');
assert($spreadsheet->getSheet(2)->getTitle() === 'Loading Kapal');
$exportFile = $contohDir . '/contoh-pengeluaran.xlsx';
(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($exportFile);
assert(file_exists($exportFile) && filesize($exportFile) > 1000);
echo "    -> Akumulasi, Dashboard v2, & Export 3 Sheet: LULUS!\n";

// 7. Test ErrorHandler (StokTidakCukupException -> 302 + flash + old, 403, 404)
echo "[7] Test ErrorHandler...\n";
$_POST = ['jumlah' => '999', 'keperluan' => 'Uji form'];
$_SERVER['HTTP_REFERER'] = 'http://localhost/laporan-pupuk/pengeluaran/create';
$resStok = ErrorHandler::resolveException(new StokTidakCukupException('Pupuk NPK', '12.50', 'Ton'), new Request());
$refProp = new ReflectionProperty($resStok, 'statusCode');
assert($refProp->getValue($resStok) === 302);
assert(($_SESSION['_flash']['new']['errors']['jumlah'][0] ?? '') === 'Stok Pupuk NPK tidak cukup. Sisa: 12,50 Ton');
assert(($_SESSION['_flash']['new']['old']['keperluan'] ?? '') === 'Uji form');
assert($refProp->getValue(ErrorHandler::resolveException(new AksesDitolakException('Dilarang'), new Request())) === 403);
assert($refProp->getValue(ErrorHandler::resolveException(new NotFoundException('Kosong'), new Request())) === 404);
echo "    -> ErrorHandler: LULUS!\n";

echo "\n=== SEMUA PENGUJIAN BACKEND v2 BERHASIL DENGAN SEMPURNA! ===\n";
