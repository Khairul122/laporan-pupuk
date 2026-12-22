<?php
$hide_menu = !empty($wajib_ganti);
require __DIR__ . '/../partials/menu-data.php';
?>
<!doctype html>
<html lang="id">
<head>
<?php require __DIR__ . '/../partials/head.php'; ?>
  <title><?= e($page_title) ?> - <?= e($app_name) ?></title>
</head>
<body>
<a class="skip-link" href="#konten">Lewati ke konten</a>
<div class="lp-shell">
  <?php require __DIR__ . '/../partials/navbar.php'; ?>
  <div class="lp-body">
    <?php require __DIR__ . '/../partials/sidebar.php'; ?>
    <main id="konten" class="lp-main" tabindex="-1">
      <?php require __DIR__ . '/../partials/page-header.php'; ?>
      <?php require __DIR__ . '/../partials/flash.php'; ?>
      <?= $content ?>
      <footer class="lp-footer d-print-none">&copy; <?= e(date('Y')) ?> <?= e($app_name) ?></footer>
    </main>
  </div>
</div>
<?php if (!$hide_menu) { require __DIR__ . '/../partials/menu-mobile.php'; require __DIR__ . '/../partials/cari-cepat.php'; } ?>
<?php require __DIR__ . '/../partials/confirm-delete.php'; ?>
<?php if (\App\Core\Session::getFlash('baru_masuk')) { require __DIR__ . '/../partials/dialog-masuk.php'; } ?>
<?php if (!$hide_menu) { require __DIR__ . '/../partials/kerangka.php'; } ?>
<script src="<?= e(asset('vendor/tabler/js/tabler.min.js')) ?>" defer></script>
<?php if (str_contains((string) $content, 'data-chart=')): ?>
<script src="<?= e(asset('vendor/tabler/libs/apexcharts/dist/apexcharts.min.js')) ?>" defer></script>
<script src="<?= e(asset('js/charts.js')) ?>" defer></script>
<?php endif; ?>
<script src="<?= e(asset('vendor/motion/motion.js')) ?>" defer></script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/kerangka.js')) ?>" defer></script>
<script src="<?= e(asset('js/gerak.js')) ?>" defer></script>
</body>
</html>
