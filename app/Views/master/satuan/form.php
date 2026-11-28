<?php
/** Kontrak §3.7 form satuan. $item: id, kode, nama. */
$form_title = $mode === 'edit' ? 'Ubah satuan' : 'Tambah satuan';
$form_icon = 'ti ti-ruler-measure';
$back_url = url('/master/satuan');
require __DIR__ . '/../_form-open.php';
?>
<div class="col-12 col-md-4">
  <label class="form-label" for="kode">Kode <span class="req" aria-hidden="true">*</span></label>
  <input type="text" id="kode" name="kode" class="form-control<?= $inv('kode') ?>" required maxlength="10" value="<?= e(old('kode', $item['kode'] ?? '')) ?>" placeholder="kg"<?= $aria('kode') ?>>
  <?= $ferr('kode') ?>
</div>
<div class="col-12 col-md-8">
  <label class="form-label" for="nama">Nama <span class="req" aria-hidden="true">*</span></label>
  <input type="text" id="nama" name="nama" class="form-control<?= $inv('nama') ?>" required maxlength="30" value="<?= e(old('nama', $item['nama'] ?? '')) ?>" placeholder="Kilogram"<?= $aria('nama') ?>>
  <?= $ferr('nama') ?>
</div>
<?php require __DIR__ . '/../_form-close.php'; ?>
