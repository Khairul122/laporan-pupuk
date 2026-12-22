<?php
$err_app = $app_name ?? 'Laporan Pupuk NPK & H2O2';
$err_text = (isset($message) && is_string($message) && $message !== '') ? $message : $err['text'];
ob_start(); ?>
<div class="row justify-content-center">
  <div class="col-12" style="max-width:540px">
    <div class="card card-md text-center my-3">
      <div class="card-body py-5">
        <div class="lp-empty-icon" aria-hidden="true"><i class="<?= e($err['icon']) ?>"></i></div>
        <div class="lp-error-code" aria-hidden="true"><?= e((string) $err['code']) ?></div>
        <h1 class="h2 mt-2"><?= e($err['title']) ?></h1>
        <p class="text-secondary"><?= e($err_text) ?></p>
        <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
          <a href="javascript:history.back()" class="btn">Kembali</a>
          <a href="<?= e($err['action_url'] ?? url('/dashboard')) ?>" class="btn btn-primary"><?= e($err['action_label'] ?? 'Ke dashboard') ?></a>
        </div>
      </div>
    </div>
  </div>
</div>
<?php $err_card = ob_get_clean(); ?>
<!doctype html>
<html lang="id">
<head>
<?php require __DIR__ . '/../partials/head.php'; ?>
  <meta name="robots" content="noindex">
  <title><?= e((string) $err['code']) ?> - <?= e($err['title']) ?> - <?= e($err_app) ?></title>
</head>
<body>
<main class="lp-public">
  <div class="container"><?= $err_card ?><p class="text-center text-secondary small"><?= e($err_app) ?></p></div>
</main>
</body>
</html>
