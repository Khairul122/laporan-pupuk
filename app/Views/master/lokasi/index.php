<?php
$base = '/master/' . $resource;
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <p class="text-secondary m-0 me-auto">Data yang sudah dipakai transaksi tidak bisa dihapus, nonaktifkan saja agar tidak muncul di form input</p>
  <a href="<?= e(url($base . '/create')) ?>" class="btn btn-primary"><i class="ti ti-plus me-1" aria-hidden="true"></i>Tambah lokasi/blok</a>
</div>
<div class="card">
  <?php if ($rows): ?>
  <div class="lp-alat"><?php $alat_target = '#tabel-lokasi'; $alat_label = 'Cari lokasi atau wilayah'; require __DIR__ . '/../../partials/cari-tabel.php'; ?></div>
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-hover table-mobile-cards" id="tabel-lokasi">
      <caption class="visually-hidden">Daftar lokasi/blok</caption>
      <thead>
        <tr>
          <th scope="col">Kode</th>
          <th scope="col">Nama</th>
          <th scope="col">Wilayah</th>
          <th scope="col">Produk</th>
          <th scope="col" class="text-end">Urutan</th>
          <th scope="col">Status</th>
          <th scope="col" class="w-1"><span class="visually-hidden">Aksi</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr class="<?= !$r['is_active'] ? 'opacity-75' : '' ?>">
            <td data-label="Kode"><span class="fw-semibold"><?= e($r['kode']) ?></span></td>
            <td data-label="Nama">
              <?= e($r['nama']) ?>
              <?php if (!empty($r['keterangan'])): ?><div class="small text-secondary"><?= e($r['keterangan']) ?></div><?php endif; ?>
              <?php if (!empty($r['dipakai'])): ?><span class="badge bg-azure-lt ms-1" title="Sudah dipakai transaksi">Dipakai</span><?php endif; ?>
            </td>
            <td data-label="Wilayah"><span class="badge bg-secondary-lt"><?= e($r['wilayah'] ?? 'LAINNYA') ?></span></td>
            <td data-label="Produk"><?= !empty($r['jenis_kode']) ? e($r['jenis_kode']) : '<span class="text-secondary">Semua</span>' ?></td>
            <td data-label="Urutan" class="num"><?= (int) ($r['urutan_tampil'] ?? 100) ?></td>
            <td data-label="Status"><?= $r['is_active'] ? '<span class="badge bg-green-lt">Aktif</span>' : '<span class="badge bg-secondary-lt">Nonaktif</span>' ?></td>
            <td class="td-actions text-nowrap">
              <a href="<?= e(url($base . '/' . (int) $r['id'] . '/edit')) ?>" class="btn btn-sm btn-icon btn-ghost-primary" aria-label="Ubah <?= e($r['nama']) ?>" title="Ubah"><i class="ti ti-pencil" aria-hidden="true"></i></a>
              <form method="post" action="<?= e(url($base . '/' . (int) $r['id'] . '/toggle')) ?>" class="d-inline">
                <?= $csrf_field ?>
                <button type="submit" class="btn btn-sm btn-icon btn-ghost-<?= $r['is_active'] ? 'warning' : 'success' ?>" aria-label="<?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?> <?= e($r['nama']) ?>" title="<?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
                  <i class="ti ti-<?= $r['is_active'] ? 'toggle-right' : 'toggle-left' ?>" aria-hidden="true"></i>
                </button>
              </form>
              <?php if (empty($r['dipakai'])): ?>
                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" data-bs-toggle="modal" data-bs-target="#modal-confirm-delete"
                        data-action="<?= e(url($base . '/' . (int) $r['id'] . '/delete')) ?>" data-message="<?= e('Lokasi/blok "' . $r['nama'] . '" akan dihapus permanen.') ?>"
                        aria-label="Hapus <?= e($r['nama']) ?>" title="Hapus"><i class="ti ti-trash" aria-hidden="true"></i></button>
              <?php else: ?>
                <span class="btn btn-sm btn-icon disabled border-0" title="Sudah dipakai, tidak bisa dihapus" aria-hidden="true"><i class="ti ti-trash-off"></i></span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div class="card-body"><?php $empty = ['icon' => 'ti ti-map-pin', 'title' => 'Belum ada data lokasi/blok', 'action_url' => url($base . '/create'), 'action_label' => 'Tambah lokasi/blok']; require __DIR__ . '/../partials/empty-state.php'; ?></div>
  <?php endif; ?>
</div>
