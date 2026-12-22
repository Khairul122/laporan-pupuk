<?php $batang_maks = max(array_column($batang, 'nilai') ?: [1]); ?>
<ol class="lp-batang">
  <?php foreach ($batang as $b): ?>
    <li>
      <span class="nama"><?= e($b['nama']) ?></span>
      <span class="nilai"><?= e(format_angka($b['nilai'])) ?> <small><?= e($b['satuan']) ?></small></span>
      <span class="garis" aria-hidden="true"><span style="width: <?= round($b['nilai'] / $batang_maks * 100, 1) ?>%"></span></span>
    </li>
  <?php endforeach; ?>
</ol>
