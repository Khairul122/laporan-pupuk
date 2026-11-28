<?php
/** Navbar atas (desktop). Butuh $auth_user, $stok_alert_count, $csrf_field, $hide_menu. */
?>
<header class="navbar navbar-expand-md d-none d-lg-flex d-print-none lp-topbar">
  <div class="container-xl">
    <div class="navbar-nav flex-row order-md-last align-items-center">
      <?php if (!$hide_menu): ?>
      <div class="nav-item me-2">
        <a href="<?= e(url('/stok')) ?>" class="nav-link px-2 position-relative"
           aria-label="<?= (int) $stok_alert_count > 0 ? e((int) $stok_alert_count . ' jenis pupuk di bawah stok minimum') : 'Stok aman' ?>"
           title="Peringatan stok minimum">
          <i class="ti ti-bell<?= (int) $stok_alert_count > 0 ? '-ringing' : '' ?> fs-2" aria-hidden="true"></i>
          <?php if ((int) $stok_alert_count > 0): ?>
            <span class="badge bg-red text-red-fg badge-pill position-absolute top-0 end-0"><?= (int) $stok_alert_count ?></span>
          <?php endif; ?>
        </a>
      </div>
      <?php endif; ?>
      <?php $dropdown_id = 'user-menu-desktop'; require __DIR__ . '/user-menu.php'; ?>
    </div>
    <div class="collapse navbar-collapse">
      <div class="text-secondary small">
        <i class="ti ti-calendar me-1" aria-hidden="true"></i><span data-today></span>
      </div>
    </div>
  </div>
</header>
<script>
  (function(){var el=document.currentScript.previousElementSibling.querySelector('[data-today]');if(el){el.textContent=new Intl.DateTimeFormat('id-ID',{weekday:'long',day:'numeric',month:'long',year:'numeric',timeZone:'Asia/Jakarta'}).format(new Date());}})();
</script>
