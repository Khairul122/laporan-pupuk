<?php
/** Blok tanda tangan: kiri "Diketahui oleh", kanan "{Kota}, {tanggal}" + "Dibuat oleh". Kosong → garis titik. */
$ttd_nama = fn(?string $n): string => ($n !== null && $n !== '') ? e($n) : '(..............................................)';
$ttd_nip = fn(?string $n): string => ($n !== null && $n !== '') ? 'NIP. ' . e($n) : 'NIP. ..................................';
?>
<table class="ttd">
  <tr>
    <td>&nbsp;</td>
    <td><?= e($ttd['kota'] !== '' ? $ttd['kota'] : '..................') ?>, <?= e($ttd['tanggal_fmt']) ?></td>
  </tr>
  <tr>
    <td><?= e($ttd['diketahui']['label']) ?><br><?= e($ttd['diketahui']['jabatan'] ?? '') ?></td>
    <td><?= e($ttd['dibuat']['label']) ?><br><?= e($ttd['dibuat']['jabatan'] ?? '') ?></td>
  </tr>
  <tr><td class="ttd-ruang">&nbsp;</td><td class="ttd-ruang">&nbsp;</td></tr>
  <tr>
    <td><span class="ttd-nama"><?= $ttd_nama($ttd['diketahui']['nama']) ?></span><br><?= $ttd_nip($ttd['diketahui']['nip']) ?></td>
    <td><span class="ttd-nama"><?= $ttd_nama($ttd['dibuat']['nama']) ?></span><br><?= $ttd_nip($ttd['dibuat']['nip']) ?></td>
  </tr>
</table>
