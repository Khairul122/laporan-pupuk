<?php
/**
 * Template PDF Daily Stock v2 — A4 Portrait 1 halaman identik docs/format-laporan-contoh.pdf.
 * Kontrak §3.7: $kop, $npk_blok, $h2o2_blok, $rincian_kegiatan, $loading_kapal, $sertakan_ttd, $ttd, $laporan.
 */
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title><?= e($kop['judul_1']) ?> - <?= e($kop['subjudul_shift']) ?></title>
  <?php require __DIR__ . '/daily-style.css.php'; ?>
</head>
<body>
  <?php require __DIR__ . '/_daily-kop.php'; ?>
  <?php require __DIR__ . '/_daily-tabel-produk.php'; ?>
  <?php require __DIR__ . '/_daily-rincian.php'; ?>
  <?php require __DIR__ . '/_daily-kapal.php'; ?>
  <?php if (!empty($sertakan_ttd) && !empty($ttd)): ?>
    <div style="margin-top:6pt;">
      <?php require __DIR__ . '/_ttd.php'; ?>
    </div>
  <?php endif; ?>
</body>
</html>
