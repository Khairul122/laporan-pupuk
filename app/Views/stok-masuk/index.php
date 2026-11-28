<?php
/** Kontrak §3.5 + §3.1 v2 (index). Admin saja. */
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <p class="text-secondary m-0 me-auto">Penerimaan pupuk ke gudang/tangki per shift dan kompartemen. Perubahan ditolak bila membuat sisa stok minus.</p>
  <a href="<?= e(url('/stok-masuk/create')) ?>" class="btn btn-primary"><i class="ti ti-plus me-1" aria-hidden="true"></i>Tambah stok masuk</a>
</div>

<form method="get" action="<?= e(url('/stok-masuk')) ?>" class="card lp-filter mb-3" role="search" aria-label="Filter stok masuk">
  <div class="card-body">
    <div class="row g-3 align-items-end">
      <div class="col-6 col-md-3"><label class="form-label" for="f-mulai">Dari tanggal</label><input type="date" id="f-mulai" name="mulai" class="form-control" value="<?= e($filter['mulai'] ?? '') ?>"></div>
      <div class="col-6 col-md-3"><label class="form-label" for="f-selesai">Sampai tanggal</label><input type="date" id="f-selesai" name="selesai" class="form-control" value="<?= e($filter['selesai'] ?? '') ?>"></div>
      <div class="col-12 col-md-3">
        <label class="form-label" for="f-jenis">Jenis pupuk</label>
        <select id="f-jenis" name="jenis_pupuk_id" class="form-select">
          <option value="">Semua jenis</option>
          <?php foreach ($opsi_jenis as $o): ?>
            <option value="<?= (int) $o['id'] ?>"<?= (int) ($filter['jenis_pupuk_id'] ?? 0) === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['kode'] . ' — ' . $o['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-fill"><i class="ti ti-filter me-1" aria-hidden="true"></i>Terapkan</button>
        <a href="<?= e(url('/stok-masuk')) ?>" class="btn" aria-label="Hapus filter"><i class="ti ti-x" aria-hidden="true"></i></a>
      </div>
    </div>
  </div>
</form>

<div class="card">
  <?php if ($rows): ?>
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-hover table-mobile-cards">
      <caption class="visually-hidden">Daftar stok masuk</caption>
      <thead>
        <tr>
          <th scope="col">Tanggal &amp; Shift</th>
          <th scope="col">No. bukti</th>
          <th scope="col">Jenis &amp; Kompartemen</th>
          <th scope="col" class="text-end">Jumlah</th>
          <th scope="col">Sumber</th>
          <th scope="col">Keterangan</th>
          <th scope="col">Dicatat oleh</th>
          <th scope="col" class="w-1"><span class="visually-hidden">Aksi</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <?php $shiftCode = $r['shift'] ?? 'DAY'; ?>
          <tr>
            <td data-label="Tanggal &amp; Shift" class="text-nowrap">
              <div><?= e($r['tanggal_fmt']) ?></div>
              <span class="badge <?= $shiftCode === 'NIGHT' ? 'bg-indigo-lt' : 'bg-amber-lt' ?> mt-1"><?= e($r['shift_label'] ?? ($shiftCode === 'NIGHT' ? 'Night Shift' : 'Day Shift')) ?></span>
            </td>
            <td data-label="No. bukti"><?= $r['nomor_bukti'] !== null && $r['nomor_bukti'] !== '' ? e($r['nomor_bukti']) : '<span class="text-secondary">–</span>' ?></td>
            <td data-label="Jenis &amp; Kompartemen">
              <div><span class="lp-dot" style="--jenis: <?= e($r['warna']) ?>" aria-hidden="true"></span><?= e($r['jenis_nama']) ?></div>
              <?php if (!empty($r['kompartemen_nama'])): ?>
                <div class="small text-secondary mt-1"><i class="ti ti-box me-1" aria-hidden="true"></i><?= e($r['kompartemen_nama']) ?></div>
              <?php endif; ?>
            </td>
            <td data-label="Jumlah" class="num fw-semibold text-success">+<?= e($r['jumlah_fmt']) ?> <span class="text-secondary fw-normal"><?= e($r['satuan']) ?></span></td>
            <td data-label="Sumber"><?= e($r['sumber'] ?? '–') ?></td>
            <td data-label="Keterangan" class="text-wrap small text-secondary"><?= e($r['keterangan'] ?? '') ?></td>
            <td data-label="Dicatat oleh"><?= e($r['dibuat_oleh']) ?></td>
            <td class="td-actions text-nowrap">
              <a href="<?= e(url('/stok-masuk/' . (int) $r['id'] . '/edit')) ?>" class="btn btn-sm btn-icon btn-ghost-primary" aria-label="Ubah stok masuk <?= e($r['tanggal_fmt']) ?>" title="Ubah"><i class="ti ti-pencil" aria-hidden="true"></i></a>
              <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" data-bs-toggle="modal" data-bs-target="#modal-confirm-delete"
                      data-action="<?= e(url('/stok-masuk/' . (int) $r['id'] . '/delete')) ?>"
                      data-message="<?= e('Stok masuk ' . $r['jenis_nama'] . ' ' . $r['jumlah_fmt'] . ' ' . $r['satuan'] . ' (' . $r['tanggal_fmt'] . ') akan dihapus. Ditolak bila membuat stok minus.') ?>"
                      aria-label="Hapus stok masuk <?= e($r['tanggal_fmt']) ?>" title="Hapus"><i class="ti ti-trash" aria-hidden="true"></i></button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php require __DIR__ . '/../partials/pagination.php'; ?>
  <?php else: ?>
    <div class="card-body"><?php $empty = ['icon' => 'ti ti-package-import', 'title' => 'Belum ada stok masuk', 'text' => 'Catat penerimaan pupuk agar sisa stok bertambah.', 'action_url' => url('/stok-masuk/create'), 'action_label' => 'Tambah stok masuk']; require __DIR__ . '/../partials/empty-state.php'; ?></div>
  <?php endif; ?>
</div>
