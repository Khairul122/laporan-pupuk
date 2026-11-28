<?php
/** Kontrak §3.3 v2 (kapal/show). Detail kapal, progress bar, input sesi muat live Kumulatif & Balance, riwayat sesi muat. */
require __DIR__ . '/../partials/form-helpers.php';
$isFin = ($kapal['status'] ?? '') === 'FINISHED';
$v_shift = (string) old('shift', $form_muat['shift'] ?? 'DAY');
$v_komp = (int) old('kompartemen_id', $form_muat['kompartemen_id'] ?? 0);
$opsi_shift = $opsi_shift ?? [['value' => 'DAY', 'label' => 'Day Shift'], ['value' => 'NIGHT', 'label' => 'Night Shift']];
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <a href="<?= e(url('/kapal')) ?>" class="btn"><i class="ti ti-arrow-left me-1" aria-hidden="true"></i>Kembali</a>
  <div class="me-auto"></div>
  <?php if (!empty($is_admin)): ?>
    <a href="<?= e(url('/kapal/' . (int) $kapal['id'] . '/edit')) ?>" class="btn"><i class="ti ti-pencil me-1" aria-hidden="true"></i>Edit kapal</a>
  <?php endif; ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-12 col-lg-7">
    <div class="card h-100">
      <div class="card-header">
        <div>
          <h2 class="card-title mb-1"><i class="ti ti-ship me-1" aria-hidden="true"></i><?= e($kapal['nama_kapal']) ?></h2>
          <div class="small text-secondary"><?= e($kapal['jenis_nama']) ?> · <?= e($kapal['dermaga']) ?></div>
        </div>
        <span class="badge ms-auto <?= $isFin ? 'bg-green-lt' : 'bg-amber-lt' ?>"><?= e($kapal['status']) ?></span>
      </div>
      <div class="card-body">
        <div class="row g-3 mb-3">
          <div class="col-6 col-sm-4">
            <div class="small text-secondary">Gudang tujuan</div>
            <div class="fw-semibold"><?= e($kapal['gudang_tujuan']) ?></div>
          </div>
          <div class="col-6 col-sm-4">
            <div class="small text-secondary">Tanggal mulai</div>
            <div class="fw-semibold"><?= e($kapal['tanggal_mulai_fmt']) ?></div>
          </div>
          <div class="col-6 col-sm-4">
            <div class="small text-secondary">Tanggal selesai</div>
            <div class="fw-semibold"><?= !empty($kapal['tanggal_selesai_fmt']) ? e($kapal['tanggal_selesai_fmt']) : '–' ?></div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="small text-secondary">Party (Target)</div>
            <div class="fw-bold fs-4 num"><?= e($kapal['party_fmt']) ?> Ton</div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="small text-secondary">Muat awal</div>
            <div class="fw-semibold num"><?= e($kapal['muat_awal_fmt']) ?> Ton</div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="small text-secondary">Kumulatif</div>
            <div class="fw-bold fs-4 text-primary num"><?= e($kapal['kumulatif_fmt']) ?> Ton</div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="small text-secondary">Balance</div>
            <div class="fw-bold fs-4 num <?= (float) $kapal['balance'] <= 0 ? 'text-success' : '' ?>"><?= e($kapal['balance_fmt']) ?> Ton</div>
          </div>
        </div>
        <div class="d-flex justify-content-between small mb-1">
          <span class="text-secondary">Progres pemuatan</span>
          <span class="fw-semibold num"><?= (int) $kapal['persen'] ?>%</span>
        </div>
        <div class="progress progress-md">
          <div class="progress-bar <?= $isFin ? 'bg-success' : 'bg-primary' ?>" style="width: <?= (int) $kapal['persen'] ?>%" role="progressbar" aria-valuenow="<?= (int) $kapal['persen'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-5">
    <?php require __DIR__ . '/../partials/form-errors.php'; ?>
    <form method="post" action="<?= e($form_muat['action_url']) ?>" class="card h-100" novalidate data-once
          data-kapal-calc="true"
          data-kapal-party="<?= e($kapal['party_ton']) ?>"
          data-kapal-kumulatif-base="<?= e($kapal['kumulatif']) ?>">
      <?= $csrf_field ?>
      <div class="card-header"><h2 class="card-title"><i class="ti ti-anchor" aria-hidden="true"></i>Catat sesi muat</h2></div>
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
                <span class="text-secondary">Proyeksi Kumulatif:</span>
                <strong data-kapal-proj-kumulatif><?= e($kapal['kumulatif_fmt']) ?> Ton</strong>
              </div>
              <div class="d-flex justify-content-between small mt-1">
                <span class="text-secondary">Proyeksi Balance:</span>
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
        <button type="submit" class="btn btn-primary w-100"><i class="ti ti-device-floppy me-1" aria-hidden="true"></i>Simpan sesi muat</button>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header"><h2 class="card-title"><i class="ti ti-history" aria-hidden="true"></i>Riwayat sesi muat</h2></div>
  <?php if ($muat_rows): ?>
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-hover table-mobile-cards">
      <caption class="visually-hidden">Riwayat sesi muat kapal</caption>
      <thead>
        <tr>
          <th scope="col">Tanggal &amp; Shift</th>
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
          <tr>
            <td data-label="Tanggal &amp; Shift" class="text-nowrap">
              <div><?= e($m['tanggal_fmt']) ?></div>
              <span class="badge <?= $m['shift'] === 'NIGHT' ? 'bg-indigo-lt' : 'bg-amber-lt' ?> mt-1"><?= e($m['shift_label']) ?></span>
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
