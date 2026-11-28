<?php
/** Kontrak §3.7 form jenis pupuk. $item: id, kode, nama, satuan_id, stok_minimum, warna, keterangan, is_active. */
$form_title = $mode === 'edit' ? 'Ubah jenis pupuk' : 'Tambah jenis pupuk';
$form_icon = 'ti ti-flask';
$back_url = url('/master/jenis-pupuk');
require __DIR__ . '/../_form-open.php';
$v_satuan = (int) old('satuan_id', $item['satuan_id'] ?? 0);
$v_warna = (string) old('warna', ($item['warna'] ?? '') !== '' ? $item['warna'] : '#206bc4');
?>
<div class="col-12 col-md-4">
  <label class="form-label" for="kode">Kode <span class="req" aria-hidden="true">*</span></label>
  <input type="text" id="kode" name="kode" class="form-control text-uppercase<?= $inv('kode') ?>" required maxlength="20" value="<?= e(old('kode', $item['kode'] ?? '')) ?>" placeholder="NPK"<?= $aria('kode') ?>>
  <?= $ferr('kode') ?>
</div>
<div class="col-12 col-md-8">
  <label class="form-label" for="nama">Nama <span class="req" aria-hidden="true">*</span></label>
  <input type="text" id="nama" name="nama" class="form-control<?= $inv('nama') ?>" required maxlength="100" value="<?= e(old('nama', $item['nama'] ?? '')) ?>" placeholder="Pupuk NPK 16-16-16"<?= $aria('nama') ?>>
  <?= $ferr('nama') ?>
</div>
<div class="col-12 col-md-4">
  <label class="form-label" for="satuan_id">Satuan <span class="req" aria-hidden="true">*</span></label>
  <select id="satuan_id" name="satuan_id" class="form-select<?= $inv('satuan_id') ?>" required<?= $aria('satuan_id') ?>>
    <option value="">— Pilih —</option>
    <?php foreach ($opsi_satuan as $o): ?>
      <option value="<?= (int) $o['id'] ?>"<?= $v_satuan === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['kode'] . ' — ' . $o['nama']) ?></option>
    <?php endforeach; ?>
  </select>
  <?= $ferr('satuan_id') ?>
</div>
<div class="col-6 col-md-4">
  <label class="form-label" for="stok_minimum">Stok minimum</label>
  <input type="text" id="stok_minimum" name="stok_minimum" class="form-control<?= $inv('stok_minimum') ?>" inputmode="decimal" data-decimal value="<?= e(old('stok_minimum', $item['stok_minimum'] ?? '0')) ?>"<?= $aria('stok_minimum') ?>>
  <div class="form-hint mt-1">0 = tidak dipantau.</div>
  <?= $ferr('stok_minimum') ?>
</div>
<div class="col-6 col-md-4">
  <label class="form-label" for="warna">Warna grafik</label>
  <input type="color" id="warna" name="warna" class="form-control form-control-color w-100<?= $inv('warna') ?>" value="<?= e($v_warna) ?>"<?= $aria('warna') ?>>
  <?= $ferr('warna') ?>
</div>
<div class="col-12">
  <label class="form-label" for="keterangan">Keterangan <span class="text-secondary fw-normal">(opsional)</span></label>
  <input type="text" id="keterangan" name="keterangan" class="form-control<?= $inv('keterangan') ?>" maxlength="255" value="<?= e(old('keterangan', $item['keterangan'] ?? '')) ?>"<?= $aria('keterangan') ?>>
  <?= $ferr('keterangan') ?>
</div>
<?php require __DIR__ . '/../_active-switch.php'; ?>
<?php require __DIR__ . '/../_form-close.php'; ?>
