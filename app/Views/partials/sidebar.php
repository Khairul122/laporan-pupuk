<?php if (!$hide_menu): ?>
<aside class="lp-rail d-none d-lg-block d-print-none">
  <?php foreach (['Menu utama' => $menu_utama, 'Kelola' => $menu_kelola] as $judul_menu => $isi_menu): ?>
    <?php if ($isi_menu): ?>
      <nav aria-label="<?= e($judul_menu) ?>">
        <?php if ($judul_menu === 'Kelola'): ?><div class="lp-rail-judul">Kelola</div><?php endif; ?>
        <?php foreach ($isi_menu as $m): ?>
          <a href="<?= e($m['url']) ?>"<?= $aktif($m) ?>><i class="<?= e($m['icon']) ?>" aria-hidden="true"></i><?= e($m['singkat'] ?? $m['label']) ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
  <?php endforeach; ?>
</aside>
<?php endif; ?>
