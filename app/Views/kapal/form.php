<?php
/** Kontrak §3.3 v2 (kapal/form). */
require __DIR__ . '/../partials/form-helpers.php';
$v_jenis = (int) old('jenis_pupuk_id', $item['jenis_pupuk_id'] ?? 0);
$v_status = (string) old('status', $item['status'] ?? 'CONTINUED');
?>
<div class="row justify-content-center">
  <div class="col-12 col-lg-9 col-xl-8">
    <?php require __DIR__ . '/../partials/form-errors.php'; ?>
    <form method="post" action="<?= e($action_url) ?>" class="card" novalidate data-once>
      <?= $csrf_field ?>
      <div class="card-header">
        <h2 class="card-title"><i class="ti ti-ship" aria-hidden="true"></i><?= $mode === 'edit' ? 'Ubah data pengapalan' : 'Tambah pengapalan (Loading Kapal)' ?></h2>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-12 col-md-6">
            <label class="form-label" for="jenis_pupuk_id">Jenis pupuk <span class="req" aria-hidden="true">*</span></label>
            <select id="jenis_pupuk_id" name="jenis_pupuk_id" class="form-select<?= $inv('jenis_pupuk_id') ?>" required<?= $aria('jenis_pupuk_id') ?>>
              <?php foreach ($opsi_jenis as $o): ?>
                <option value="<?= (int) $o['id'] ?>"<?= $v_jenis === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['kode'] . ' — ' . $o['nama']) ?></option>
              <?php endforeach; ?>
            </select>
            <?= $ferr('jenis_pupuk_id') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="nama_kapal">Nama kapal <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="nama_kapal" name="nama_kapal" class="form-control<?= $inv('nama_kapal') ?>" required maxlength="100"
                   value="<?= e(old('nama_kapal', $item['nama_kapal'])) ?>" placeholder="mis. KM. SAHABAT SEJATI 8"<?= $aria('nama_kapal') ?>>
            <?= $ferr('nama_kapal') ?>
          </div>
          <div class="col-12 col-md-4">
            <label class="form-label" for="party_ton">Party / Target muat (Ton) <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="party_ton" name="party_ton" class="form-control<?= $inv('party_ton') ?>" required inputmode="decimal" data-decimal
                   value="<?= e(old('party_ton', $item['party_ton'])) ?>" placeholder="mis. 4200"<?= $aria('party_ton') ?>>
            <?= $ferr('party_ton') ?>
          </div>
          <div class="col-12 col-md-4">
            <label class="form-label" for="muat_awal_ton">Muat awal sebelum sistem (Ton)</label>
            <input type="text" id="muat_awal_ton" name="muat_awal_ton" class="form-control<?= $inv('muat_awal_ton') ?>" inputmode="decimal" data-decimal
                   value="<?= e(old('muat_awal_ton', $item['muat_awal_ton'])) ?>" placeholder="0"<?= $aria('muat_awal_ton') ?>>
            <div class="form-hint mt-1">Saldo muat sebelumnya jika kapal sudah mulai muat sebelum dicatat di sistem.</div>
            <?= $ferr('muat_awal_ton') ?>
          </div>
          <div class="col-12 col-md-4">
            <label class="form-label" for="status">Status <span class="req" aria-hidden="true">*</span></label>
            <select id="status" name="status" class="form-select<?= $inv('status') ?>" required<?= $aria('status') ?>>
              <option value="CONTINUED"<?= $v_status === 'CONTINUED' ? ' selected' : '' ?>>CONTINUED</option>
              <option value="FINISHED"<?= $v_status === 'FINISHED' ? ' selected' : '' ?>>FINISHED</option>
            </select>
            <?= $ferr('status') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="gudang_tujuan">Gudang tujuan <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="gudang_tujuan" name="gudang_tujuan" class="form-control<?= $inv('gudang_tujuan') ?>" required maxlength="150"
                   value="<?= e(old('gudang_tujuan', $item['gudang_tujuan'])) ?>" placeholder="mis. TELUK BAYUR - SUMATERA BARAT"<?= $aria('gudang_tujuan') ?>>
            <?= $ferr('gudang_tujuan') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="dermaga">Dermaga <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="dermaga" name="dermaga" class="form-control<?= $inv('dermaga') ?>" required maxlength="100"
                   value="<?= e(old('dermaga', $item['dermaga'])) ?>" placeholder="mis. DERMAGA TUKS II PIM"<?= $aria('dermaga') ?>>
            <?= $ferr('dermaga') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="tanggal_mulai">Tanggal mulai <span class="req" aria-hidden="true">*</span></label>
            <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-control<?= $inv('tanggal_mulai') ?>" required
                   value="<?= e(old('tanggal_mulai', $item['tanggal_mulai'])) ?>"<?= $aria('tanggal_mulai') ?>>
            <?= $ferr('tanggal_mulai') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="tanggal_selesai">Tanggal selesai <span class="text-secondary fw-normal">(opsional)</span></label>
            <input type="date" id="tanggal_selesai" name="tanggal_selesai" class="form-control<?= $inv('tanggal_selesai') ?>"
                   value="<?= e(old('tanggal_selesai', $item['tanggal_selesai'])) ?>"<?= $aria('tanggal_selesai') ?>>
            <?= $ferr('tanggal_selesai') ?>
          </div>
          <div class="col-12">
            <label class="form-label" for="keterangan">Keterangan <span class="text-secondary fw-normal">(opsional)</span></label>
            <textarea id="keterangan" name="keterangan" rows="2" class="form-control<?= $inv('keterangan') ?>"<?= $aria('keterangan') ?>><?= e(old('keterangan', $item['keterangan'])) ?></textarea>
            <?= $ferr('keterangan') ?>
          </div>
        </div>
      </div>
      <div class="card-footer d-flex flex-wrap gap-2 justify-content-end">
        <a href="<?= e($mode === 'edit' && !empty($item['id']) ? url('/kapal/' . (int) $item['id']) : url('/kapal')) ?>" class="btn">Batal</a>
        <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1" aria-hidden="true"></i>Simpan</button>
      </div>
    </form>
  </div>
</div>
