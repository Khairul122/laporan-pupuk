<?php
/**
 * UI-04 — data contoh sesuai kontrak TASKS.md §3, untuk menguji view tanpa backend.
 * Semua angka/tanggal di sini fiktif (contoh), bukan data produksi.
 * Query ?role=karyawan mengubah sudut pandang menjadi karyawan; ?kosong=1 mengosongkan data.
 */
$role = ($_GET['role'] ?? 'admin') === 'karyawan' ? 'karyawan' : 'admin';
$kosong = !empty($_GET['kosong']);
$xss = '<script>alert(1)</script>';

$menu_def = [
    ['dashboard', 'Dashboard', 'ti ti-gauge', '/dashboard', false],
    ['pengeluaran', 'Pengeluaran', 'ti ti-arrow-up-right', '/pengeluaran', false],
    ['stok', 'Sisa Stok', 'ti ti-package', '/stok', false],
];
if ($role === 'admin') {
    $menu_def = array_merge($menu_def, [
        ['stok-masuk', 'Stok Masuk', 'ti ti-arrow-down-left', '/stok-masuk', false],
        ['laporan', 'Laporan & PDF', 'ti ti-file-analytics', '/laporan', false],
        ['master', 'Master Data', 'ti ti-database', '/master/jenis-pupuk', true],
        ['users', 'Pengguna', 'ti ti-users', '/users', false],
        ['pengaturan', 'Pengaturan Kop', 'ti ti-settings', '/pengaturan', false],
        ['log', 'Log Aktivitas', 'ti ti-history', '/log-aktivitas', false],
    ]);
} else {
    $menu_def[] = ['laporan', 'Laporan Harian', 'ti ti-file-analytics', '/laporan', false];
}
$menu = [];
foreach ($menu_def as [$key, $label, $icon, $path, $children]) {
    $item = ['key' => $key, 'label' => $label, 'icon' => $icon, 'url' => url($path),
             'active' => $path === '/dashboard' ? in_array($GLOBALS['mock_path'], ['/', '/dashboard'], true) : str_starts_with($GLOBALS['mock_path'], $key === 'master' ? '/master' : $path)];
    if ($key === 'stok') $item['active'] = $GLOBALS['mock_path'] === '/stok' || str_starts_with($GLOBALS['mock_path'], '/stok/');
    if ($children) {
        $item['children'] = [];
        foreach (['jenis-pupuk' => 'Jenis Pupuk', 'satuan' => 'Satuan', 'lokasi' => 'Lokasi / Blok'] as $r => $l) {
            $item['children'][] = ['label' => $l, 'url' => url('/master/' . $r), 'active' => str_starts_with($GLOBALS['mock_path'], '/master/' . $r)];
        }
    }
    $menu[] = $item;
}

$global = [
    'app_name' => 'Laporan Pupuk NPK & H2O2',
    'page_title' => 'Dashboard',
    'breadcrumbs' => [],
    'auth_user' => $role === 'admin'
        ? ['id' => 1, 'nama' => 'Administrator', 'username' => 'admin', 'role' => 'admin', 'jabatan' => 'Kepala Gudang', 'inisial' => 'AD']
        : ['id' => 2, 'nama' => 'Budi Santoso', 'username' => 'budi', 'role' => 'karyawan', 'jabatan' => 'Petugas Lapangan', 'inisial' => 'BS'],
    'menu' => $menu,
    'flash' => [],
    'errors' => [],
    'csrf_field' => '<input type="hidden" name="_token" value="mocktoken">',
    'stok_alert_count' => $kosong ? 0 : 1,
];

$jenis = [
    ['id' => 1, 'kode' => 'NPK', 'nama' => 'Pupuk NPK 16-16-16', 'satuan' => 'kg', 'warna' => '#206bc4', 'sisa' => '1240.50', 'sisa_fmt' => '1.240,50'],
    ['id' => 2, 'kode' => 'H2O2', 'nama' => 'Hidrogen Peroksida 50%', 'satuan' => 'liter', 'warna' => '#2fb344', 'sisa' => '38.00', 'sisa_fmt' => '38,00'],
];
$lokasi = [
    ['id' => 1, 'kode' => 'BLK-A', 'nama' => 'Blok A'], ['id' => 2, 'kode' => 'BLK-B', 'nama' => 'Blok B'],
    ['id' => 3, 'kode' => 'BLK-C', 'nama' => 'Blok C'], ['id' => 4, 'kode' => 'GH-1', 'nama' => 'Green House 1'],
];

