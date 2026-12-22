<nav class="lp-bawah d-print-none" aria-label="Menu bawah">
  <?php foreach (['dashboard' => 'Beranda', 'harian' => 'Input', 'pengeluaran' => 'Keluar', 'stok' => 'Stok'] as $k => $label): ?>
    <a href="<?= e($menu_utama[$k]['url']) ?>"<?= $aktif($menu_utama[$k]) ?>><i class="<?= e($menu_utama[$k]['icon']) ?>" aria-hidden="true"></i><?= e($label) ?></a>
  <?php endforeach; ?>
  <button type="button" data-bs-toggle="offcanvas" data-bs-target="#lembar-menu" aria-controls="lembar-menu"><i class="ti ti-layout-grid" aria-hidden="true"></i>Menu</button>
</nav>
<div class="offcanvas offcanvas-bottom lp-lembar" id="lembar-menu" tabindex="-1" aria-labelledby="lembar-menu-judul">
  <div class="offcanvas-header">
    <h2 class="offcanvas-title h3" id="lembar-menu-judul">Semua menu</h2>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
  </div>
  <div class="offcanvas-body pt-0">
    <div class="lp-lembar-grid">
      <?php foreach ([...array_values($menu_utama), ...$menu_kelola] as $m): ?>
        <a href="<?= e($m['url']) ?>"<?= $aktif($m) ?>><i class="<?= e($m['icon']) ?>" aria-hidden="true"></i><?= e($m['label']) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</div>
