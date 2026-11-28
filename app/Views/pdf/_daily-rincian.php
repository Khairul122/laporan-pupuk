<div class="rincian-box">
  <div class="c b u" style="font-size:8pt; margin-bottom:6pt;">Rincian Kegiatan</div>
  <table class="rincian-grid">
    <tr>
      <td width="45%" style="padding-right:8pt;">
        <table class="tbl-plain">
          <tr>
            <td colspan="3" class="b" style="padding-bottom:4pt;">Total Pengeluaran Lini I &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; :</td>
          </tr>
          <tr>
            <td width="64%" style="padding-left:8pt;">1. <?= e($rincian_kegiatan['total_lini1']['npk_label']) ?></td>
            <td width="22%" class="r b"><?= e($rincian_kegiatan['total_lini1']['npk_fmt']) ?></td>
            <td width="14%" class="b" style="padding-left:4pt;">Ton</td>
          </tr>
          <tr>
            <td style="padding-left:8pt;">2. <?= e($rincian_kegiatan['total_lini1']['h2o2_label']) ?></td>
            <td class="r b"><?= e($rincian_kegiatan['total_lini1']['h2o2_fmt']) ?></td>
            <td class="b" style="padding-left:4pt;">Ton</td>
          </tr>
        </table>

        <div style="height:108pt;">&nbsp;</div>

        <table class="tbl-plain">
          <tr>
            <td width="46%"></td>
            <td width="12%" class="c b">Truck</td>
            <td width="18%" class="c b">Tujuan</td>
            <td width="24%" class="c b" colspan="2">Jumlah Truck</td>
          </tr>
          <tr><td colspan="5" style="height:4pt;"></td></tr>
          <?php
          $wilayahList = $rincian_kegiatan['loading_truck']['wilayah'] ?? [];
          $rowCount = max(count($wilayahList), 1);
          for ($wi = 0; $wi < $rowCount; $wi++):
              $w = $wilayahList[$wi] ?? ['nama' => '', 'jumlah_fmt' => '-'];
          ?>
          <tr>
            <td style="white-space:nowrap;"><?= $wi === 0 ? '<span class="b">Loading Truck PDS/ Lokal</span>' : '' ?></td>
            <td class="c b"><?= $wi === 0 ? e($rincian_kegiatan['loading_truck']['total_fmt']) : '' ?></td>
            <td class="c"><?= e($w['nama']) ?></td>
            <td class="r b" width="11%"><?= e($w['jumlah_fmt']) ?></td>
            <td class="b" width="12%" style="padding-left:3pt;">Truk</td>
          </tr>
          <?php endfor; ?>
        </table>
      </td>

      <td width="55%">
        <div class="c b u" style="font-size:7.5pt; margin-bottom:4pt;">Pengeluaran Lini I</div>
        <table class="rincian-grid">
          <tr>
            <td width="68%" style="padding-right:6pt;">
              <div class="c b u" style="font-size:7pt; margin-bottom:2pt;">NPK PHONSKA 15-10-12 @50 KG</div>
              <table class="tbl-mini">
                <?php if (!empty($rincian_kegiatan['npk_lokasi'])): ?>
                  <?php foreach ($rincian_kegiatan['npk_lokasi'] as $l): ?>
                    <tr class="<?= ($l['wilayah'] ?? '') === 'SUMUT' ? 'bg-biru' : 'bg-krem' ?>">
                      <td width="64%"><?= e($l['nama']) ?></td>
                      <td width="20%" class="r"><?= e($l['jumlah_fmt']) ?></td>
                      <td width="16%" class="c"><?= e($l['satuan']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr class="bg-krem"><td colspan="3" class="c">Tidak ada pengeluaran NPK</td></tr>
                <?php endif; ?>
              </table>
            </td>
            <td width="32%">
              <div class="c b u" style="font-size:7pt; margin-bottom:2pt;">H2O2</div>
              <table class="tbl-mini">
                <?php if (!empty($rincian_kegiatan['h2o2_lokasi'])): ?>
                  <?php foreach ($rincian_kegiatan['h2o2_lokasi'] as $l): ?>
                    <tr class="bg-krem">
                      <td width="46%"><?= e($l['nama']) ?></td>
                      <td width="32%" class="r"><?= e($l['jumlah_fmt']) ?></td>
                      <td width="22%" class="c"><?= e($l['satuan']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr class="bg-krem"><td colspan="3" class="c">-</td></tr>
                <?php endif; ?>
              </table>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
  <div style="height:64pt;">&nbsp;</div>
</div>
