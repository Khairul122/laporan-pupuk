<div class="lp-page-header d-print-none">
  <?php if (count($breadcrumbs ?? []) > 2): ?>
    <nav aria-label="Breadcrumb">
      <ol class="breadcrumb breadcrumb-arrows">
        <?php foreach ($breadcrumbs as $i => $b): $last = $i === array_key_last($breadcrumbs); ?>
          <li class="breadcrumb-item<?= $last ? ' active' : '' ?>"<?= $last ? ' aria-current="page"' : '' ?>>
            <?php if (!$last && !empty($b['url'])): ?><a href="<?= e($b['url']) ?>"><?= e($b['label']) ?></a><?php else: ?><?= e($b['label']) ?><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ol>
    </nav>
  <?php endif; ?>
  <h1 class="page-title"><?= e($page_title) ?></h1>
  <?php if (!empty($subjudul)): ?><p class="lp-sub"><?= e($subjudul) ?></p><?php endif; ?>
</div>
