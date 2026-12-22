<?php $palka = max(0, min(100, (float) ($palka_persen ?? 0))) / 20; ?>
<svg class="lp-gambar-kapal" viewBox="0 0 320 100" aria-hidden="true" focusable="false">
  <path class="tiang" d="M121 46V20M121 22l22 14M199 46V20M199 22l22 14M277 46V34"/>
  <path class="anjungan" d="M24 46V16h38v8h8v22z"/>
  <path class="cerobong" d="M30 16V4h12v12z"/>
  <path class="jendela" d="M44 22h14v5H44zM30 32h34v4H30z"/>
  <path class="lambung" d="M10 46h302l-20 44H26Q14 90 12 74z"/>
  <?php for ($i = 0; $i < 5; $i++): $isi = max(0, min(1, $palka - $i)) * 30; $x = 82 + $i * 39; ?>
    <rect class="palka" x="<?= $x ?>" y="52" width="35" height="30"/>
    <?php if ($isi > 0): ?><rect class="muatan" x="<?= $x ?>" y="<?= round(82 - $isi, 1) ?>" width="35" height="<?= round($isi, 1) ?>"/><?php endif; ?>
  <?php endfor; ?>
  <path class="air" d="M0 88h320v12H0z"/>
</svg>
