<?php
/**
 * Dokumen PDF (kontrak §3.9) — dirender tanpa layout oleh PdfService lalu ke mPDF.
 * Footer "Halaman x dari y" diset PdfService (SetHTMLFooter), bukan di sini. Tanpa QR (keputusan user).
 */
?>
<html>
<head>
  <meta charset="utf-8">
  <title><?= e($laporan['nomor']) ?></title>
  <?php require __DIR__ . '/style.css.php'; ?>
</head>
<body class="<?= $laporan['jenis'] === 'tahunan' ? 'tahunan' : '' ?>">
  <?php require __DIR__ . '/_kop.php'; ?>

  <div class="judul"><?= e($laporan['judul']) ?></div>
  <div class="nomor">Nomor: <?= e($laporan['nomor']) ?></div>
  <div class="periode"><?= e($laporan['periode_label']) ?></div>

  <?php if ($laporan['jenis'] === 'tahunan' && !empty($rekap_tahunan)): ?>
    <?php require __DIR__ . '/_rekap-tahunan.php'; ?>
  <?php else: ?>
    <?php require __DIR__ . '/_rincian.php'; ?>
  <?php endif; ?>

  <?php require __DIR__ . '/_rekap.php'; ?>

  <?php require __DIR__ . '/_ttd.php'; ?>
</body>
</html>
