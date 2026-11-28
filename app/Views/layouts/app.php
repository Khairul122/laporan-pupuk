<?php
/**
 * Layout utama (sidebar + navbar).
 * Variabel: kontrak TASKS.md §3.0 + $content (HTML view yang sudah dirender, tanpa e()).
 * Opsional: $wajib_ganti (profil/password) → menu disembunyikan.
 */
$hide_menu = !empty($wajib_ganti);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#0a0a0a">
  <title><?= e($page_title) ?> · <?= e($app_name) ?></title>
  <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(asset('vendor/tabler/css/tabler.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('vendor/tabler/css/tabler-vendors.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('vendor/tabler-icons/tabler-icons.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<a class="skip-link" href="#konten">Lewati ke konten</a>
<div class="page">
  <?php require __DIR__ . '/../partials/sidebar.php'; ?>
  <div class="page-wrapper">
    <?php require __DIR__ . '/../partials/navbar.php'; ?>
    <main id="konten" class="page-body mt-0" tabindex="-1">
      <div class="container-xl">
        <?php require __DIR__ . '/../partials/page-header.php'; ?>
        <?php require __DIR__ . '/../partials/flash.php'; ?>
        <?= $content ?>
      </div>
    </main>
    <footer class="footer footer-transparent d-print-none lp-footer">
      <div class="container-xl text-center text-lg-start">
        &copy; <?= e(date('Y')) ?> <?= e($app_name) ?>
      </div>
    </footer>
  </div>
</div>
<?php require __DIR__ . '/../partials/confirm-delete.php'; ?>
<script src="<?= e(asset('vendor/tabler/js/tabler.min.js')) ?>" defer></script>
<script src="<?= e(asset('vendor/tabler/libs/apexcharts/dist/apexcharts.min.js')) ?>" defer></script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/charts.js')) ?>" defer></script>
</body>
</html>
