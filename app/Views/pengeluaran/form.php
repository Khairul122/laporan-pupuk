<?php
require __DIR__ . '/../partials/form-helpers.php';
$v_jenis = (int) old('jenis_pupuk_id', $item['jenis_pupuk_id'] ?? 0);
$v_shift = (string) old('shift', $item['shift'] ?? 'DAY');
$v_komp = (int) old('kompartemen_id', $item['kompartemen_id'] ?? 0);
$v_kategori = (string) old('kategori_pengeluaran', $item['kategori_pengeluaran'] ?? 'PINDAH_STOK_TRUK');
$v_lokasi = (int) old('lokasi_id', $item['lokasi_id'] ?? 0);
$opsi_shift = $opsi_shift ?? [['value' => 'DAY', 'label' => 'Day Shift'], ['value' => 'NIGHT', 'label' => 'Swing Shift']];
$opsi_komp_map = $opsi_kompartemen_by_jenis ?? [];
$opsi_kat_map = $opsi_kategori_by_jenis ?? [];
?>
<div class="row justify-content-center">
  <div class="col-12 col-lg-9 col-xl-8">
    <?php require __DIR__ . '/../partials/form-errors.php'; ?>
    <form method="post" action="<?= e($action_url) ?>" class="card" novalidate data-once>
      <?= $csrf_field ?>
      <div class="card-header">
        <h2 class="card-title"><i class="ti ti-<?= $mode === 'edit' ? 'pencil' : 'truck-delivery' ?>" aria-hidden="true"></i><?= $mode === 'edit' ? 'Ubah data pengeluaran' : 'Catat pengeluaran pupuk' ?></h2>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-12 col-md-4">
            <label class="form-label" for="tanggal">Tanggal <span class="req" aria-hidden="true">*</span></label>
            <input type="date" id="tanggal" name="tanggal" class="form-control<?= $inv('tanggal') ?>" required
                   value="<?= e(old('tanggal', $item['tanggal'])) ?>" max="<?= e($tanggal_max) ?>"
                   <?= $tanggal_terkunci ? 'readonly aria-readonly="true"' : '' ?><?= $aria('tanggal') ?>>
            <?php if ($tanggal_terkunci): ?><div class="form-hint mt-1"><i class="ti ti-lock me-1" aria-hidden="true"></i>Karyawan hanya dapat mencatat untuk hari ini.</div><?php endif; ?>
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
            <label class="form-label" for="jenis_pupuk_id">Jenis pupuk <span class="req" aria-hidden="true">*</span></label>
            <select id="jenis_pupuk_id" name="jenis_pupuk_id" class="form-select<?= $inv('jenis_pupuk_id') ?>" required
                    data-stok-api="<?= e($stok_api_url) ?>" data-komp-lama="<?= (int) ($stok_lama['kompartemen_id'] ?? 0) ?>" data-jumlah-lama="<?= e($stok_lama['jumlah'] ?? '0') ?>" data-jenis-master="true"<?= $aria('jenis_pupuk_id') ?>>
              <option value="">Pilih jenis pupuk</option>
              <?php foreach ($opsi_jenis as $o): ?>
                <option value="<?= (int) $o['id'] ?>" data-kode="<?= e($o['kode']) ?>" data-satuan="<?= e($o['satuan']) ?>"
                        data-sisa="<?= e($o['sisa']) ?>" data-sisa-fmt="<?= e($o['sisa_fmt']) ?>"
                        data-status="<?= (float) $o['sisa'] <= 0 ? 'habis' : 'aman' ?>"<?= $v_jenis === (int) $o['id'] ? ' selected' : '' ?>>
                  <?= e($o['kode'] . ' - ' . $o['nama']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?= $ferr('jenis_pupuk_id') ?>
          </div>

          <div class="col-12 col-md-6">
            <label class="form-label" for="kompartemen_id">Kompartemen asal <span class="req" aria-hidden="true">*</span></label>
            <select id="kompartemen_id" name="kompartemen_id" class="form-select<?= $inv('kompartemen_id') ?>" required
                    data-kompartemen-map="<?= e(json_encode($opsi_komp_map, JSON_UNESCAPED_UNICODE)) ?>"
                    data-selected-kompartemen="<?= (int) $v_komp ?>"<?= $aria('kompartemen_id') ?>>
              <option value="">Pilih kompartemen</option>
              <?php if ($v_jenis > 0 && !empty($opsi_komp_map[$v_jenis])): ?>
                <?php foreach ($opsi_komp_map[$v_jenis] as $k): ?>
                  <option value="<?= (int) $k['id'] ?>" data-sisa="<?= e($k['sisa'] ?? '0') ?>" data-sisa-fmt="<?= e($k['sisa_fmt'] ?? '0,00') ?>"<?= $v_komp === (int) $k['id'] ? ' selected' : '' ?>>
                    <?= e($k['nama'] . ' (Sisa: ' . ($k['sisa_fmt'] ?? '0,00') . ')') ?>
                  </option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
            <?= $ferr('kompartemen_id') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="kategori_pengeluaran">Kategori pengeluaran <span class="req" aria-hidden="true">*</span></label>
            <select id="kategori_pengeluaran" name="kategori_pengeluaran" class="form-select<?= $inv('kategori_pengeluaran') ?>" required
                    data-kategori-map="<?= e(json_encode($opsi_kat_map, JSON_UNESCAPED_UNICODE)) ?>"
                    data-selected-kategori="<?= e($v_kategori) ?>"<?= $aria('kategori_pengeluaran') ?>>
              <?php if ($v_jenis > 0 && !empty($opsi_kat_map[$v_jenis])): ?>
                <?php foreach ($opsi_kat_map[$v_jenis] as $kat): ?>
                  <option value="<?= e($kat['value']) ?>"<?= $v_kategori === $kat['value'] ? ' selected' : '' ?>><?= e($kat['label']) ?></option>
                <?php endforeach; ?>
              <?php else: ?>
                <option value="PINDAH_STOK_TRUK"<?= $v_kategori === 'PINDAH_STOK_TRUK' ? ' selected' : '' ?>>Pindah Stok (Truk)</option>
                <option value="MITRA_BISNIS"<?= $v_kategori === 'MITRA_BISNIS' ? ' selected' : '' ?>>Mitra Bisnis</option>
                <option value="PROMOSI"<?= $v_kategori === 'PROMOSI' ? ' selected' : '' ?>>Promosi</option>
              <?php endif; ?>
            </select>
            <?= $ferr('kategori_pengeluaran') ?>
          </div>

          <div class="col-12">
            <div class="lp-stok-live d-flex flex-wrap align-items-center gap-3" id="stok-live" hidden aria-live="polite">
              <i class="ti ti-packages fs-1 text-primary" aria-hidden="true"></i>
              <div>
                <div class="small text-secondary">Sisa stok total <span class="badge bg-transparent text-secondary border ms-1" data-status-label></span></div>
                <strong data-sisa>–</strong>
                <div class="small text-secondary mt-1" id="stok-live-komp" hidden>Kompartemen dipilih: <strong class="text-body" data-sisa-komp>–</strong><span data-sisa-nanti hidden>, menjadi <strong class="text-body">–</strong></span></div>
              </div>
              <div class="ms-auto small text-secondary d-none d-sm-block text-end">Hanya info, stok kompartemen dicek ulang<br>saat data disimpan.</div>
            </div>
          </div>

          <div class="col-6 col-md-4">
            <label class="form-label" for="jumlah">Jumlah <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="jumlah" name="jumlah" class="form-control<?= $inv('jumlah') ?>" required inputmode="decimal" autocomplete="off"
                   data-decimal placeholder="mis. 60,00" value="<?= e(old('jumlah', $item['jumlah'])) ?>"<?= $aria('jumlah') ?>>
            <div class="form-hint mt-1">Koma untuk desimal (Ton).</div>
            <div class="text-warning small mt-1" id="jumlah-warning" hidden role="status"><i class="ti ti-alert-triangle me-1" aria-hidden="true"></i>Jumlah melebihi sisa stok.</div>
            <?= $ferr('jumlah') ?>
          </div>
          <div class="col-6 col-md-4">
            <label class="form-label" for="satuan">Satuan</label>
            <input type="text" id="satuan" class="form-control" readonly tabindex="-1" aria-readonly="true" value="" placeholder="otomatis">
          </div>
          <div class="col-12 col-md-4">
            <label class="form-label" for="jumlah_truk">Jumlah truk</label>
            <input type="number" id="jumlah_truk" name="jumlah_truk" class="form-control<?= $inv('jumlah_truk') ?>" min="0" step="1"
                   value="<?= e((string) old('jumlah_truk', $item['jumlah_truk'] ?? '0')) ?>"<?= $aria('jumlah_truk') ?>>
            <div class="form-hint mt-1">Isi 0 jika non-truk (mis. H2O2).</div>
            <?= $ferr('jumlah_truk') ?>
          </div>

          <div class="col-12 col-md-6">
            <label class="form-label" for="lokasi_id">Lokasi / tujuan <span class="req" aria-hidden="true">*</span></label>
            <select id="lokasi_id" name="lokasi_id" class="form-select<?= $inv('lokasi_id') ?>" required<?= $aria('lokasi_id') ?>>
              <option value="">Pilih lokasi</option>
              <?php foreach ($opsi_lokasi as $o): ?>
                <option value="<?= (int) $o['id'] ?>" data-wilayah="<?= e($o['wilayah'] ?? 'LAINNYA') ?>"
                        data-jenis="<?= (int) ($o['jenis_pupuk_id'] ?? 0) ?>"<?= $v_lokasi === (int) $o['id'] ? ' selected' : '' ?>>
                  <?= e((!empty($o['wilayah']) && $o['wilayah'] !== 'LAINNYA' ? '[' . $o['wilayah'] . '] ' : '') . $o['kode'] . ' - ' . $o['nama']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?= $ferr('lokasi_id') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="petugas">Petugas <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="petugas" name="petugas" class="form-control<?= $inv('petugas') ?>" required maxlength="100"
                   value="<?= e(old('petugas', $item['petugas'])) ?>" autocomplete="name"<?= $aria('petugas') ?>>
            <?= $ferr('petugas') ?>
          </div>
          <div class="col-12">
            <label class="form-label" for="keperluan">Keperluan <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="keperluan" name="keperluan" class="form-control<?= $inv('keperluan') ?>" required maxlength="255"
                   value="<?= e(old('keperluan', $item['keperluan'])) ?>" placeholder="mis. Pindah stok truk ke gudang Aceh"<?= $aria('keperluan') ?>>
            <?= $ferr('keperluan') ?>
          </div>
          <div class="col-12">
            <label class="form-label" for="keterangan">Keterangan <span class="text-secondary fw-normal">(opsional)</span></label>
            <textarea id="keterangan" name="keterangan" rows="3" class="form-control<?= $inv('keterangan') ?>"<?= $aria('keterangan') ?>><?= e(old('keterangan', $item['keterangan'])) ?></textarea>
            <?= $ferr('keterangan') ?>
          </div>
        </div>
      </div>
      <div class="card-footer d-flex flex-wrap gap-2 justify-content-end">
        <a href="<?= e(url('/pengeluaran')) ?>" class="btn">Batal</a>
        <button type="submit" class="btn btn-primary"><?= $mode === 'edit' ? 'Simpan perubahan' : 'Simpan pengeluaran' ?></button>
      </div>
    </form>
  </div>
</div>
