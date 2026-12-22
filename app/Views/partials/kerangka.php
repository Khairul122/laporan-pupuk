<?php
$sk = fn(string $lebar, string $kelas = ''): string => '<span class="sk ' . $kelas . '" style="width:' . $lebar . '"></span>';
$sk_judul = '<div class="lp-page-header">' . $sk('9rem', 'sk-judul') . $sk('15rem') . '</div>';
$sk_angka = '<div class="lp-tile">' . $sk('70%') . $sk('50%', 'sk-angka') . $sk('60%') . '</div>';
$sk_kolom = '<div>' . $sk('40%') . $sk('100%', 'sk-kolom') . '</div>';
$sk_baris = str_repeat('<div class="sk-baris">' . $sk('70%') . $sk('55%') . $sk('80%') . $sk('60%') . $sk('45%') . '</div>', 8);
$sk_tabel = '<div class="card"><div class="sk-baris sk-kepala">' . str_repeat($sk('50%'), 5) . '</div>' . $sk_baris . '</div>';
$sk_saring = '<div class="card mb-3"><div class="card-body sk-kisi">' . str_repeat($sk_kolom, 4) . '</div></div>';
$sk_stok = '<div class="card h-100"><div class="card-body">' . $sk('50%') . $sk('65%', 'sk-angka') . $sk('100%', 'sk-kolom') . '<div class="sk-kisi">' . str_repeat('<div>' . $sk('60%') . $sk('80%') . '</div>', 4) . '</div></div></div>';
$kerangka = [
    'dashboard' => $sk_judul . '<div class="row row-cards mb-3">' . str_repeat('<div class="col-6 col-xl-3">' . $sk_angka . '</div>', 4) . '</div><div class="row row-cards"><div class="col-12 col-xl-8 order-2 order-xl-1"><div class="card h-100"><div class="card-body">' . $sk('10rem') . $sk('100%', 'sk-grafik') . '</div></div></div><div class="col-12 col-xl-4 order-1 order-xl-2">' . $sk_stok . '</div></div>',
    'daftar'    => $sk_judul . $sk_saring . $sk_tabel,
    'tabel'     => $sk_tabel,
    'stok'      => $sk_judul . '<div class="row row-cards">' . str_repeat('<div class="col-12 col-lg-6">' . $sk_stok . '</div>', 2) . '</div>',
    'formulir'  => $sk_judul . '<div class="card"><div class="card-body"><div class="sk-kisi sk-kisi-2">' . str_repeat($sk_kolom, 8) . '</div></div><div class="card-footer d-flex justify-content-end">' . $sk('8rem', 'sk-kolom') . '</div></div>',
];
foreach ($kerangka as $nama => $isi): ?>
<template id="kerangka-<?= $nama ?>"><div class="lp-kerangka"><span class="visually-hidden" role="status">Memuat halaman</span><div aria-hidden="true"><?= $isi ?></div></div></template>
<?php endforeach; ?>
