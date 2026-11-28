<?php
/** Kontrak §3.5 + §3.1 v2 (form). */
require __DIR__ . '/../partials/form-helpers.php';
$v_jenis = (int) old('jenis_pupuk_id', $item['jenis_pupuk_id'] ?? 0);
$v_shift = (string) old('shift', $item['shift'] ?? 'DAY');
$v_komp = (int) old('kompartemen_id', $item['kompartemen_id'] ?? 0);
$opsi_shift = $opsi_shift ?? [['value' => 'DAY', 'label' => 'Day Shift'], ['value' => 'NIGHT', 'label' => 'Night Shift']];
$opsi_komp_map = $opsi_kompartemen_by_jenis ?? [];
?>
<div class="row justify-content-center">
  <div class="col-12 col-lg-9 col-xl-8">
    <?php require __DIR__ . '/../partials/form-errors.php'; ?>
    <form method="post" action="<?= e($action_url) ?>" class="card" novalidate data-once>
      <?= $csrf_field ?>
      <div class="card-header"><h2 class="card-title"><i class="ti ti-package-import" aria-hidden="true"></i><?= $mode === 'edit' ? 'Ubah stok masuk' : 'Tambah stok masuk' ?></h2></div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-12 col-md-4">
            <label class="form-label" for="tanggal">Tanggal <span class="req" aria-hidden="true">*</span></label>
            <input type="date" id="tanggal" name="tanggal" class="form-control<?= $inv('tanggal') ?>" required value="<?= e(old('tanggal', $item['tanggal'])) ?>"<?= $aria('tanggal') ?>>
            <?= $ferr('tanggal') ?>
          </div>
          <div class="col-12 col-md-4">
            <label class="form-label" for="shift">Shift <span class="req" aria-hidden="true">*</span></label>
            <select id="shift" name="shift" class="form-select<?= $inv('shift') ?>" required<?= $aria('shift') ?>>
              <?php foreach ($opsi_shift as $s): ?>
                <option value="<?= e($s['value']) ?>"<?= $v_shift === $s['value'] ? ' selected' : '' ?>><?= e($s['label']) ?></option>
              <?php endforeach; ?>
            </select>
            <?= $ferr('shift') ?>
          </div>
          <div class="col-12 col-md-4">
            <label class="form-label" for="nomor_bukti">Nomor bukti <span class="text-secondary fw-normal">(opsional)</span></label>
            <input type="text" id="nomor_bukti" name="nomor_bukti" class="form-control<?= $inv('nomor_bukti') ?>" maxlength="50" value="<?= e(old('nomor_bukti', $item['nomor_bukti'])) ?>" placeholder="mis. SJ-2026-118"<?= $aria('nomor_bukti') ?>>
            <?= $ferr('nomor_bukti') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="jenis_pupuk_id">Jenis pupuk <span class="req" aria-hidden="true">*</span></label>
            <select id="jenis_pupuk_id" name="jenis_pupuk_id" class="form-select<?= $inv('jenis_pupuk_id') ?>" required
                    data-jenis-master="true"<?= $aria('jenis_pupuk_id') ?>>
              <option value="">— Pilih jenis pupuk —</option>
              <?php foreach ($opsi_jenis as $o): ?>
                <option value="<?= (int) $o['id'] ?>"<?= $v_jenis === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['kode'] . ' — ' . $o['nama'] . ' (' . $o['satuan'] . ')') ?></option>
              <?php endforeach; ?>
            </select>
            <?= $ferr('jenis_pupuk_id') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="kompartemen_id">Kompartemen / Tangki <span class="req" aria-hidden="true">*</span></label>
            <select id="kompartemen_id" name="kompartemen_id" class="form-select<?= $inv('kompartemen_id') ?>" required
                    data-kompartemen-map="<?= e(json_encode($opsi_komp_map, JSON_UNESCAPED_UNICODE)) ?>"
                    data-selected-kompartemen="<?= (int) $v_komp ?>"<?= $aria('kompartemen_id') ?>>
              <option value="">— Pilih kompartemen —</option>
              <?php if ($v_jenis > 0 && !empty($opsi_komp_map[$v_jenis])): ?>
                <?php foreach ($opsi_komp_map[$v_jenis] as $k): ?>
                  <option value="<?= (int) $k['id'] ?>"<?= $v_komp === (int) $k['id'] ? ' selected' : '' ?>>
                    <?= e(!empty($k['grup_nama']) ? $k['grup_nama'] . ' — ' . $k['nama'] : $k['nama']) ?>
                  </option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
            <?= $ferr('kompartemen_id') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="jumlah">Jumlah <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="jumlah" name="jumlah" class="form-control<?= $inv('jumlah') ?>" required inputmode="decimal" data-decimal autocomplete="off" placeholder="mis. 500" value="<?= e(old('jumlah', $item['jumlah'])) ?>"<?= $aria('jumlah') ?>>
            <div class="form-hint mt-1">Satuan mengikuti jenis pupuk (Ton). Koma untuk desimal.</div>
            <?= $ferr('jumlah') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="sumber">Sumber <span class="text-secondary fw-normal">(opsional)</span></label>
            <input type="text" id="sumber" name="sumber" class="form-control<?= $inv('sumber') ?>" maxlength="150" value="<?= e(old('sumber', $item['sumber'])) ?>" placeholder="mis. PT Pupuk Indonesia / Produksi Lini I"<?= $aria('sumber') ?>>
            <?= $ferr('sumber') ?>
          </div>
          <div class="col-12">
            <label class="form-label" for="keterangan">Keterangan <span class="text-secondary fw-normal">(opsional)</span></label>
            <textarea id="keterangan" name="keterangan" rows="3" class="form-control<?= $inv('keterangan') ?>"<?= $aria('keterangan') ?>><?= e(old('keterangan', $item['keterangan'])) ?></textarea>
            <?= $ferr('keterangan') ?>
          </div>
        </div>
      </div>
      <div class="card-footer d-flex flex-wrap gap-2 justify-content-end">
        <a href="<?= e(url('/stok-masuk')) ?>" class="btn">Batal</a>
        <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1" aria-hidden="true"></i>Simpan</button>
      </div>
    </form>
  </div>
</div>
