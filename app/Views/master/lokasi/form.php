<?php
/** Kontrak §3.7 + §3.4 v2 form lokasi. */
$form_title = $mode === 'edit' ? 'Ubah lokasi/blok' : 'Tambah lokasi/blok';
$form_icon = 'ti ti-map-pin';
$back_url = url('/master/lokasi');
require __DIR__ . '/../_form-open.php';
$v_wilayah = (string) old('wilayah', $item['wilayah'] ?? 'LAINNYA');
$v_jenis = (string) old('jenis_pupuk_id', (string) ($item['jenis_pupuk_id'] ?? ''));
$opsi_wilayah = $opsi_wilayah ?? ['ACEH', 'SUMUT', 'SUMBAR', 'LAINNYA'];
$opsi_jenis = $opsi_jenis ?? [];
?>
<div class="col-12 col-md-4">
  <label class="form-label" for="kode">Kode <span class="req" aria-hidden="true">*</span></label>
  <input type="text" id="kode" name="kode" class="form-control<?= $inv('kode') ?>" required maxlength="20" value="<?= e(old('kode', $item['kode'] ?? '')) ?>" placeholder="ACEH-1"<?= $aria('kode') ?>>
  <?= $ferr('kode') ?>
</div>
<div class="col-12 col-md-8">
  <label class="form-label" for="nama">Nama <span class="req" aria-hidden="true">*</span></label>
  <input type="text" id="nama" name="nama" class="form-control<?= $inv('nama') ?>" required maxlength="100" value="<?= e(old('nama', $item['nama'] ?? '')) ?>" placeholder="ACEH TAMIANG-LANGSA"<?= $aria('nama') ?>>
  <?= $ferr('nama') ?>
</div>
<div class="col-12 col-md-4">
  <label class="form-label" for="wilayah">Wilayah <span class="req" aria-hidden="true">*</span></label>
  <select id="wilayah" name="wilayah" class="form-select<?= $inv('wilayah') ?>" required<?= $aria('wilayah') ?>>
    <?php foreach ($opsi_wilayah as $w): ?>
      <option value="<?= e($w) ?>"<?= $v_wilayah === $w ? ' selected' : '' ?>><?= e($w) ?></option>
    <?php endforeach; ?>
  </select>
  <?= $ferr('wilayah') ?>
</div>
<div class="col-12 col-md-5">
  <label class="form-label" for="jenis_pupuk_id">Produk terkait <span class="text-secondary fw-normal">(opsional)</span></label>
  <select id="jenis_pupuk_id" name="jenis_pupuk_id" class="form-select<?= $inv('jenis_pupuk_id') ?>"<?= $aria('jenis_pupuk_id') ?>>
    <option value="">Semua produk</option>
    <?php foreach ($opsi_jenis as $j): ?>
      <option value="<?= (int) $j['id'] ?>"<?= $v_jenis === (string) $j['id'] ? ' selected' : '' ?>><?= e($j['kode'] . ' — ' . $j['nama']) ?></option>
    <?php endforeach; ?>
  </select>
  <?= $ferr('jenis_pupuk_id') ?>
</div>
<div class="col-12 col-md-3">
  <label class="form-label" for="urutan_tampil">Urutan tampil</label>
  <input type="number" id="urutan_tampil" name="urutan_tampil" class="form-control<?= $inv('urutan_tampil') ?>" min="0" step="1" value="<?= e((string) old('urutan_tampil', (string) ($item['urutan_tampil'] ?? '100'))) ?>"<?= $aria('urutan_tampil') ?>>
  <?= $ferr('urutan_tampil') ?>
</div>
<div class="col-12">
  <label class="form-label" for="keterangan">Keterangan <span class="text-secondary fw-normal">(opsional)</span></label>
  <input type="text" id="keterangan" name="keterangan" class="form-control<?= $inv('keterangan') ?>" maxlength="255" value="<?= e(old('keterangan', $item['keterangan'] ?? '')) ?>"<?= $aria('keterangan') ?>>
  <?= $ferr('keterangan') ?>
</div>
<?php require __DIR__ . '/../_active-switch.php'; ?>
<?php require __DIR__ . '/../_form-close.php'; ?>
