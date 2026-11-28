<?php
/**
 * Daftar master bersama (kontrak §3.7). Butuh $rows, $resource, $csrf_field.
 * Set sebelum include: $master = ['label'=>'Jenis pupuk', 'icon'=>'ti ti-…', 'has_active'=>bool, 'extra'=>bool (kolom jenis pupuk)]
 */
$base = '/master/' . $resource;
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <p class="text-secondary m-0 me-auto">Data yang sudah dipakai transaksi tidak bisa dihapus<?= $master['has_active'] ? ' — nonaktifkan saja agar tidak muncul di form input' : '' ?>.</p>
  <a href="<?= e(url($base . '/create')) ?>" class="btn btn-primary"><i class="ti ti-plus me-1" aria-hidden="true"></i>Tambah <?= e(strtolower($master['label'])) ?></a>
</div>
<div class="card">
  <?php if ($rows): ?>
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-hover table-mobile-cards">
      <caption class="visually-hidden">Daftar <?= e($master['label']) ?></caption>
      <thead>
        <tr>
          <th scope="col">Kode</th><th scope="col">Nama</th>
          <?php if ($master['extra']): ?><th scope="col">Satuan</th><th scope="col" class="text-end">Stok minimum</th><?php endif; ?>
          <?php if ($master['has_active']): ?><th scope="col">Status</th><?php endif; ?>
          <th scope="col" class="w-1"><span class="visually-hidden">Aksi</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr class="<?= ($master['has_active'] && !$r['is_active']) ? 'opacity-75' : '' ?>">
            <td data-label="Kode">
              <?php if ($master['extra']): ?>
                <span class="badge lp-jenis-badge" style="--jenis: <?= e($r['warna'] ?? '#0e7a5f') ?>"><?= e($r['kode']) ?></span>
              <?php else: ?>
                <span class="fw-semibold"><?= e($r['kode']) ?></span>
              <?php endif; ?>
            </td>
            <td data-label="Nama">
              <?= e($r['nama']) ?>
              <?php if (!empty($r['keterangan'])): ?><div class="small text-secondary"><?= e($r['keterangan']) ?></div><?php endif; ?>
              <?php if ($r['dipakai']): ?><span class="badge bg-azure-lt ms-1" title="Sudah dipakai transaksi">Dipakai</span><?php endif; ?>
            </td>
            <?php if ($master['extra']): ?>
              <td data-label="Satuan"><?= e($r['satuan'] ?? '') ?></td>
              <td data-label="Stok minimum" class="num"><?= e($r['stok_minimum_fmt'] ?? '') ?></td>
            <?php endif; ?>
            <?php if ($master['has_active']): ?>
              <td data-label="Status"><?= $r['is_active'] ? '<span class="badge bg-green-lt">Aktif</span>' : '<span class="badge bg-secondary-lt">Nonaktif</span>' ?></td>
            <?php endif; ?>
            <td class="td-actions text-nowrap">
              <a href="<?= e(url($base . '/' . (int) $r['id'] . '/edit')) ?>" class="btn btn-sm btn-icon btn-ghost-primary" aria-label="Ubah <?= e($r['nama']) ?>" title="Ubah"><i class="ti ti-pencil" aria-hidden="true"></i></a>
              <?php if ($master['has_active']): ?>
                <form method="post" action="<?= e(url($base . '/' . (int) $r['id'] . '/toggle')) ?>" class="d-inline">
                  <?= $csrf_field ?>
                  <button type="submit" class="btn btn-sm btn-icon btn-ghost-<?= $r['is_active'] ? 'warning' : 'success' ?>" aria-label="<?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?> <?= e($r['nama']) ?>" title="<?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
                    <i class="ti ti-<?= $r['is_active'] ? 'toggle-right' : 'toggle-left' ?>" aria-hidden="true"></i>
                  </button>
                </form>
              <?php endif; ?>
              <?php if (!$r['dipakai']): ?>
                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" data-bs-toggle="modal" data-bs-target="#modal-confirm-delete"
                        data-action="<?= e(url($base . '/' . (int) $r['id'] . '/delete')) ?>" data-message="<?= e($master['label'] . ' "' . $r['nama'] . '" akan dihapus permanen.') ?>"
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
    <div class="card-body"><?php $empty = ['icon' => $master['icon'], 'title' => 'Belum ada data ' . strtolower($master['label']), 'action_url' => url($base . '/create'), 'action_label' => 'Tambah ' . strtolower($master['label'])]; require __DIR__ . '/../partials/empty-state.php'; ?></div>
  <?php endif; ?>
</div>
