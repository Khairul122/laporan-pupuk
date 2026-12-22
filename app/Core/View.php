<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class View
{
    public static function render(string $viewPath, array $data = [], ?string $layout = 'app'): string
    {
        $viewFile = BASE_PATH . '/app/Views/' . str_replace('.', '/', $viewPath) . '.php';
        if (!file_exists($viewFile)) {
            throw new RuntimeException("View [$viewPath] tidak ditemukan di $viewFile");
        }

        if ($layout === 'app') {
            $data = self::enrichGlobalAppData($data);
        } elseif ($layout === 'auth') {
            $data = self::enrichGlobalAuthData($data);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        include $viewFile;
        $content = ob_get_clean();

        if ($layout !== null) {
            $layoutFile = BASE_PATH . '/app/Views/layouts/' . $layout . '.php';
            if (!file_exists($layoutFile)) {
                return $content;
            }

            ob_start();
            include $layoutFile;
            return ob_get_clean();
        }

        return $content;
    }

    public static function partial(string $partialPath, array $data = []): string
    {
        $file = BASE_PATH . '/app/Views/partials/' . str_replace('.', '/', $partialPath) . '.php';
        if (!file_exists($file)) {
            $file = BASE_PATH . '/app/Views/' . str_replace('.', '/', $partialPath) . '.php';
        }
        if (!file_exists($file)) {
            return "<!-- Partial [$partialPath] belum tersedia -->";
        }

        extract($data, EXTR_SKIP);
        ob_start();
        include $file;
        return ob_get_clean();
    }

    private static function enrichGlobalAppData(array $data): array
    {
        $config = require BASE_PATH . '/config/app.php';
        $user = Auth::user();

        $stokAlertCount = 0;
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->query("SELECT COUNT(*) FROM v_stok_pupuk WHERE is_active = 1 AND stok_minimum > 0 AND sisa <= stok_minimum");
            $stokAlertCount = (int) $stmt->fetchColumn();
        } catch (\Throwable) {
        }

        $role = $user['role'] ?? 'karyawan';
        $currentPath = (new Request())->path();

        $menu = [];
        $menu[] = [
            'key'    => 'dashboard',
            'label'  => 'Dashboard',
            'icon'   => 'ti ti-gauge',
            'url'    => url('/dashboard'),
            'active' => $currentPath === '/dashboard' || $currentPath === '/',
        ];

        $menu[] = [
            'key'    => 'harian',
            'label'  => 'Input harian',
            'icon'   => 'ti ti-table-plus',
            'url'    => url('/pengeluaran/harian'),
            'active' => $currentPath === '/pengeluaran/harian',
        ];

        $menu[] = [
            'key'    => 'pengeluaran',
            'label'  => 'Pengeluaran',
            'icon'   => 'ti ti-arrow-up-right',
            'url'    => url('/pengeluaran'),
            'active' => str_starts_with($currentPath, '/pengeluaran') && $currentPath !== '/pengeluaran/harian',
        ];

        $menu[] = [
            'key'    => 'stok',
            'label'  => 'Sisa stok',
            'icon'   => 'ti ti-package',
            'url'    => url('/stok'),
            'active' => $currentPath === '/stok' || str_starts_with($currentPath, '/stok/kartu'),
        ];

        $menu[] = [
            'key'    => 'kapal',
            'label'  => 'Loading kapal',
            'icon'   => 'ti ti-ship',
            'url'    => url('/kapal'),
            'active' => str_starts_with($currentPath, '/kapal'),
        ];

        if ($role === 'admin') {
            $menu[] = [
                'key'    => 'stok-masuk',
                'label'  => 'Stok masuk',
                'icon'   => 'ti ti-arrow-down-left',
                'url'    => url('/stok-masuk'),
                'active' => str_starts_with($currentPath, '/stok-masuk'),
            ];

            $menu[] = [
                'key'    => 'akumulasi',
                'label'  => 'Akumulasi awal',
                'icon'   => 'ti ti-calendar-stats',
                'url'    => url('/akumulasi'),
                'active' => str_starts_with($currentPath, '/akumulasi'),
            ];

            $menu[] = [
                'key'    => 'laporan',
                'label'  => 'Laporan',
                'icon'   => 'ti ti-file-analytics',
                'url'    => url('/laporan'),
                'active' => str_starts_with($currentPath, '/laporan'),
            ];

            $isMasterActive = str_starts_with($currentPath, '/master/');
            $menu[] = [
                'key'      => 'master',
                'label'    => 'Master data',
                'icon'     => 'ti ti-database',
                'url'      => url('/master/jenis-pupuk'),
                'active'   => $isMasterActive,
                'children' => [
                    [
                        'label'  => 'Jenis pupuk',
                        'url'    => url('/master/jenis-pupuk'),
                        'active' => str_starts_with($currentPath, '/master/jenis-pupuk'),
                    ],
                    [
                        'label'  => 'Satuan',
                        'url'    => url('/master/satuan'),
                        'active' => str_starts_with($currentPath, '/master/satuan'),
                    ],
                    [
                        'label'  => 'Lokasi / blok',
                        'url'    => url('/master/lokasi'),
                        'active' => str_starts_with($currentPath, '/master/lokasi'),
                    ],
                ],
            ];

            $menu[] = [
                'key'    => 'users',
                'label'  => 'Pengguna',
                'icon'   => 'ti ti-users',
                'url'    => url('/users'),
                'active' => str_starts_with($currentPath, '/users'),
            ];

            $menu[] = [
                'key'    => 'pengaturan',
                'label'  => 'Kop dan laporan',
                'icon'   => 'ti ti-settings',
                'url'    => url('/pengaturan'),
                'active' => str_starts_with($currentPath, '/pengaturan'),
            ];

            $menu[] = [
                'key'    => 'log',
                'label'  => 'Log aktivitas',
                'icon'   => 'ti ti-history',
                'url'    => url('/log-aktivitas'),
                'active' => str_starts_with($currentPath, '/log-aktivitas'),
            ];
        } else {
            $menu[] = [
                'key'    => 'laporan',
                'label'  => 'Laporan harian',
                'icon'   => 'ti ti-file-analytics',
                'url'    => url('/laporan'),
                'active' => str_starts_with($currentPath, '/laporan'),
            ];
        }

        $flashes = Session::getAllFlashes();
        $flash = [
            'success' => $flashes['success'] ?? null,
            'error'   => $flashes['error'] ?? null,
            'warning' => $flashes['warning'] ?? null,
        ];
        $errors = Session::getFlash('errors', []);

        return array_merge([
            'app_name'         => $config['app']['name'] ?? 'Laporan Pupuk',
            'page_title'       => 'Beranda',
            'breadcrumbs'      => [],
            'auth_user'        => $user,
            'menu'             => $menu,
            'flash'            => array_filter($flash),
            'errors'           => is_array($errors) ? $errors : [],
            'csrf_field'       => Csrf::field(),
            'stok_alert_count' => $stokAlertCount,
        ], $data);
    }

    private static function enrichGlobalAuthData(array $data): array
    {
        $config = require BASE_PATH . '/config/app.php';
        $flashes = Session::getAllFlashes();

        return array_merge([
            'app_name'   => $config['app']['name'] ?? 'Laporan Pupuk',
            'flash'      => array_filter([
                'success' => $flashes['success'] ?? null,
                'error'   => $flashes['error'] ?? null,
                'warning' => $flashes['warning'] ?? null,
            ]),
            'errors'     => Session::getFlash('errors', []),
            'csrf_field' => Csrf::field(),
        ], $data);
    }
}
