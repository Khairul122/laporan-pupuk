<table class="tbl-kapal">
  <tr class="bg-kapal-hdr hdr-top c">
    <td colspan="3"><?= e($loading_kapal['judul_kiri']) ?></td>
    <td colspan="7"><?= e($loading_kapal['judul_kanan']) ?></td>
  </tr>
  <tr class="bg-biru b c">
    <th rowspan="2" width="15%">NAMA KAPAL</th>
    <th rowspan="2" width="7%">PARTY<br>(Ton)</th>
    <th rowspan="2" width="22%">GUDANG TUJUAN</th>
    <th colspan="7">LOADING</th>
  </tr>
  <tr class="bg-biru b c">
    <th width="9%">TANGGAL MULAI</th>
    <th width="8%">MUAT<br>HARI INI<br>(TON)</th>
    <th width="9%">TOTAL MUAT<br>SEBELUMNYA<br>(TON)</th>
    <th width="8.5%">KUMULATIF<br>(TON)</th>
    <th width="7.5%">BALANCE<br>(TON)</th>
    <th width="7%">TANGGAL<br>SELESAI</th>
    <th width="7%">STATUS</th>
  </tr>
  <?php if (!empty($loading_kapal['rows'])): ?>
    <?php foreach ($loading_kapal['rows'] as $r): ?>
      <tr class="bg-kapal-row">
        <td><?= e($r['nama_kapal']) ?></td>
        <td class="r"><?= e($r['party_fmt']) ?></td>
        <td><?= e($r['gudang_tujuan']) ?></td>
        <td class="c"><?= e($r['tanggal_mulai_fmt']) ?></td>
        <td class="r"><?= e($r['muat_hari_ini_fmt']) ?></td>
        <td class="r"><?= e($r['muat_sebelumnya_fmt']) ?></td>
        <td class="r"><?= e($r['kumulatif_fmt']) ?></td>
        <td class="r"><?= e($r['balance_fmt']) ?></td>
        <td class="c"><?= e($r['tanggal_selesai_fmt']) ?></td>
        <td class="c"><?= e($r['status']) ?></td>
      </tr>
    <?php endforeach; ?>
  <?php else: ?>
    <tr class="bg-kapal-row">
      <td colspan="10" class="c">Tidak ada data loading kapal pada periode ini.</td>
    </tr>
  <?php endif; ?>
</table>
