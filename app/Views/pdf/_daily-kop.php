<div class="kop-box">
  <table class="kop-tbl">
    <tr>
      <td width="16%" class="c">
        <?php if (!empty($kop['logo_kiri_file']) && is_file($kop['logo_kiri_file'])): ?>
          <img src="<?= e($kop['logo_kiri_file']) ?>" style="height:40pt; max-width:90pt;">
        <?php endif; ?>
      </td>
      <td width="68%" class="kop-title">
        <?= e($kop['judul_1']) ?><br>
        <?= e($kop['judul_2']) ?><br>
        <?= e($kop['judul_3']) ?><br>
        <?= e($kop['judul_4']) ?>
      </td>
      <td width="16%" class="c">
        <?php if (!empty($kop['logo_kanan_file']) && is_file($kop['logo_kanan_file'])): ?>
          <img src="<?= e($kop['logo_kanan_file']) ?>" style="height:34pt; max-width:95pt;">
        <?php endif; ?>
      </td>
    </tr>
  </table>
</div>
<div class="subjudul-shift"><?= e($kop['subjudul_shift']) ?></div>