$days = [];
for ($i = 29; $i >= 0; $i--) { $days[] = date('j', strtotime("-$i day")) . ' ' . ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'][(int) date('n', strtotime("-$i day"))]; }
mt_srand(7);
$npk = []; $h2 = [];
foreach ($days as $k => $_) { $npk[] = $kosong ? 0 : round(40 + 25 * sin($k / 3) + mt_rand(0, 30), 1); $h2[] = $kosong ? 0 : round(4 + 2 * cos($k / 4) + mt_rand(0, 3), 1); }

$row = function (int $id, string $tgl, int $j, string $jml, int $lok, string $kep, string $pet, ?string $ket, string $oleh, bool $edit) use ($jenis, $lokasi) {
    $jj = $jenis[$j]; $ll = $lokasi[$lok];
    return ['id' => $id, 'tanggal' => $tgl, 'tanggal_fmt' => $tgl, 'jenis_kode' => $jj['kode'], 'jenis_nama' => $jj['nama'], 'warna' => $jj['warna'],
            'jumlah' => $jml, 'jumlah_fmt' => $jml, 'satuan' => $jj['satuan'], 'lokasi_kode' => $ll['kode'], 'lokasi_nama' => $ll['nama'],
            'keperluan' => $kep, 'petugas' => $pet, 'keterangan' => $ket, 'dibuat_oleh' => $oleh, 'dibuat_pada_fmt' => $tgl . ' 08:15',
            'can_edit' => $edit, 'can_delete' => $edit];
};
$isAdmin = $role === 'admin';
$rows = $kosong ? [] : [
    $row(31, '27 Nov 2026', 0, '125,50', 0, 'Pemupukan rutin tanaman muda', 'Budi Santoso', null, 'Budi Santoso', true),
    $row(30, '27 Nov 2026', 1, '6,00', 3, 'Sterilisasi media tanam', 'Siti Aminah', 'Campur 1:20', 'Siti Aminah', $isAdmin),
    $row(29, '26 Nov 2026', 0, '80,00', 1, 'Pemupukan susulan', 'Budi Santoso', null, 'Budi Santoso', $isAdmin),
    $row(28, '26 Nov 2026', 0, '42,25', 2, $xss, 'Andi', 'Uji escape XSS', 'Andi', $isAdmin),
    $row(27, '25 Nov 2026', 1, '4,50', 3, 'Pembersihan irigasi tetes', 'Siti Aminah', null, 'Siti Aminah', $isAdmin),
];
$pagination = ['page' => 1, 'per_page' => 25, 'total' => $kosong ? 0 : 128, 'last_page' => 6, 'base_url' => url('/pengeluaran') . '?jenis_pupuk_id=1'];

$stok_cards = [
    ['jenis_pupuk_id' => 1, 'kode' => 'NPK', 'nama' => 'Pupuk NPK 16-16-16', 'satuan' => 'kg', 'warna' => '#206bc4', 'sisa' => '1240.50', 'sisa_fmt' => '1.240,50',
     'stok_minimum_fmt' => '500,00', 'status' => 'aman', 'persen_terhadap_minimum' => 100, 'masuk_bulan_ini_fmt' => '2.000,00', 'keluar_hari_ini_fmt' => '125,50', 'keluar_bulan_ini_fmt' => '1.684,25'],
    ['jenis_pupuk_id' => 2, 'kode' => 'H2O2', 'nama' => 'Hidrogen Peroksida 50%', 'satuan' => 'liter', 'warna' => '#2fb344', 'sisa' => '38.00', 'sisa_fmt' => '38,00',
     'stok_minimum_fmt' => '50,00', 'status' => 'menipis', 'persen_terhadap_minimum' => 76, 'masuk_bulan_ini_fmt' => '100,00', 'keluar_hari_ini_fmt' => '6,00', 'keluar_bulan_ini_fmt' => '142,00'],
];

$bc = fn(string ...$l) => array_map(fn($x) => ['label' => $x, 'url' => url('/dashboard')], array_merge(['Beranda'], $l));

return [
    '/login' => ['auth/login', 'auth', [
        'app_name' => 'Laporan Pupuk NPK & H2O2', 'flash' => !empty($_GET['gagal']) ? ['error' => 'Username atau password salah.'] : [], 'errors' => [],
        'csrf_field' => '<input type="hidden" name="_token" value="mocktoken">',
        'old_username' => !empty($_GET['gagal']) ? 'admin' : '', 'locked_until' => !empty($_GET['kunci']) ? '14:32' : null,
        'instansi' => ['nama' => 'UPT Perkebunan Contoh', 'logo_url' => null],
    ]],
    '/dashboard' => ['dashboard/index', 'app', [
        'page_title' => 'Dashboard', 'breadcrumbs' => [],
        'stok_cards' => $kosong ? [] : $stok_cards,
        'ringkasan' => ['transaksi_hari_ini' => $kosong ? 0 : 7, 'transaksi_bulan_ini' => $kosong ? 0 : 128, 'lokasi_aktif' => 4, 'input_saya_hari_ini' => $kosong ? 0 : 2],
        'chart_tren' => ['categories' => $days, 'series' => [['name' => 'NPK (kg)', 'color' => '#206bc4', 'data' => $npk], ['name' => 'H2O2 (liter)', 'color' => '#2fb344', 'data' => $h2]]],
        'chart_lokasi' => ['categories' => ['Blok A', 'Blok B', 'Blok C', 'Green House 1'], 'series' => [['name' => 'NPK', 'color' => '#206bc4', 'data' => $kosong ? [0, 0, 0, 0] : [620, 480, 384.25, 200]], ['name' => 'H2O2', 'color' => '#2fb344', 'data' => $kosong ? [0, 0, 0, 0] : [20, 12, 10, 100]]]],
        'chart_keperluan' => $kosong ? ['labels' => [], 'series' => []] : ['labels' => ['Pemupukan rutin', 'Pemupukan susulan', 'Sterilisasi media', 'Irigasi tetes', 'Lain-lain'], 'series' => [820, 540, 96, 46, 324.25]],
        'chart_keperluan_per_jenis' => [
            ['jenis_pupuk_id' => 1, 'kode' => 'NPK', 'nama' => 'Pupuk NPK 16-16-16', 'satuan' => 'kg', 'warna' => '#206bc4',
             'labels' => $kosong ? [] : ['Pemupukan rutin', 'Pemupukan susulan', 'Lain-lain'], 'series' => $kosong ? [] : [820, 540, 324.25], 'total_fmt' => $kosong ? '0,00' : '1.684,25'],
            ['jenis_pupuk_id' => 2, 'kode' => 'H2O2', 'nama' => 'Hidrogen Peroksida 50%', 'satuan' => 'liter', 'warna' => '#2fb344',
             'labels' => $kosong ? [] : ['Sterilisasi media', 'Irigasi tetes'], 'series' => $kosong ? [] : [96, 46], 'total_fmt' => $kosong ? '0,00' : '142,00'],
        ],
        'pengeluaran_terbaru' => $rows, 'bulan_label' => 'November 2026',
    ]],
    '/pengeluaran' => ['pengeluaran/index', 'app', [
        'page_title' => 'Pengeluaran Pupuk', 'breadcrumbs' => $bc('Pengeluaran'),
        'rows' => $rows, 'filter' => ['mulai' => '2026-11-01', 'selesai' => '2026-11-27', 'jenis_pupuk_id' => null, 'lokasi_id' => null, 'q' => null],
        'opsi_jenis' => $jenis, 'opsi_lokasi' => $lokasi,
        'total_per_jenis' => $kosong ? [] : [['kode' => 'NPK', 'nama' => 'Pupuk NPK', 'total_fmt' => '1.684,25', 'satuan' => 'kg'], ['kode' => 'H2O2', 'nama' => 'H2O2', 'total_fmt' => '142,00', 'satuan' => 'liter']],
        'pagination' => $pagination, 'can_export' => $isAdmin,
    ]],
    '/pengeluaran/create' => ['pengeluaran/form', 'app', [
        'page_title' => 'Catat Pengeluaran', 'breadcrumbs' => $bc('Pengeluaran', 'Catat'),
        'errors' => !empty($_GET['error']) ? ['jumlah' => ['Stok H2O2 tidak cukup. Sisa: 38,00 liter'], 'keperluan' => ['Keperluan wajib diisi.']] : [],
        'mode' => 'create', 'action_url' => url('/pengeluaran'),
        'item' => ['id' => null, 'tanggal' => date('Y-m-d'), 'jenis_pupuk_id' => !empty($_GET['error']) ? 2 : null, 'jumlah' => !empty($_GET['error']) ? '40' : '', 'lokasi_id' => null, 'keperluan' => '', 'petugas' => $global['auth_user']['nama'], 'keterangan' => ''],
        'opsi_jenis' => $jenis, 'opsi_lokasi' => $lokasi, 'tanggal_terkunci' => !$isAdmin, 'tanggal_max' => date('Y-m-d'), 'stok_api_url' => url('/api/stok/'),
    ]],
    '/stok-masuk' => ['stok-masuk/index', 'app', [
        'page_title' => 'Stok Masuk', 'breadcrumbs' => $bc('Stok Masuk'),
        'rows' => $kosong ? [] : [
            ['id' => 5, 'tanggal_fmt' => '20 Nov 2026', 'nomor_bukti' => 'SJ-2026-118', 'jenis_nama' => 'Pupuk NPK 16-16-16', 'warna' => '#206bc4', 'jumlah_fmt' => '2.000,00', 'satuan' => 'kg', 'sumber' => 'Gudang pusat', 'keterangan' => null, 'dibuat_oleh' => 'Administrator'],
            ['id' => 4, 'tanggal_fmt' => '18 Nov 2026', 'nomor_bukti' => null, 'jenis_nama' => 'Hidrogen Peroksida 50%', 'warna' => '#2fb344', 'jumlah_fmt' => '100,00', 'satuan' => 'liter', 'sumber' => 'CV Kimia Tani', 'keterangan' => '4 jeriken', 'dibuat_oleh' => 'Administrator'],
        ],
        'filter' => ['mulai' => null, 'selesai' => null, 'jenis_pupuk_id' => null], 'opsi_jenis' => $jenis,
        'pagination' => ['page' => 1, 'per_page' => 25, 'total' => 2, 'last_page' => 1, 'base_url' => url('/stok-masuk')],
    ]],
    '/stok-masuk/create' => ['stok-masuk/form', 'app', [
        'page_title' => 'Tambah Stok Masuk', 'breadcrumbs' => $bc('Stok Masuk', 'Tambah'), 'mode' => 'create', 'action_url' => url('/stok-masuk'),
        'item' => ['id' => null, 'tanggal' => date('Y-m-d'), 'nomor_bukti' => '', 'jenis_pupuk_id' => null, 'jumlah' => '', 'sumber' => '', 'keterangan' => ''], 'opsi_jenis' => $jenis,
    ]],
    '/stok' => ['stok/index', 'app', [
        'page_title' => 'Sisa Stok', 'breadcrumbs' => $bc('Sisa Stok'), 'is_admin' => $isAdmin,
        'stok_rows' => [
            ['jenis_pupuk_id' => 1, 'kode' => 'NPK', 'nama' => 'Pupuk NPK 16-16-16', 'satuan' => 'kg', 'warna' => '#206bc4', 'total_masuk_fmt' => '12.000,00', 'total_keluar_fmt' => '10.759,50', 'sisa_fmt' => '1.240,50', 'stok_minimum_fmt' => '500,00', 'status' => 'aman', 'is_active' => true],
            ['jenis_pupuk_id' => 2, 'kode' => 'H2O2', 'nama' => 'Hidrogen Peroksida 50%', 'satuan' => 'liter', 'warna' => '#2fb344', 'total_masuk_fmt' => '600,00', 'total_keluar_fmt' => '562,00', 'sisa_fmt' => '38,00', 'stok_minimum_fmt' => '50,00', 'status' => 'menipis', 'is_active' => true],
        ],
    ]],
    '/stok/kartu' => ['stok/kartu', 'app', [
        'page_title' => 'Kartu Stok', 'breadcrumbs' => $bc('Sisa Stok', 'Kartu stok'),
        'filter' => ['jenis_pupuk_id' => 2, 'mulai' => '2026-11-01', 'selesai' => '2026-11-27'], 'opsi_jenis' => $jenis,
        'jenis' => ['kode' => 'H2O2', 'nama' => 'Hidrogen Peroksida 50%', 'satuan' => 'liter'], 'saldo_awal_fmt' => '80,00',
        'mutasi' => [
            ['tanggal_fmt' => '18 Nov 2026', 'uraian' => 'Stok masuk — CV Kimia Tani', 'masuk_fmt' => '100,00', 'keluar_fmt' => null, 'saldo_fmt' => '180,00'],
            ['tanggal_fmt' => '25 Nov 2026', 'uraian' => 'Pembersihan irigasi tetes (GH-1)', 'masuk_fmt' => null, 'keluar_fmt' => '4,50', 'saldo_fmt' => '175,50'],
            ['tanggal_fmt' => '27 Nov 2026', 'uraian' => 'Sterilisasi media tanam (GH-1)', 'masuk_fmt' => null, 'keluar_fmt' => '137,50', 'saldo_fmt' => '38,00'],
        ], 'saldo_akhir_fmt' => '38,00',
    ]],
    '/master/jenis-pupuk' => ['master/jenis-pupuk/index', 'app', [
        'page_title' => 'Jenis Pupuk', 'breadcrumbs' => $bc('Master Data', 'Jenis Pupuk'), 'resource' => 'jenis-pupuk',
        'rows' => [
            ['id' => 1, 'kode' => 'NPK', 'nama' => 'Pupuk NPK 16-16-16', 'is_active' => true, 'dipakai' => true, 'satuan' => 'kg', 'stok_minimum_fmt' => '500,00', 'warna' => '#206bc4', 'keterangan' => null],
            ['id' => 2, 'kode' => 'H2O2', 'nama' => 'Hidrogen Peroksida 50%', 'is_active' => true, 'dipakai' => true, 'satuan' => 'liter', 'stok_minimum_fmt' => '50,00', 'warna' => '#2fb344', 'keterangan' => 'Konsentrasi 50%'],
            ['id' => 3, 'kode' => 'UREA', 'nama' => 'Urea (uji)', 'is_active' => false, 'dipakai' => false, 'satuan' => 'kg', 'stok_minimum_fmt' => '0,00', 'warna' => '#f59f00', 'keterangan' => null],
        ],
    ]],
    '/master/jenis-pupuk/create' => ['master/jenis-pupuk/form', 'app', [
        'page_title' => 'Tambah Jenis Pupuk', 'breadcrumbs' => $bc('Master Data', 'Jenis Pupuk', 'Tambah'), 'mode' => 'create', 'action_url' => url('/master/jenis-pupuk'),
        'item' => ['id' => null, 'kode' => '', 'nama' => '', 'satuan_id' => '', 'stok_minimum' => '0', 'warna' => '', 'keterangan' => '', 'is_active' => true],
        'opsi_satuan' => [['id' => 1, 'kode' => 'kg', 'nama' => 'Kilogram'], ['id' => 2, 'kode' => 'liter', 'nama' => 'Liter']],
    ]],
    '/master/satuan' => ['master/satuan/index', 'app', [
        'page_title' => 'Satuan', 'breadcrumbs' => $bc('Master Data', 'Satuan'), 'resource' => 'satuan',
        'rows' => [['id' => 1, 'kode' => 'kg', 'nama' => 'Kilogram', 'is_active' => true, 'dipakai' => true], ['id' => 2, 'kode' => 'liter', 'nama' => 'Liter', 'is_active' => true, 'dipakai' => true], ['id' => 3, 'kode' => 'sak', 'nama' => 'Sak', 'is_active' => true, 'dipakai' => false]],
    ]],
    '/master/lokasi' => ['master/lokasi/index', 'app', [
        'page_title' => 'Lokasi / Blok', 'breadcrumbs' => $bc('Master Data', 'Lokasi'), 'resource' => 'lokasi',
        'rows' => array_map(fn($l) => $l + ['is_active' => true, 'dipakai' => $l['id'] < 4, 'keterangan' => null], $lokasi),
    ]],
    '/master/lokasi/create' => ['master/lokasi/form', 'app', [
        'page_title' => 'Tambah Lokasi', 'breadcrumbs' => $bc('Master Data', 'Lokasi', 'Tambah'), 'mode' => 'create', 'action_url' => url('/master/lokasi'),
        'item' => ['id' => null, 'kode' => '', 'nama' => '', 'keterangan' => '', 'is_active' => true],
    ]],
    '/master/satuan/create' => ['master/satuan/form', 'app', [
        'page_title' => 'Tambah Satuan', 'breadcrumbs' => $bc('Master Data', 'Satuan', 'Tambah'), 'mode' => 'create', 'action_url' => url('/master/satuan'), 'item' => ['id' => null, 'kode' => '', 'nama' => ''],
    ]],
    '/users' => ['users/index', 'app', [
        'page_title' => 'Pengguna', 'breadcrumbs' => $bc('Pengguna'),
        'rows' => [
            ['id' => 1, 'nama' => 'Administrator', 'username' => 'admin', 'email' => 'admin@contoh.test', 'nip' => null, 'jabatan' => 'Kepala Gudang', 'role' => 'admin', 'is_active' => true, 'last_login_fmt' => '27 Nov 2026 07:58', 'is_self' => true],
            ['id' => 2, 'nama' => 'Budi Santoso', 'username' => 'budi', 'email' => null, 'nip' => '198801012010011001', 'jabatan' => 'Petugas Lapangan', 'role' => 'karyawan', 'is_active' => true, 'last_login_fmt' => '27 Nov 2026 06:40', 'is_self' => false],
            ['id' => 3, 'nama' => 'Siti Aminah', 'username' => 'siti', 'email' => null, 'nip' => null, 'jabatan' => null, 'role' => 'karyawan', 'is_active' => false, 'last_login_fmt' => null, 'is_self' => false],
        ],
    ]],
    '/users/create' => ['users/form', 'app', [
        'page_title' => 'Tambah Pengguna', 'breadcrumbs' => $bc('Pengguna', 'Tambah'), 'mode' => 'create', 'action_url' => url('/users'),
        'item' => ['id' => null, 'nama' => '', 'username' => '', 'email' => '', 'nip' => '', 'jabatan' => '', 'role' => 'karyawan', 'is_active' => true],
        'opsi_role' => [['value' => 'karyawan', 'label' => 'Karyawan'], ['value' => 'admin', 'label' => 'Admin']], 'password_required' => true,
    ]],
    '/laporan' => ['laporan/index', 'app', [
        'page_title' => $isAdmin ? 'Laporan & PDF' : 'Laporan Harian', 'breadcrumbs' => $bc('Laporan'),
        'pengaturan_lengkap' => !empty($_GET['lengkap']), 'default' => ['tanggal' => date('Y-m-d'), 'bulan' => date('Y-m'), 'tahun' => (int) date('Y')], 'opsi_tahun' => [2026, 2025],
        'riwayat' => $kosong ? [] : [
            ['nomor_laporan' => '007/LAP-PUPUK/B/XI/2026', 'jenis' => 'bulanan', 'periode_label' => 'Bulan Oktober 2026', 'jumlah_cetak' => 2, 'dicetak_oleh' => 'Administrator', 'last_printed_fmt' => '27 Nov 2026 08:01', 'pdf_url' => url('/laporan/pdf?jenis=bulanan&bulan=2026-10')],
            ['nomor_laporan' => '006/LAP-PUPUK/H/XI/2026/R1', 'jenis' => 'harian', 'periode_label' => 'Tanggal 26 November 2026', 'jumlah_cetak' => 1, 'dicetak_oleh' => 'Budi Santoso', 'last_printed_fmt' => '26 Nov 2026 16:20', 'pdf_url' => url('/laporan/pdf?jenis=harian&tanggal=2026-11-26')],
        ],
    ]],
    '/pengaturan' => ['pengaturan/index', 'app', [
        'page_title' => 'Pengaturan Kop & Tanda Tangan', 'breadcrumbs' => $bc('Pengaturan'),
        'item' => ['nama_instansi' => 'UPT Perkebunan Contoh', 'sub_instansi' => 'Seksi Gudang & Sarana Produksi', 'alamat' => 'Jl. Contoh No. 1, Kota Contoh 61200', 'telepon' => '(031) 000000', 'email' => 'gudang@contoh.test', 'website' => '', 'kota_laporan' => 'Kota Contoh', 'prefix_nomor' => 'LAP-PUPUK',
                   'pembuat_nama' => 'Budi Santoso', 'pembuat_jabatan' => 'Petugas Gudang', 'pembuat_nip' => '', 'mengetahui_nama' => '', 'mengetahui_jabatan' => 'Kepala UPT', 'mengetahui_nip' => '', 'tampilkan_qr' => false],
        'logo_url' => null, 'contoh_nomor' => '001/LAP-PUPUK/B/XI/2026', 'qr_tersedia' => false,
    ]],
    '/profil' => ['profil/index', 'app', [
        'page_title' => 'Profil Saya', 'breadcrumbs' => $bc('Profil'),
        'item' => ['nama' => $global['auth_user']['nama'], 'username' => $global['auth_user']['username'], 'email' => '', 'nip' => '', 'jabatan' => (string) $global['auth_user']['jabatan'], 'role' => $role],
    ]],
    '/profil/password' => ['profil/password', 'app', [
        'page_title' => 'Ganti Password', 'breadcrumbs' => $bc('Profil', 'Ganti password'),
        'item' => ['nama' => '', 'username' => '', 'email' => '', 'nip' => '', 'jabatan' => '', 'role' => $role], 'wajib_ganti' => !empty($_GET['wajib']),
    ]],
    '/log-aktivitas' => ['log/index', 'app', [
        'page_title' => 'Log Aktivitas', 'breadcrumbs' => $bc('Log Aktivitas'),
        'rows' => [
            ['waktu_fmt' => '27 Nov 2026 08:15', 'user' => 'Budi Santoso', 'aksi' => 'create', 'modul' => 'pengeluaran', 'deskripsi' => 'Menambah pengeluaran NPK 125,50 kg', 'ip' => '192.168.1.20', 'ada_detail' => true, 'data_lama_json' => null, 'data_baru_json' => "{\n    \"jenis_pupuk_id\": 1,\n    \"jumlah\": \"125.50\"\n}"],
            ['waktu_fmt' => '27 Nov 2026 07:58', 'user' => 'Administrator', 'aksi' => 'login', 'modul' => 'auth', 'deskripsi' => 'Login berhasil', 'ip' => '192.168.1.2', 'ada_detail' => false, 'data_lama_json' => null, 'data_baru_json' => null],
            ['waktu_fmt' => '27 Nov 2026 07:57', 'user' => null, 'aksi' => 'login_gagal', 'modul' => 'auth', 'deskripsi' => 'Login gagal untuk username "admn"', 'ip' => '192.168.1.2', 'ada_detail' => false, 'data_lama_json' => null, 'data_baru_json' => null],
        ],
        'filter' => ['mulai' => null, 'selesai' => null, 'user_id' => null, 'modul' => null], 'opsi_user' => [['id' => 1, 'nama' => 'Administrator'], ['id' => 2, 'nama' => 'Budi Santoso']], 'opsi_modul' => ['auth', 'pengeluaran', 'stok_masuk', 'laporan'],
        'pagination' => ['page' => 1, 'per_page' => 50, 'total' => 3, 'last_page' => 1, 'base_url' => url('/log-aktivitas')],
    ]],
    '/verifikasi' => ['verifikasi/show', 'public', [
        'page_title' => 'Verifikasi Laporan', 'valid' => empty($_GET['palsu']),
        'data' => ['nomor' => '007/LAP-PUPUK/B/XI/2026', 'jenis_label' => 'Laporan Bulanan', 'periode_label' => 'Bulan Oktober 2026', 'diterbitkan_fmt' => '27 November 2026', 'instansi' => 'UPT Perkebunan Contoh',
                   'ringkasan' => [['nama' => 'Pupuk NPK 16-16-16', 'keluar_fmt' => '1.920,00', 'satuan' => 'kg'], ['nama' => 'Hidrogen Peroksida 50%', 'keluar_fmt' => '160,00', 'satuan' => 'liter']],
                   'status' => !empty($_GET['revisi']) ? 'direvisi' : 'sah', 'revisi_terbaru' => !empty($_GET['revisi']) ? '007/LAP-PUPUK/B/XI/2026/R1' : null],
    ]],
    '/error/403' => ['errors/403', null, ['app_name' => 'Laporan Pupuk NPK & H2O2']],
    '/error/404' => ['errors/404', null, ['app_name' => 'Laporan Pupuk NPK & H2O2']],
    '/pdf' => ['pdf/laporan', null, [
        'kop' => ['nama_instansi' => 'UPT Perkebunan Contoh', 'sub_instansi' => 'Seksi Gudang & Sarana Produksi', 'alamat' => 'Jl. Contoh No. 1, Kota Contoh 61200', 'telepon' => '(031) 000000', 'email' => 'gudang@contoh.test', 'website' => null, 'logo_file' => null],
        'laporan' => ['jenis' => $_GET['jenis'] ?? 'bulanan', 'judul' => 'LAPORAN ' . strtoupper($_GET['jenis'] ?? 'bulanan') . ' PENGELUARAN PUPUK NPK & H2O2', 'nomor' => '007/LAP-PUPUK/B/XI/2026', 'periode_label' => 'Bulan November 2026', 'dicetak_pada_fmt' => '27 November 2026'],
        'rincian' => array_map(fn($r, $i) => ['no' => $i + 1, 'tanggal_fmt' => $r['tanggal_fmt'], 'jenis_nama' => $r['jenis_nama'], 'jumlah_fmt' => $r['jumlah_fmt'], 'satuan' => $r['satuan'], 'lokasi_nama' => $r['lokasi_nama'], 'keperluan' => $r['keperluan'], 'petugas' => $r['petugas'], 'keterangan' => $r['keterangan']], $rows, array_keys($rows)),
        'rekap_tahunan' => ($_GET['jenis'] ?? '') === 'tahunan' ? ['jenis' => [['kode' => 'NPK', 'satuan' => 'kg'], ['kode' => 'H2O2', 'satuan' => 'liter']], 'baris' => array_map(fn($b) => ['bulan' => $b, 'nilai' => ['NPK' => '1.500,00', 'H2O2' => '120,00']], ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']), 'total' => ['NPK' => '18.000,00', 'H2O2' => '1.440,00']] : null,
        'rekap' => [['kode' => 'NPK', 'nama' => 'Pupuk NPK 16-16-16', 'satuan' => 'kg', 'stok_awal_fmt' => '924,75', 'masuk_fmt' => '2.000,00', 'keluar_fmt' => '1.684,25', 'sisa_akhir_fmt' => '1.240,50'], ['kode' => 'H2O2', 'nama' => 'Hidrogen Peroksida 50%', 'satuan' => 'liter', 'stok_awal_fmt' => '80,00', 'masuk_fmt' => '100,00', 'keluar_fmt' => '142,00', 'sisa_akhir_fmt' => '38,00']],
        'ttd' => ['kota' => 'Kota Contoh', 'tanggal_fmt' => '27 November 2026', 'dibuat' => ['label' => 'Dibuat oleh', 'jabatan' => 'Petugas Gudang', 'nama' => 'Budi Santoso', 'nip' => null], 'diketahui' => ['label' => 'Diketahui oleh', 'jabatan' => 'Kepala UPT', 'nama' => null, 'nip' => null]],
        'qr' => null,
    ]],
    '__global' => $global,
];
