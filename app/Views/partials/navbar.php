<header class="lp-topbar d-print-none">
  <a href="<?= e(url('/dashboard')) ?>" class="lp-pill lp-brand text-decoration-none">
    <img src="<?= e(asset('img/logo-pim.jpg')) ?>" alt="" class="lp-brand-logo">
    <span>Laporan Pupuk</span>
  </a>
  <div class="d-flex align-items-center gap-2">
    <?php if (!$hide_menu): ?>
      <div class="lp-pill">
        <button type="button" class="lp-ikon d-none d-lg-grid" data-ganti-tema aria-label="Ganti mode terang atau gelap" title="Ganti mode terang atau gelap"><i class="ti ti-moon" aria-hidden="true"></i></button>
        <button type="button" class="lp-ikon" data-bs-toggle="modal" data-bs-target="#modal-cari" aria-label="Cari menu atau data" title="Cari (Ctrl+K)"><i class="ti ti-search" aria-hidden="true"></i></button>
        <a href="<?= e(url('/stok')) ?>" class="lp-ikon" title="Peringatan stok"
           aria-label="<?= (int) $stok_alert_count > 0 ? e((int) $stok_alert_count . ' jenis pupuk di bawah stok minimum') : 'Stok aman' ?>">
          <i class="ti ti-bell" aria-hidden="true"></i>
          <?php if ((int) $stok_alert_count > 0): ?><span class="lp-ikon-tanda" aria-hidden="true"><?= (int) $stok_alert_count ?></span><?php endif; ?>
        </a>
      </div>
    <?php endif; ?>
    <?php require __DIR__ . '/user-menu.php'; ?>
  </div>
</header>
