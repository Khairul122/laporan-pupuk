<?php
/** Sidebar dari $menu (sudah difilter per role oleh backend). */
?>
<aside class="navbar navbar-vertical navbar-expand-lg lp-sidebar" data-bs-theme="light" aria-label="Navigasi utama">
  <div class="container-fluid">
    <?php if (!$hide_menu): ?>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu"
            aria-controls="sidebar-menu" aria-expanded="false" aria-label="Buka menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <?php endif; ?>
    <div class="navbar-brand me-auto me-lg-0">
      <a href="<?= e(url('/dashboard')) ?>" class="lp-brand">
        <span class="lp-brand-mark" aria-hidden="true"><i class="ti ti-plant-2"></i></span>
        <span class="lp-brand-text"><strong>Laporan Pupuk</strong><small>NPK &amp; H<sub>2</sub>O<sub>2</sub></small></span>
      </a>
    </div>
    <div class="navbar-nav flex-row d-lg-none">
      <?php $dropdown_id = 'user-menu-mobile'; require __DIR__ . '/user-menu.php'; ?>
    </div>
    <?php if (!$hide_menu): ?>
    <div class="collapse navbar-collapse" id="sidebar-menu">
      <ul class="navbar-nav pt-lg-3">
        <?php foreach ($menu as $m): ?>
          <?php if (!empty($m['children'])): ?>
            <li class="nav-item dropdown<?= $m['active'] ? ' active' : '' ?>">
              <a class="nav-link dropdown-toggle<?= $m['active'] ? ' show' : '' ?>" href="#menu-<?= e($m['key']) ?>"
                 data-bs-toggle="dropdown" data-bs-auto-close="false" role="button"
                 aria-expanded="<?= $m['active'] ? 'true' : 'false' ?>">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="<?= e($m['icon']) ?>" aria-hidden="true"></i></span>
                <span class="nav-link-title"><?= e($m['label']) ?></span>
              </a>
              <div class="dropdown-menu<?= $m['active'] ? ' show' : '' ?>" id="menu-<?= e($m['key']) ?>">
                <?php foreach ($m['children'] as $c): ?>
                  <a class="dropdown-item<?= $c['active'] ? ' active' : '' ?>" href="<?= e($c['url']) ?>"<?= $c['active'] ? ' aria-current="page"' : '' ?>><?= e($c['label']) ?></a>
                <?php endforeach; ?>
              </div>
            </li>
          <?php else: ?>
            <li class="nav-item<?= $m['active'] ? ' active' : '' ?>">
              <a class="nav-link" href="<?= e($m['url']) ?>"<?= $m['active'] ? ' aria-current="page"' : '' ?>>
                <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="<?= e($m['icon']) ?>" aria-hidden="true"></i></span>
                <span class="nav-link-title"><?= e($m['label']) ?></span>
              </a>
            </li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
  </div>
</aside>
