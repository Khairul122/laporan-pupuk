<table class="tbl-produk">
  <tr class="bg-hijau b c">
    <th rowspan="3" width="11%">PRODUK</th>
    <th rowspan="3" width="6%">STOK</th>
    <th colspan="4">GUDANG LINI - I</th>
    <th rowspan="3" width="8%">JUMLAH<br>(Ton)</th>
    <th colspan="4" class="bg-biru">PENGELUARAN</th>
    <th rowspan="3" width="9%" class="bg-biru">JUMLAH<br>(Ton)</th>
  </tr>
  <tr class="bg-hijau b c">
    <th colspan="2">BAGGING STORAGE</th>
    <th rowspan="2" width="5.5%">RMS</th>
    <th rowspan="2" width="5.5%">NBS</th>
    <th rowspan="2" class="bg-biru" width="7%">MITRA<br>BISNIS</th>
    <th colspan="2" class="bg-biru">PINDAH STOK</th>
    <th rowspan="2" class="bg-biru" width="6.5%">PROMOSI</th>
  </tr>
  <tr class="bg-hijau b c">
    <th width="8%">TRUCKING</th>
    <th width="8%">COVERSLING</th>
    <th class="bg-biru" width="8%">TRUK</th>
    <th class="bg-biru" width="7.5%">KAPAL</th>
  </tr>
  <tr>
    <td rowspan="2" class="c b vm"><?= e($npk_blok['produk_label']) ?></td>
    <td class="c b"><?= e($npk_blok['stok_label']) ?></td>
    <td class="r"><?= e($npk_blok['trucking_fmt']) ?></td>
    <td class="r"><?= e($npk_blok['coversling_fmt']) ?></td>
    <td class="r"><?= e($npk_blok['rms_fmt']) ?></td>
    <td class="r"><?= e($npk_blok['nbs_fmt']) ?></td>
    <td class="r b"><?= e($npk_blok['total_stok_fmt']) ?></td>
    <td class="r"><?= e($npk_blok['mitra_fmt']) ?></td>
    <td class="r"><?= e($npk_blok['truk_fmt']) ?></td>
    <td class="r"><?= e($npk_blok['kapal_fmt']) ?></td>
    <td class="r"><?= e($npk_blok['promosi_fmt']) ?></td>
    <td class="r b"><?= e($npk_blok['total_keluar_fmt']) ?></td>
  </tr>
  <tr class="bg-kuning b">
    <td colspan="5" class="c">TOTAL STOK PRODUK</td>
    <td class="r"><?= e($npk_blok['total_stok_fmt']) ?></td>
    <td colspan="4" class="c">TOTAL PENGELUARAN PERIODE <?= (int) $npk_blok['tahun'] ?></td>
    <td class="r"><?= e($npk_blok['total_keluar_fmt']) ?></td>
  </tr>
</table>

<table class="tbl-produk" style="margin-top:-0.6pt;">
  <tr class="bg-hijau b c">
    <th rowspan="2" width="11%">PRODUK</th>
    <th rowspan="2" width="6%">STOK</th>
    <th colspan="2" width="16%">TANGKI H2O2</th>
    <th rowspan="2" colspan="2" width="11%"></th>
    <th rowspan="2" width="8%">JUMLAH<br>(Ton)</th>
    <th colspan="4" class="bg-biru">PENJUALAN</th>
    <th rowspan="2" width="9%" class="bg-biru">JUMLAH<br>(Ton)</th>
  </tr>
  <tr class="bg-hijau b c">
    <th width="8%">READY TO SALE</th>
    <th width="8%">NOT READY TO SALE</th>
    <th colspan="2" class="bg-biru">MITRA BISNIS</th>
    <th colspan="2" class="bg-biru">PROMOSI</th>
  </tr>
  <tr>
    <td rowspan="2" class="c b vm"><?= e($h2o2_blok['produk_label']) ?></td>
    <td class="c b"><?= e($h2o2_blok['stok_label']) ?></td>
    <td class="r"><?= e($h2o2_blok['ready_fmt']) ?></td>
    <td class="r"><?= e($h2o2_blok['not_ready_fmt']) ?></td>
    <td colspan="2"></td>
    <td class="r b"><?= e($h2o2_blok['total_stok_fmt']) ?></td>
    <td colspan="2" class="r"><?= e($h2o2_blok['mitra_fmt']) ?></td>
    <td colspan="2" class="r"><?= e($h2o2_blok['promosi_fmt']) ?></td>
    <td class="r b"><?= e($h2o2_blok['total_jual_fmt']) ?></td>
  </tr>
  <tr class="bg-pink b">
    <td colspan="5" class="c">TOTAL STOK PRODUK</td>
    <td class="r"><?= e($h2o2_blok['total_stok_fmt']) ?></td>
    <td colspan="4" class="c">TOTAL PENJUALAN PERIODE <?= (int) $h2o2_blok['tahun'] ?></td>
    <td class="r"><?= e($h2o2_blok['total_jual_fmt']) ?></td>
  </tr>
</table>
