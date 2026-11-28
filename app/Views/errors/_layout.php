<?php
/**
 * Kerangka halaman error berdiri sendiri (tanpa panel admin, baik saat login maupun belum).
 * Set sebelum include: $err = ['code'=>int, 'title'=>string, 'text'=>string, 'icon'=>string, 'action_url'=>?string, 'action_label'=>?string]
 * Opsional dari ErrorHandler: $message (pesan khusus, sudah aman untuk pengguna).
 */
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
          <a href="javascript:history.back()" class="btn"><i class="ti ti-arrow-left me-1" aria-hidden="true"></i>Kembali</a>
          <a href="<?= e($err['action_url'] ?? url('/dashboard')) ?>" class="btn btn-primary"><i class="ti ti-home me-1" aria-hidden="true"></i><?= e($err['action_label'] ?? 'Ke Dashboard') ?></a>
        </div>
      </div>
    </div>
  </div>
</div>
<?php $err_card = ob_get_clean(); ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= e((string) $err['code']) ?> · <?= e($err['title']) ?> · <?= e($err_app) ?></title>
  <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(asset('vendor/tabler/css/tabler.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('vendor/tabler-icons/tabler-icons.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<main class="lp-public">
  <div class="container"><?= $err_card ?><p class="text-center text-secondary small"><?= e($err_app) ?></p></div>
</main>
</body>
</html>
