<div class="lp-tile">
  <div class="lp-tile-kepala"><?= e($stat['label']) ?></div>
  <div class="lp-tile-nilai"><?= e((string) $stat['value']) ?><?php if (!empty($stat['unit'])): ?> <small><?= e($stat['unit']) ?></small><?php endif; ?></div>
  <?php if (!empty($stat['hint'])): ?><div class="lp-tile-kaki"><?= e($stat['hint']) ?></div><?php endif; ?>
</div>
