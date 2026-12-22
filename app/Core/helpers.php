<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;

function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $path = '/' . ltrim($path, '/');
    if ($path === '/') {
        $path = '';
    }

    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptDir !== '/' && $scriptDir !== '.' && $scriptDir !== '') {
        if (str_ends_with($scriptDir, '/public')) {
            $scriptDir = substr($scriptDir, 0, -7);
        }
        return rtrim($scriptDir, '/') . $path ?: '/';
    }

    return $path ?: '/';
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    $versi = @filemtime(BASE_PATH . '/public/assets/' . $path);
    return url('/assets/' . $path) . ($versi ? '?v=' . $versi : '');
}

function old(string $key, mixed $default = ''): mixed
{
    $oldInput = Session::getFlash('old', []);
    return $oldInput[$key] ?? $default;
}

function format_angka(string|float|int|null $angka, int $decimals = 2): string
{
    if ($angka === null || $angka === '') {
        return '0';
    }
    $num = (float) $angka;
    return number_format($num, $decimals, ',', '.');
}

function baris_baru(int $id): string
{
    return in_array($id, (array) \App\Core\Session::getFlash('sorot', []), true) ? ' class="lp-baru"' : '';
}

function tanggal_indo(?string $tanggal, bool $shortMonth = false): string
{
    if (!$tanggal) {
        return '-';
    }

    $time = strtotime($tanggal);
    if ($time === false) {
        return (string) $tanggal;
    }

    $bulanPanjang = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    $bulanPendek = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'
    ];

    $d = date('j', $time);
    $m = (int) date('n', $time);
    $y = date('Y', $time);

    $namaBulan = $shortMonth ? ($bulanPendek[$m] ?? '') : ($bulanPanjang[$m] ?? '');

    return "$d $namaBulan $y";
}

function bulan_romawi(int|string $bulan): string
{
    $romawi = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
        7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
    ];
    return $romawi[(int) $bulan] ?? 'I';
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return Csrf::field();
}

function format_ton_laporan(string|float|int|null $angka, string $mode = '2dec', string $zeroDisplay = '-'): string
{
    if ($angka === null || $angka === '') {
        return $zeroDisplay;
    }

    $num = (float) $angka;

    if ($mode === 'int') {
        $intVal = (int) round($num);
        if ($intVal === 0) {
            return $zeroDisplay;
        }
        return number_format($intVal, 0, ',', '.');
    }

    if (abs($num) < 0.005) {
        return $zeroDisplay;
    }

    if ($mode === '1_or_2') {
        $cents = (int) round(abs($num) * 100);
        $dec = ($cents % 10 === 0) ? 1 : 2;
        return number_format($num, $dec, ',', '.');
    }

    if ($mode === 'party') {
        $cents = (int) round(abs($num) * 100);
        $dec = ($cents % 100 === 0) ? 0 : 2;
        return number_format($num, $dec, ',', '.');
    }

    return number_format($num, 2, ',', '.');
}

function hari_indo(?string $tanggal, bool $uppercase = false): string
{
    if (!$tanggal) {
        return '-';
    }
    $time = strtotime($tanggal);
    if ($time === false) {
        return '-';
    }
    $hari = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];
    $nama = $hari[(int) date('w', $time)] ?? '-';
    return $uppercase ? strtoupper($nama) : $nama;
}

function tanggal_indo_upper(?string $tanggal): string
{
    if (!$tanggal) {
        return '-';
    }
    return strtoupper(tanggal_indo($tanggal, false));
}

function shift_label(string $shift, bool $uppercase = false): string
{
    $label = strtoupper($shift) === 'NIGHT' ? 'Swing Shift' : 'Day Shift';
    return $uppercase ? strtoupper($label) : $label;
}
