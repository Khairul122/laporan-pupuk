<?php
/**
 * Baris aksi di bawah header halaman.
 * Set sebelum include: $toolbar = ['text'=>?string, 'buttons'=>array<array{url:string,label:string,icon:string,class?:string}>]
 */
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <?php if (!empty($toolbar['text'])): ?><p class="text-secondary m-0 me-auto"><?= e($toolbar['text']) ?></p><?php else: ?><span class="me-auto"></span><?php endif; ?>
  <?php foreach ($toolbar['buttons'] ?? [] as $tb): ?>
    <a href="<?= e($tb['url']) ?>" class="btn <?= e($tb['class'] ?? 'btn-primary') ?>"><i class="<?= e($tb['icon']) ?> me-1" aria-hidden="true"></i><?= e($tb['label']) ?></a>
  <?php endforeach; ?>
</div>
