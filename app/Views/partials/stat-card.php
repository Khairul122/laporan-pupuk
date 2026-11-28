<?php
/**
 * Kartu statistik: kotak ikon pastel di atas, label, lalu angka besar.
 * Set sebelum include: $stat = ['label'=>string, 'value'=>string|int, 'icon'=>'ti ti-…', 'rgb'=>'105, 108, 255', 'hint'=>?string]
 */
?>
<div class="card lp-stat card-hover h-100" style="--stat-rgb: <?= e($stat['rgb'] ?? '105, 108, 255') ?>">
  <div class="card-body">
    <span class="lp-stat-icon mb-3" aria-hidden="true"><i class="<?= e($stat['icon']) ?>"></i></span>
    <div class="lp-stat-label"><?= e($stat['label']) ?></div>
    <div class="lp-stat-value mt-1"><?= e((string) $stat['value']) ?></div>
    <?php if (!empty($stat['hint'])): ?><div class="small text-secondary mt-1"><?= e($stat['hint']) ?></div><?php endif; ?>
  </div>
</div>
