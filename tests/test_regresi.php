<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Env;
use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Domain\Enum\JenisLaporan;
use App\Domain\Exception\StokTidakCukupException;
use App\Domain\Exception\ValidationException;
use App\Domain\ValueObject\Jumlah;
use App\Domain\ValueObject\Periode;
use App\Repositories\LokasiRepository;
use App\Services\DashboardService;
use App\Services\LaporanService;
use App\Services\LoadingKapalService;
use App\Services\PengeluaranService;
use App\Services\StokMasukService;

Env::load(BASE_PATH . '/config/.env');
Env::set('DB_NAME', 'db_laporan_pupuk_test');
date_default_timezone_set('Asia/Jakarta');

const ADMIN = ['id' => 1, 'role' => 'admin', 'nama' => 'Administrator', 'username' => 'admin'];

function koneksiBaru(string $db = ''): PDO
{
    $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', Env::get('DB_HOST', 'localhost'), (int) Env::get('DB_PORT', '3306'));
    return new PDO($dsn . ($db !== '' ? ";dbname={$db}" : ''), Env::get('DB_USER', 'root'), Env::get('DB_PASS', ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
}

function jalankanOperasi(string $op): void
{
    $keluar = [
        'tanggal' => '2026-11-24', 'shift' => 'DAY', 'jenis_pupuk_id' => 1, 'kompartemen_id' => 2,
        'kategori_pengeluaran' => 'PINDAH_STOK_TRUK', 'jumlah' => '2000', 'jumlah_truk' => 1,
        'lokasi_id' => 1, 'keperluan' => 'Uji', 'petugas' => 'Uji', 'keterangan' => '',
    ];
    $muat = ['tanggal' => '2026-11-24', 'shift' => 'DAY', 'kompartemen_id' => 2, 'muat_ton' => '2000', 'petugas' => 'Uji', 'keterangan' => ''];
    $masuk = [
        'tanggal' => '2026-11-23', 'shift' => 'NIGHT', 'nomor_bukti' => '', 'jenis_pupuk_id' => 1, 'kompartemen_id' => 2,
        'jumlah' => '1000', 'sumber' => '', 'keterangan' => '',
    ];

    match ($op) {
        'pengeluaran_tambah' => (new PengeluaranService())->create($keluar, ADMIN),
        'pengeluaran_edit'   => (new PengeluaranService())->update(1, $keluar, ADMIN),
        'muat_tambah'        => (new LoadingKapalService())->storeMuat(1, $muat, ADMIN),
        'muat_edit'          => (new LoadingKapalService())->updateMuat(1, $muat, ADMIN),
        'masuk_edit'         => (new StokMasukService())->update(2, $masuk, 1),
        'masuk_hapus'        => (new StokMasukService())->delete(2),
    };
}

if (($argv[1] ?? '') === 'anak') {
    try {
        jalankanOperasi($argv[2]);
        echo 'DITERIMA';
    } catch (StokTidakCukupException | ValidationException) {
        echo 'DITOLAK';
    } catch (Throwable $e) {
        echo get_class($e) . ': ' . $e->getMessage();
    }
    exit;
}

ob_start();

$skema = preg_replace('/\bdb_laporan_pupuk\b/', 'db_laporan_pupuk_test', (string) file_get_contents(BASE_PATH . '/docs/database.sql'));
$resetDb = function () use ($skema): void {
    $pdo = koneksiBaru();
    $stmt = $pdo->query((string) $skema);
    while ($stmt->nextRowset()) {
    }
};

$gagal = 0;
$cek = function (string $nama, mixed $harapan, mixed $hasil) use (&$gagal): void {
    $ok = $harapan === $hasil;
    $gagal += $ok ? 0 : 1;
    echo ($ok ? '[LULUS] ' : '[GAGAL] ') . $nama
        . ($ok ? '' : ' | harapan: ' . json_encode($harapan) . ', hasil: ' . json_encode($hasil)) . "\n";
};

$resetDb();
$pdo = Database::getConnection();

$laporan = new LaporanService();
$nov = $laporan->build(JenisLaporan::Bulanan, Periode::bulanan('2026-11'), 1);
$des = $laporan->build(JenisLaporan::Bulanan, Periode::bulanan('2026-12'), 1);
$thn = $laporan->build(JenisLaporan::Tahunan, Periode::tahunan(2026), 1);
$rekap = fn (array $l): array => array_column($l['rekap'], null, 'kode');
$cek('Bulanan: keluar NPK = truk 1.749,10 + kapal 920,75', '2.669,85', $rekap($nov)['NPK']['keluar_fmt']);
$cek('Bulanan: sisa akhir NPK = Excel', '7.237,35', $rekap($nov)['NPK']['sisa_akhir_fmt']);
$cek('Bulanan: sisa akhir H2O2 = Excel', '381,47', $rekap($nov)['H2O2']['sisa_akhir_fmt']);
$cek('Stok awal Desember = sisa akhir November', $rekap($nov)['NPK']['sisa_akhir_fmt'], $rekap($des)['NPK']['stok_awal_fmt']);
$cek('Tahunan: November memuat kapal', '2.669,85', $thn['rekap_tahunan']['baris'][10]['nilai']['NPK']);
$cek('Tahunan: total memuat kapal', '2.669,85', $thn['rekap_tahunan']['total']['NPK']);
$kapal = array_values(array_filter($nov['rincian'], fn (array $r): bool => str_contains($r['keperluan'], 'KM. SAHABAT SEJATI 8')));
$cek('Rincian bulanan memuat baris kapal', ['920,75'], array_column($kapal, 'jumlah_fmt'));
$cek('Nomor urut rincian berurutan', range(1, 13), array_column($nov['rincian'], 'no'));

$pdo->exec('UPDATE pengeluaran SET tanggal = CURDATE()');
$pdo->exec('UPDATE loading_kapal_muat SET tanggal = CURDATE()');
Auth::login(ADMIN);
$dash = (new DashboardService())->getDashboardData();
$kartu = array_column($dash['stok_cards'], null, 'kode')['NPK'];
$cek('Dashboard: keluar hari ini memuat kapal', '2.669,85', $kartu['keluar_hari_ini_fmt']);
$cek('Dashboard: keluar bulan ini memuat kapal', '2.669,85', $kartu['keluar_bulan_ini_fmt']);
$cek('Dashboard: tren hari ini memuat kapal', 2669.85, array_column($dash['chart_tren']['series'], 'data', 'name')['Pupuk NPK 15-10-12 @50 KG'][29]);
$cek('Dashboard: Lini I tanpa kapal', '1.749,10', $dash['ringkasan_lini1']['npk_hari_ini_fmt']);

foreach (['pengeluaran_tambah', 'pengeluaran_edit', 'muat_tambah', 'muat_edit', 'masuk_edit', 'masuk_hapus'] as $op) {
    $resetDb();
    $induk = koneksiBaru('db_laporan_pupuk_test');
    $induk->beginTransaction();
    $induk->query('SELECT id FROM jenis_pupuk WHERE id = 1 FOR UPDATE')->fetchAll();

    $proses = proc_open([PHP_BINARY, __FILE__, 'anak', $op], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipa);
    $pantau = koneksiBaru();
    $menunggu = false;
    for ($i = 0; $i < 40 && !$menunggu; $i++) {
        usleep(150_000);
        $menunggu = (int) $pantau->query("SELECT COUNT(*) FROM information_schema.innodb_trx WHERE trx_state = 'LOCK WAIT'")->fetchColumn() > 0;
    }
    $induk->exec("INSERT INTO pengeluaran (tanggal, shift, jenis_pupuk_id, kompartemen_id, jumlah, satuan_id, lokasi_id, keperluan, petugas, created_by)
                  VALUES ('2026-11-24', 'DAY', 1, 2, 2500, 3, 1, 'Uji induk', 'Uji', 1)");
    $induk->commit();
    $hasil = stream_get_contents($pipa[1]) . stream_get_contents($pipa[2]);
    proc_close($proses);

    $sisa = (float) $pantau->query('SELECT sisa FROM db_laporan_pupuk_test.v_stok_kompartemen WHERE kompartemen_id = 2')->fetchColumn();
    $cek("Bersamaan {$op}: anak sempat menunggu, ditolak, stok tidak minus", [true, 'DITOLAK', 369.0], [$menunggu, $hasil, $sisa]);
}

$resetDb();
$pdo->exec("INSERT INTO users (id, nama, username, role, password_hash) VALUES (2, 'Budi Uji', 'budi', 'admin', 'x')");
foreach ([1, 2] as $ke) {
    $stmt = koneksiBaru('db_laporan_pupuk_test')->query((string) file_get_contents(BASE_PATH . '/docs/migrasi-excel-2026.sql'));
    while ($stmt->nextRowset()) {
    }
    $cek("Migrasi lokasi Excel, jalan ke-{$ke}", 69, (int) $pdo->query('SELECT COUNT(*) FROM lokasi')->fetchColumn());
}
$kunciLokasi = array_map(LokasiRepository::kunci(...), $pdo->query('SELECT nama FROM lokasi')->fetchAll(PDO::FETCH_COLUMN));
$cek('Nama lokasi tidak ada yang kembar', count($kunciLokasi), count(array_unique($kunciLokasi)));
$cek('Kunci lokasi menyamakan variasi tulisan', LokasiRepository::kunci('GD SERDANG BEDAGAI II'), LokasiRepository::kunci('  GD.SERDANG  BEDAGAI 2'));

$baris = fn (int $komp, string $jumlah): array => [
    'tanggal' => '2026-11-25', 'shift' => 'NIGHT', 'jenis_pupuk_id' => $komp === 5 ? 2 : 1, 'kompartemen_id' => $komp,
    'kategori_pengeluaran' => $komp === 5 ? 'MITRA_BISNIS' : 'PINDAH_STOK_TRUK', 'jumlah' => $jumlah, 'jumlah_truk' => 1,
    'lokasi_id' => 1, 'keperluan' => 'Uji', 'petugas' => 'Uji', 'keterangan' => '',
];
$hitungBaris = fn (): int => (int) $pdo->query('SELECT COUNT(*) FROM pengeluaran')->fetchColumn();
$awal = $hitungBaris();
$kunciError = '';
try {
    (new PengeluaranService())->createMany([$baris(2, '2000'), $baris(2, '2000')], ADMIN);
} catch (ValidationException $e) {
    $kunciError = array_key_first($e->getErrors());
}
$cek('Input harian: stok kurang di baris 2 membatalkan semua baris', ['baris-1-jumlah', $awal], [$kunciError, $hitungBaris()]);
$cek('Input harian: NPK dan H2O2 tersimpan sekaligus', [2, $awal + 2], [count((new PengeluaranService())->createMany([$baris(5, '10'), $baris(2, '1.065')], ADMIN)), $hitungBaris()]);
$cek('1.065 dibaca seribu enam puluh lima', '1065.00', $pdo->query('SELECT jumlah FROM pengeluaran ORDER BY id DESC LIMIT 1')->fetchColumn());
$cek('Desimal titik tetap desimal', ['61.60', '0.13', '1065.50'], array_map(Jumlah::normalize(...), ['61.6', '0.125', '1.065,5']));
$cek('Daily Stock memakai SWING SHIFT', true, str_ends_with($laporan->buildDailyStock('2026-11-25', 'NIGHT')['kop']['subjudul_shift'], 'SWING SHIFT'));

$akses = function (): string {
    $hasil = (new AuthMiddleware())->handle(new Request(), fn (): string => 'lanjut:' . Auth::role());
    return $hasil instanceof Response ? 'login' : $hasil;
};
$masukSebagaiBudi = fn () => Auth::login(['id' => 2, 'nama' => 'Budi Uji', 'username' => 'budi', 'role' => 'admin']);

$masukSebagaiBudi();
$cek('Sesi: admin aktif boleh lanjut', 'lanjut:admin', $akses());
$pdo->exec("UPDATE users SET role = 'karyawan', must_change_password = 1 WHERE id = 2");
$cek('Sesi: penurunan role langsung berlaku', 'lanjut:karyawan', $akses());
$cek('Sesi: wajib ganti password langsung berlaku', true, Auth::mustChangePassword());
$cek('Sesi: hash password tidak ikut tersimpan', false, isset(Auth::user()['password_hash']));
$pdo->exec('UPDATE users SET is_active = 0 WHERE id = 2');
$cek('Sesi: akun nonaktif dikeluarkan', ['login', false], [$akses(), Auth::check()]);
$masukSebagaiBudi();
$pdo->exec('DELETE FROM users WHERE id = 2');
$cek('Sesi: akun terhapus dikeluarkan', ['login', false], [$akses(), Auth::check()]);

$_SERVER['REMOTE_ADDR'] = '10.0.0.5';
$_SERVER['HTTP_X_FORWARDED_FOR'] = '1.2.3.4';
$cek('IP memakai REMOTE_ADDR', '10.0.0.5', (new Request())->ip());

echo $gagal === 0 ? "\n=== SEMUA TES REGRESI LULUS ===\n" : "\n=== {$gagal} TES GAGAL ===\n";
ob_end_flush();
exit($gagal === 0 ? 0 : 1);
