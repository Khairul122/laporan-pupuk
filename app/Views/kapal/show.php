<?php
require __DIR__ . '/../partials/form-helpers.php';
$isFin = ($kapal['status'] ?? '') === 'FINISHED';
$v_shift = (string) old('shift', $form_muat['shift'] ?? 'DAY');
$v_komp = (int) old('kompartemen_id', $form_muat['kompartemen_id'] ?? 0);
$opsi_shift = $opsi_shift ?? [['value' => 'DAY', 'label' => 'Day Shift'], ['value' => 'NIGHT', 'label' => 'Swing Shift']];
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <a href="<?= e(url('/kapal')) ?>" class="btn">Kembali</a>
  <div class="me-auto"></div>
  <?php if (!empty($is_admin)): ?>
    <a href="<?= e(url('/kapal/' . (int) $kapal['id'] . '/edit')) ?>" class="btn"><i class="ti ti-pencil me-1" aria-hidden="true"></i>Edit kapal</a>
  <?php endif; ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-12 col-lg-7 d-flex flex-column gap-3">
    <section class="lp-kapal" aria-label="Ringkasan kapal">
      <div class="lp-kapal-kepala">
        <div><h2 class="lp-kapal-nama text-white m-0"><?= e($kapal['jenis_nama']) ?></h2><small><?= e($kapal['dermaga']) ?></small></div>
        <div class="text-end"><div class="lp-kapal-persen"><?= (int) $kapal['persen'] ?>%</div><small><?= $isFin ? 'Selesai dimuat' : 'Sedang dimuat' ?></small></div>
      </div>
      <dl>
        <div><dt>Gudang tujuan</dt><dd><?= e($kapal['gudang_tujuan']) ?></dd></div>
        <div><dt>Mulai</dt><dd><?= e($kapal['tanggal_mulai_fmt']) ?></dd></div>
        <div><dt>Selesai</dt><dd><?= !empty($kapal['tanggal_selesai_fmt']) ? e($kapal['tanggal_selesai_fmt']) : 'Belum' ?></dd></div>
      </dl>
      <?php $palka_persen = $kapal['persen']; require __DIR__ . '/../partials/gambar-kapal.php'; ?>
    </section>
    <div class="row g-3">
      <?php foreach ([['Party (target)', 'party_fmt'], ['Muat awal', 'muat_awal_fmt'], ['Kumulatif', 'kumulatif_fmt'], ['Balance', 'balance_fmt']] as [$label, $kunci]): ?>
        <div class="col-6"><?php $stat = ['label' => $label, 'value' => $kapal[$kunci], 'unit' => 'Ton']; require __DIR__ . '/../partials/stat-card.php'; ?></div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="col-12 col-lg-5">
    <?php require __DIR__ . '/../partials/form-errors.php'; ?>
    <form method="post" action="<?= e($form_muat['action_url']) ?>" class="card h-100" novalidate data-once
          data-kapal-calc="true"
          data-kapal-party="<?= e($kapal['party_ton']) ?>"
          data-kapal-kumulatif-base="<?= e($kapal['kumulatif']) ?>">
      <?= $csrf_field ?>
      <div class="card-header"><h2 class="card-title">Catat sesi muat</h2></div>
      <div class="card-body">
        <?php if ($isFin): ?>
          <div class="text-secondary">Pengapalan ini sudah berstatus <strong>FINISHED</strong> (target party terpenuhi).</div>
        <?php else: ?>
        <div class="row g-3">
          <div class="col-6">
            <label class="form-label" for="tanggal">Tanggal <span class="req" aria-hidden="true">*</span></label>
            <input type="date" id="tanggal" name="tanggal" class="form-control<?= $inv('tanggal') ?>" required
                   value="<?= e(old('tanggal', $form_muat['tanggal'])) ?>" max="<?= e($form_muat['tanggal_max']) ?>"
                   <?= !empty($form_muat['tanggal_terkunci']) ? 'readonly aria-readonly="true"' : '' ?><?= $aria('tanggal') ?>>
            <?= $ferr('tanggal') ?>
          </div>
          <div class="col-6">
            <label class="form-label" for="shift">Shift <span class="req" aria-hidden="true">*</span></label>
            <select id="shift" name="shift" class="form-select<?= $inv('shift') ?>" required<?= $aria('shift') ?>>
              <?php foreach ($opsi_shift as $s): ?>
                <option value="<?= e($s['value']) ?>"<?= $v_shift === $s['value'] ? ' selected' : '' ?>><?= e($s['label']) ?></option>
              <?php endforeach; ?>
            </select>
            <?= $ferr('shift') ?>
          </div>
          <div class="col-12">
            <label class="form-label" for="kompartemen_id">Kompartemen asal <span class="req" aria-hidden="true">*</span></label>
            <select id="kompartemen_id" name="kompartemen_id" class="form-select<?= $inv('kompartemen_id') ?>" required<?= $aria('kompartemen_id') ?>>
              <?php foreach ($opsi_kompartemen as $k): ?>
                <option value="<?= (int) $k['id'] ?>"<?= $v_komp === (int) $k['id'] ? ' selected' : '' ?>>
                  <?= e($k['nama'] . ' (Sisa: ' . $k['sisa_fmt'] . ' Ton)') ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?= $ferr('kompartemen_id') ?>
          </div>
          <div class="col-6">
            <label class="form-label" for="muat_ton">Muat (Ton) <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="muat_ton" name="muat_ton" class="form-control<?= $inv('muat_ton') ?>" required inputmode="decimal" data-decimal autocomplete="off"
                   placeholder="mis. 920,75" value="<?= e(old('muat_ton', $form_muat['muat_ton'])) ?>"<?= $aria('muat_ton') ?>>
            <?= $ferr('muat_ton') ?>
          </div>
          <div class="col-6">
            <label class="form-label" for="petugas">Petugas <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="petugas" name="petugas" class="form-control<?= $inv('petugas') ?>" required maxlength="100"
                   value="<?= e(old('petugas', $form_muat['petugas'])) ?>"<?= $aria('petugas') ?>>
            <?= $ferr('petugas') ?>
          </div>
          <div class="col-12">
            <div class="lp-stok-live py-2 px-3">
              <div class="d-flex justify-content-between small">
                <span class="text-secondary">Proyeksi kumulatif</span>
                <strong data-kapal-proj-kumulatif><?= e($kapal['kumulatif_fmt']) ?> Ton</strong>
              </div>
              <div class="d-flex justify-content-between small mt-1">
                <span class="text-secondary">Proyeksi balance</span>
                <strong data-kapal-proj-balance><?= e($kapal['balance_fmt']) ?> Ton</strong>
              </div>
              <div class="text-danger small mt-1" data-kapal-proj-warning hidden>
                <i class="ti ti-alert-triangle me-1" aria-hidden="true"></i>Jumlah muat melebihi target Party kapal.
              </div>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label" for="keterangan">Keterangan <span class="text-secondary fw-normal">(opsional)</span></label>
            <input type="text" id="keterangan" name="keterangan" class="form-control" maxlength="255" value="<?= e(old('keterangan', $form_muat['keterangan'])) ?>">
          </div>
        </div>
        <?php endif; ?>
      </div>
      <?php if (!$isFin): ?>
      <div class="card-footer d-flex justify-content-end">
        <button type="submit" class="btn btn-primary w-100">Simpan sesi muat</button>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header"><h2 class="card-title">Riwayat sesi muat</h2></div>
  <?php if ($muat_rows): ?>
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-hover table-mobile-cards">
      <caption class="visually-hidden">Riwayat sesi muat kapal</caption>
      <thead>
        <tr>
          <th scope="col">Tanggal &amp; shift</th>
          <th scope="col">Kompartemen</th>
          <th scope="col" class="text-end">Muat (Ton)</th>
          <th scope="col">Petugas</th>
          <th scope="col">Keterangan</th>
          <th scope="col">Dicatat oleh</th>
          <th scope="col" class="w-1"><span class="visually-hidden">Aksi</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($muat_rows as $m): ?>
          <tr<?= baris_baru((int) $m['id']) ?>>
            <td data-label="Tanggal &amp; shift" class="text-nowrap">
              <div><?= e($m['tanggal_fmt']) ?></div>
              <span class="badge lp-badge-netral mt-1"><?= e($m['shift_label']) ?></span>
            </td>
            <td data-label="Kompartemen"><?= e($m['kompartemen_nama']) ?></td>
            <td data-label="Muat" class="num fw-semibold"><?= e($m['muat_fmt']) ?> Ton</td>
            <td data-label="Petugas"><?= e($m['petugas']) ?></td>
            <td data-label="Keterangan" class="small text-secondary"><?= e($m['keterangan'] ?? '') ?></td>
            <td data-label="Dicatat oleh" class="small text-secondary"><?= e($m['dibuat_oleh']) ?></td>
            <td class="td-actions text-nowrap">
              <?php if (!empty($m['can_delete'])): ?>
                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" data-bs-toggle="modal" data-bs-target="#modal-confirm-delete"
                        data-action="<?= e(url('/kapal/muat/' . (int) $m['id'] . '/delete')) ?>"
                        data-message="<?= e('Sesi muat ' . $m['muat_fmt'] . ' Ton (' . $m['tanggal_fmt'] . ' ' . $m['shift_label'] . ') akan dihapus dan stok kompartemen dikembalikan.') ?>"
                        aria-label="Hapus sesi muat" title="Hapus"><i class="ti ti-trash" aria-hidden="true"></i></button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div class="card-body"><?php $empty = ['icon' => 'ti ti-anchor-off', 'title' => 'Belum ada sesi muat', 'text' => 'Catat sesi muat pertama pada formulir di atas.']; require __DIR__ . '/../partials/empty-state.php'; ?></div>
  <?php endif; ?>
</div>
