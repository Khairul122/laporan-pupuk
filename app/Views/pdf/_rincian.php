<?php /** Rincian transaksi (harian & bulanan). <thead> berulang otomatis di mPDF. */ ?>
<h3>A. Rincian Pengeluaran</h3>
<table class="data" repeat_header="1">
  <thead>
    <tr>
      <th width="4%">No</th><th width="10%">Tanggal</th><th width="11%">Jenis Pupuk</th><th width="9%">Jumlah</th><th width="6%">Satuan</th>
      <th width="12%">Lokasi/Blok</th><th width="20%">Keperluan</th><th width="12%">Petugas</th><th width="16%">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($rincian): ?>
      <?php foreach ($rincian as $r): ?>
        <tr>
          <td class="c"><?= (int) $r['no'] ?></td>
          <td class="c"><?= e($r['tanggal_fmt']) ?></td>
          <td><?= e($r['jenis_nama']) ?></td>
          <td class="r"><?= e($r['jumlah_fmt']) ?></td>
          <td class="c"><?= e($r['satuan']) ?></td>
          <td><?= e($r['lokasi_nama']) ?></td>
          <td><?= e($r['keperluan']) ?></td>
          <td><?= e($r['petugas']) ?></td>
          <td><?= e($r['keterangan'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <tr><td colspan="9" class="kosong">Tidak ada pengeluaran pada periode ini.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
