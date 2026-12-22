<?php
$menu_utama = [];
$menu_kelola = [];
$label_singkat = ['stok' => 'Stok', 'kapal' => 'Kapal', 'laporan' => 'Laporan'];
$ikon_master = ['Jenis pupuk' => 'ti ti-plant-2', 'Satuan' => 'ti ti-ruler-2', 'Lokasi / blok' => 'ti ti-map-pin'];
foreach ($menu as $m) {
    if (in_array($m['key'], ['dashboard', 'harian', 'pengeluaran', 'stok', 'kapal', 'laporan'], true)) {
        $m['singkat'] = $label_singkat[$m['key']] ?? $m['label'];
        $menu_utama[$m['key']] = $m;
    } elseif (!empty($m['children'])) {
        foreach ($m['children'] as $c) {
            $menu_kelola[] = $c + ['icon' => $ikon_master[$c['label']] ?? $m['icon']];
        }
    } else {
        if ($m['key'] === 'stok-masuk') {
            $m['icon'] = 'ti ti-package-import';
        }
        $menu_kelola[] = $m;
    }
}
$aktif = fn(array $m): string => $m['active'] ? ' aria-current="page"' : '';
