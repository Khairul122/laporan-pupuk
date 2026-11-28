<?php
/** Kop surat. $kop (logo_file = path absolut filesystem atau null). */
$kop_kontak = array_filter([
    !empty($kop['telepon']) ? 'Telp. ' . $kop['telepon'] : null,
    !empty($kop['email']) ? 'Email: ' . $kop['email'] : null,
    !empty($kop['website']) ? 'Website: ' . $kop['website'] : null,
]);
?>
<table class="kop" width="100%">
  <tr>
    <td width="16%" align="left">
      <?php if (!empty($kop['logo_file'])): ?>
        <img src="<?= e($kop['logo_file']) ?>" style="height: 60pt; width: auto;" alt="">
      <?php endif; ?>
    </td>
    <td width="68%" align="center">
      <div class="kop-nama"><?= e($kop['nama_instansi']) ?></div>
      <?php if (!empty($kop['sub_instansi'])): ?><div class="kop-sub"><?= e($kop['sub_instansi']) ?></div><?php endif; ?>
      <div class="kop-alamat"><?= e($kop['alamat']) ?></div>
      <?php if ($kop_kontak): ?><div class="kop-alamat"><?= e(implode('  ·  ', $kop_kontak)) ?></div><?php endif; ?>
    </td>
    <td width="16%"></td>
  </tr>
</table>
<div class="garis-tebal"></div>
<div class="garis-tipis"></div>
