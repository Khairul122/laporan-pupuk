<!doctype html>
<html lang="id">
<head>
<?php require __DIR__ . '/../partials/head.php'; ?>
  <title>Masuk - <?= e($app_name) ?></title>
</head>
<body>
<?= $content ?>
<script src="<?= e(asset('vendor/tabler/js/tabler.min.js')) ?>" defer></script>
<script src="<?= e(asset('vendor/motion/motion.js')) ?>" defer></script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/gerak.js')) ?>" defer></script>
</body>
</html>
