<?php
/**
 * Header halaman bergradien dari $page_title + $breadcrumbs (kontrak §3.0).
 * Tombol aksi halaman dicetak oleh view masing-masing (partial toolbar), bukan di sini.
 */
?>
<div class="lp-page-header d-print-none">
  <div class="row g-2 align-items-center">
    <div class="col">
      <?php if (!empty($breadcrumbs)): ?>
        <nav aria-label="Breadcrumb">
          <ol class="breadcrumb breadcrumb-arrows">
            <?php foreach ($breadcrumbs as $i => $b): $last = $i === array_key_last($breadcrumbs); ?>
              <li class="breadcrumb-item<?= $last ? ' active' : '' ?>"<?= $last ? ' aria-current="page"' : '' ?>>
                <?php if (!$last && !empty($b['url'])): ?>
                  <a href="<?= e($b['url']) ?>"><?= e($b['label']) ?></a>
                <?php else: ?>
                  <?= e($b['label']) ?>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ol>
        </nav>
      <?php endif; ?>
      <h1 class="page-title"><?= e($page_title) ?></h1>
    </div>
  </div>
</div>
