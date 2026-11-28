<?php /** Rekap tahunan per bulan × jenis. $rekap_tahunan{jenis, baris, total}. */ ?>
<h3>A. Rekap Pengeluaran per Bulan</h3>
<table class="data" repeat_header="1">
  <thead>
    <tr>
      <th width="6%">No</th><th>Bulan</th>
      <?php foreach ($rekap_tahunan['jenis'] as $j): ?><th><?= e($j['kode']) ?> (<?= e($j['satuan']) ?>)</th><?php endforeach; ?>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($rekap_tahunan['baris'] as $i => $b): ?>
      <tr>
        <td class="c"><?= (int) $i + 1 ?></td>
        <td><?= e($b['bulan']) ?></td>
        <?php foreach ($rekap_tahunan['jenis'] as $j): ?><td class="r"><?= e($b['nilai'][$j['kode']] ?? '0') ?></td><?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    <tr class="total">
      <td colspan="2" class="c">JUMLAH</td>
      <?php foreach ($rekap_tahunan['jenis'] as $j): ?><td class="r"><?= e($rekap_tahunan['total'][$j['kode']] ?? '0') ?></td><?php endforeach; ?>
    </tr>
  </tbody>
</table>
