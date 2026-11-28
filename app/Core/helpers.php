<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;

/**
 * Escape HTML output untuk keamanan XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Bangun URL absolut atau relatif terhadap base path aplikasi.
 */
function url(string $path = ''): string
{
    $path = '/' . ltrim($path, '/');
    if ($path === '/') {
        $path = '';
    }

    // Deteksi base path dari subfolder jika dijalankan di localhost/laporan-pupuk
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptDir !== '/' && $scriptDir !== '.' && $scriptDir !== '') {
        // Jika scriptDir mengandung /public di akhir, potong
        if (str_ends_with($scriptDir, '/public')) {
            $scriptDir = substr($scriptDir, 0, -7);
        }
        return rtrim($scriptDir, '/') . $path ?: '/';
    }

    return $path ?: '/';
}

/**
 * Bangun URL untuk aset statis (CSS, JS, Gambar).
 */
function asset(string $path): string
{
    return url('/assets/' . ltrim($path, '/'));
}

/**
 * Ambil nilai input lama dari session flash.
 */
function old(string $key, mixed $default = ''): mixed
{
    $oldInput = Session::getFlash('old', []);
    return $oldInput[$key] ?? $default;
}

/**
 * Format angka desimal Indonesia (1.250,50 atau 1.250).
 */
function format_angka(string|float|int|null $angka, int $decimals = 2): string
{
    if ($angka === null || $angka === '') {
        return '0';
    }
    $num = (float) $angka;
    return number_format($num, $decimals, ',', '.');
}

/**
 * Format tanggal Indonesia (mis. 27 November 2026 atau 27 Nov 2026).
 */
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

/**
 * Konversi angka bulan (1-12) ke angka romawi.
 */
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

/**
 * Format angka Ton khusus cetakan laporan Daily Stock (SPEC-V2 §6).
 * Mode:
 * - '2dec'   : 2 angka desimal (1.234,50), 0.00 -> $zeroDisplay ('-')
 * - '1_or_2' : 1 desimal bila perseratusan 0 (60,0), else 2 desimal (47,12), 0.00 -> '-'
 * - 'party'  : 0 desimal bila bulat (4.200), else 2 desimal, 0.00 -> '-'
 * - 'int'    : bilangan bulat ribuan (101), 0 -> '-'
 */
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

/**
 * Nama hari bahasa Indonesia dari tanggal Y-m-d.
 */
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

/**
 * Format tanggal Indonesia uppercase penuh (mis. 24 NOVEMBER 2026).
 */
function tanggal_indo_upper(?string $tanggal): string
{
    if (!$tanggal) {
        return '-';
    }
    return strtoupper(tanggal_indo($tanggal, false));
}

/**
 * Label shift yang ramah dibaca.
 */
function shift_label(string $shift, bool $uppercase = false): string
{
    $label = strtoupper($shift) === 'NIGHT' ? 'Night Shift' : 'Day Shift';
    return $uppercase ? strtoupper($label) : $label;
}
