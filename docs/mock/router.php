<?php
/**
 * UI-04 — pratinjau view tanpa backend.
 * Jalankan dari root proyek:
 *   php -S 127.0.0.1:8091 -t public docs/mock/router.php
 * Buka http://127.0.0.1:8091/dashboard  (tambahkan ?role=karyawan, ?kosong=1, ?error=1, dst.)
 * Daftar halaman: http://127.0.0.1:8091/_mock
 * Helper di bawah meniru app/Core/helpers.php secukupnya; tidak dipakai di produksi.
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file(__DIR__ . '/../../public' . $path)) {
    return false; // aset statis
}

function e(?string $v): string { return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return '/' . ltrim($p, '/'); }
function asset(string $p): string { return url('/assets/' . ltrim($p, '/')); }
function old(string $k, mixed $d = ''): mixed { return $d; }

$GLOBALS['mock_path'] = $path === '/' ? '/dashboard' : $path;
if (preg_match('#^/api/stok/(\d+)$#', $path, $m)) {
    header('Content-Type: application/json');
    $d = [1 => ['satuan' => 'kg', 'sisa' => '1240.50', 'sisa_fmt' => '1.240,50', 'status' => 'aman'], 2 => ['satuan' => 'liter', 'sisa' => '38.00', 'sisa_fmt' => '38,00', 'status' => 'menipis']][(int) $m[1]] ?? null;
    if (!$d) { http_response_code(404); echo '{}'; return true; }
    echo json_encode(['jenis_pupuk_id' => (int) $m[1]] + $d);
    return true;
}

$pages = require __DIR__ . '/data.php';
$global = $pages['__global'];
unset($pages['__global']);

if ($path === '/_mock') {
    echo '<!doctype html><meta charset=utf-8><title>Mock</title><body style="font-family:system-ui;padding:2rem"><h1>Pratinjau view (data contoh)</h1><ul>';
    foreach (array_keys($pages) as $p) echo '<li><a href="' . e($p) . '">' . e($p) . '</a> · <a href="' . e($p) . '?role=karyawan">karyawan</a> · <a href="' . e($p) . '?kosong=1">kosong</a></li>';
    echo '</ul>';
    return true;
}

$key = $GLOBALS['mock_path'];
if (!isset($pages[$key])) { http_response_code(404); $key = '/error/404'; }
[$view, $layout, $data] = $pages[$key];
if ($layout === 'app') $data = array_merge($global, $data);

(function () use ($view, $layout, $data) {
    extract($data, EXTR_SKIP);
    ob_start();
    include __DIR__ . '/../../app/Views/' . $view . '.php';
    $content = ob_get_clean();
    if ($layout === null) { echo $content; return; }
    include __DIR__ . '/../../app/Views/layouts/' . $layout . '.php';
})();
return true;
