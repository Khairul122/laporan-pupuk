<?php
/**
 * Keadaan kosong.
 * Set sebelum include: $empty = ['icon'=>'ti ti-…', 'title'=>string, 'text'=>?string, 'action_url'=>?string, 'action_label'=>?string]
 */
?>
<div class="lp-empty">
  <div class="lp-empty-icon" aria-hidden="true"><i class="<?= e($empty['icon'] ?? 'ti ti-database-off') ?>"></i></div>
  <p class="h3 mb-1"><?= e($empty['title'] ?? 'Belum ada data') ?></p>
  <?php if (!empty($empty['text'])): ?><p class="text-secondary mb-3"><?= e($empty['text']) ?></p><?php endif; ?>
  <?php if (!empty($empty['action_url'])): ?>
    <a href="<?= e($empty['action_url']) ?>" class="btn btn-primary"><i class="ti ti-plus me-1" aria-hidden="true"></i><?= e($empty['action_label'] ?? 'Tambah') ?></a>
  <?php endif; ?>
</div>
