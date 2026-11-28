<?php /** Rekap stok per jenis (BR-13). */ ?>
<h3>B. Rekapitulasi Stok per Jenis Pupuk</h3>
<table class="data">
  <thead>
    <tr><th width="5%">No</th><th>Jenis Pupuk</th><th width="9%">Satuan</th><th width="14%">Stok Awal</th><th width="14%">Masuk</th><th width="14%">Keluar</th><th width="14%">Sisa Akhir</th></tr>
  </thead>
  <tbody>
    <?php foreach ($rekap as $i => $k): ?>
      <tr>
        <td class="c"><?= (int) $i + 1 ?></td>
        <td><?= e($k['kode'] . ' — ' . $k['nama']) ?></td>
        <td class="c"><?= e($k['satuan']) ?></td>
        <td class="r"><?= e($k['stok_awal_fmt']) ?></td>
        <td class="r"><?= e($k['masuk_fmt']) ?></td>
        <td class="r"><?= e($k['keluar_fmt']) ?></td>
        <td class="r"><b><?= e($k['sisa_akhir_fmt']) ?></b></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rekap): ?><tr><td colspan="7" class="kosong">Belum ada jenis pupuk.</td></tr><?php endif; ?>
  </tbody>
</table>
