<?php
/** Kontrak §3.6 v2 (stok/index). */
$status_label = ['aman' => 'Aman', 'menipis' => 'Menipis', 'habis' => 'Habis'];
$status_badge = ['aman' => 'bg-green-lt', 'menipis' => 'bg-yellow-lt', 'habis' => 'bg-red-lt'];
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <p class="text-secondary m-0 me-auto">Sisa stok dihitung dari total masuk dikurangi total keluar dan dirinci per kompartemen/tangki.</p>
  <?php if ($is_admin): ?>
    <a href="<?= e(url('/stok/kartu')) ?>" class="btn"><i class="ti ti-list-details me-1" aria-hidden="true"></i>Kartu stok</a>
    <a href="<?= e(url('/stok-masuk/create')) ?>" class="btn btn-primary"><i class="ti ti-package-import me-1" aria-hidden="true"></i>Tambah stok masuk</a>
  <?php endif; ?>
</div>

<div class="card">
  <?php if ($stok_rows): ?>
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-hover table-mobile-cards">
      <caption class="visually-hidden">Ringkasan stok per jenis pupuk</caption>
      <thead><tr><th scope="col">Jenis pupuk &amp; Kompartemen</th><th scope="col" class="text-end">Total masuk</th><th scope="col" class="text-end">Total keluar</th><th scope="col" class="text-end">Sisa</th><th scope="col" class="text-end">Minimum</th><th scope="col">Status</th><?php if ($is_admin): ?><th scope="col" class="w-1"><span class="visually-hidden">Aksi</span></th><?php endif; ?></tr></thead>
      <tbody>
        <?php foreach ($stok_rows as $s): ?>
          <tr class="<?= $s['is_active'] ? '' : 'opacity-75' ?>">
            <td data-label="Jenis">
              <div>
                <span class="lp-dot" style="--jenis: <?= e($s['warna']) ?>" aria-hidden="true"></span><strong><?= e($s['kode']) ?></strong> <?= e($s['nama']) ?>
                <?php if (!$s['is_active']): ?><span class="badge bg-secondary-lt ms-1">Nonaktif</span><?php endif; ?>
              </div>
              <?php if (!empty($s['kompartemen'])): ?>
                <div class="d-flex flex-wrap gap-1 mt-2">
                  <?php foreach ($s['kompartemen'] as $k): ?>
                    <span class="badge bg-secondary-lt fw-normal">
                      <?= e($k['nama']) ?>: <strong class="ms-1"><?= e($k['sisa_fmt']) ?></strong>
                    </span>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </td>
            <td data-label="Total masuk" class="num"><?= e($s['total_masuk_fmt']) ?> <?= e($s['satuan']) ?></td>
            <td data-label="Total keluar" class="num"><?= e($s['total_keluar_fmt']) ?> <?= e($s['satuan']) ?></td>
            <td data-label="Sisa" class="num fw-bold fs-3"><?= e($s['sisa_fmt']) ?> <span class="fs-5 fw-normal text-secondary"><?= e($s['satuan']) ?></span></td>
            <td data-label="Minimum" class="num text-secondary"><?= e($s['stok_minimum_fmt']) ?> <?= e($s['satuan']) ?></td>
            <td data-label="Status"><span class="badge <?= $status_badge[$s['status']] ?>"><i class="ti ti-<?= $s['status'] === 'aman' ? 'circle-check' : 'alert-triangle' ?> me-1" aria-hidden="true"></i><?= $status_label[$s['status']] ?></span></td>
            <?php if ($is_admin): ?>
              <td class="td-actions"><a class="btn btn-sm" href="<?= e(url('/stok/kartu?jenis=' . (int) $s['jenis_pupuk_id'])) ?>">Kartu stok</a></td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div class="card-body"><?php $empty = ['icon' => 'ti ti-packages', 'title' => 'Belum ada jenis pupuk']; require __DIR__ . '/../partials/empty-state.php'; ?></div>
  <?php endif; ?>
</div>
