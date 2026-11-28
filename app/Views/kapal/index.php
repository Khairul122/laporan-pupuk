<?php
/** Kontrak §3.3 v2 (kapal/index). */
$f_status = (string) ($filter['status'] ?? '');
$f_q = (string) ($filter['q'] ?? '');
$f_active = $f_status !== '' || $f_q !== '';
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <p class="text-secondary m-0 me-auto">Pantau pengapalan PDS via kapal, progres muat harian, kumulatif, dan sisa balance muatan.</p>
  <?php if (!empty($is_admin)): ?>
    <a href="<?= e(url('/kapal/create')) ?>" class="btn btn-primary"><i class="ti ti-plus me-1" aria-hidden="true"></i>Tambah pengapalan</a>
  <?php endif; ?>
</div>

<form method="get" action="<?= e(url('/kapal')) ?>" class="card lp-filter mb-3" role="search" aria-label="Filter loading kapal">
  <div class="card-body">
    <div class="row g-3 align-items-end">
      <div class="col-12 col-md-4">
        <label class="form-label" for="f-status">Status</label>
        <select id="f-status" name="status" class="form-select">
          <option value="">Semua status</option>
          <option value="CONTINUED"<?= $f_status === 'CONTINUED' ? ' selected' : '' ?>>CONTINUED (Berjalan)</option>
          <option value="FINISHED"<?= $f_status === 'FINISHED' ? ' selected' : '' ?>>FINISHED (Selesai)</option>
        </select>
      </div>
      <div class="col-12 col-md-5">
        <label class="form-label" for="f-q">Cari kapal / gudang tujuan</label>
        <div class="input-icon">
          <span class="input-icon-addon"><i class="ti ti-search" aria-hidden="true"></i></span>
          <input type="search" id="f-q" name="q" class="form-control" value="<?= e($f_q) ?>" placeholder="Nama kapal, tujuan, dermaga…">
        </div>
      </div>
      <div class="col-12 col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-fill"><i class="ti ti-filter me-1" aria-hidden="true"></i>Terapkan</button>
        <?php if ($f_active): ?>
          <a href="<?= e(url('/kapal')) ?>" class="btn" aria-label="Hapus filter"><i class="ti ti-x" aria-hidden="true"></i></a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</form>

<div class="card">
  <?php if ($rows): ?>
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-hover table-mobile-cards">
      <caption class="visually-hidden">Daftar loading kapal</caption>
      <thead>
        <tr>
          <th scope="col">Kapal &amp; Tujuan</th>
          <th scope="col">Produk</th>
          <th scope="col" class="text-end">Party (Ton)</th>
          <th scope="col" class="text-end">Kumulatif</th>
          <th scope="col" class="text-end">Balance</th>
          <th scope="col" style="min-width:130px">Progres</th>
          <th scope="col">Status</th>
          <th scope="col" class="w-1"><span class="visually-hidden">Aksi</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <?php $isFin = ($r['status'] ?? '') === 'FINISHED'; ?>
          <tr>
            <td data-label="Kapal &amp; Tujuan">
              <a href="<?= e(url('/kapal/' . (int) $r['id'])) ?>" class="fw-semibold text-reset"><?= e($r['nama_kapal']) ?></a>
              <div class="small text-secondary"><?= e($r['gudang_tujuan']) ?></div>
              <div class="small text-secondary"><?= e($r['dermaga']) ?> · Mulai <?= e($r['tanggal_mulai_fmt']) ?></div>
            </td>
            <td data-label="Produk">
              <span class="badge bg-primary-lt"><?= e($r['jenis_kode']) ?></span>
            </td>
            <td data-label="Party" class="num fw-semibold"><?= e($r['party_fmt']) ?></td>
            <td data-label="Kumulatif" class="num"><?= e($r['kumulatif_fmt']) ?></td>
            <td data-label="Balance" class="num fw-semibold <?= (float) $r['balance'] <= 0 ? 'text-success' : 'text-body' ?>"><?= e($r['balance_fmt']) ?></td>
            <td data-label="Progres">
              <div class="d-flex align-items-center gap-2">
                <div class="progress progress-sm flex-fill" style="min-width:72px">
                  <div class="progress-bar <?= $isFin ? 'bg-success' : 'bg-primary' ?>" style="width: <?= (int) $r['persen'] ?>%" role="progressbar" aria-valuenow="<?= (int) $r['persen'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <span class="small text-secondary num"><?= (int) $r['persen'] ?>%</span>
              </div>
            </td>
            <td data-label="Status">
              <span class="badge <?= $isFin ? 'bg-green-lt' : 'bg-amber-lt' ?>"><?= e($r['status']) ?></span>
            </td>
            <td class="td-actions text-nowrap">
              <a href="<?= e(url('/kapal/' . (int) $r['id'])) ?>" class="btn btn-sm btn-primary">
                <i class="ti ti-ship me-1" aria-hidden="true"></i>Detail &amp; Muat
              </a>
              <?php if (!empty($r['can_edit'])): ?>
                <a href="<?= e(url('/kapal/' . (int) $r['id'] . '/edit')) ?>" class="btn btn-sm btn-icon btn-ghost-primary" aria-label="Ubah <?= e($r['nama_kapal']) ?>" title="Ubah"><i class="ti ti-pencil" aria-hidden="true"></i></a>
                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" data-bs-toggle="modal" data-bs-target="#modal-confirm-delete"
                        data-action="<?= e(url('/kapal/' . (int) $r['id'] . '/delete')) ?>"
                        data-message="<?= e('Data pengapalan ' . $r['nama_kapal'] . ' akan dihapus.') ?>"
                        aria-label="Hapus <?= e($r['nama_kapal']) ?>" title="Hapus"><i class="ti ti-trash" aria-hidden="true"></i></button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div class="card-body">
      <?php
      $empty = ['icon' => 'ti ti-ship', 'title' => 'Belum ada data loading kapal', 'text' => 'Tambahkan pengapalan baru untuk mulai mencatat sesi muat harian kapal.'];
      if (!empty($is_admin)) {
          $empty['action_url'] = url('/kapal/create');
          $empty['action_label'] = 'Tambah pengapalan';
      }
      require __DIR__ . '/../partials/empty-state.php';
      ?>
    </div>
  <?php endif; ?>
</div>
