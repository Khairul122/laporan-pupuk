<?php
$export_query = http_build_query(array_filter($filter, fn($v) => $v !== null && $v !== ''));
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <p class="text-secondary m-0 me-auto">Stok keluar, terbaru di atas</p>
  <?php if (!empty($filter['shift']) && !empty($filter['mulai']) && $filter['mulai'] === $filter['selesai']): ?>
    <a href="<?= e(url('/laporan/pdf') . '?' . http_build_query(['jenis' => 'harian', 'tanggal' => $filter['mulai'], 'shift' => $filter['shift']])) ?>" target="_blank" rel="noopener" class="btn btn-outline-danger">
      <i class="ti ti-file-type-pdf me-1" aria-hidden="true"></i>Cetak Daily Stock
    </a>
  <?php endif; ?>
  <?php if ($can_export): ?>
    <a href="<?= e(url('/laporan/export') . ($export_query !== '' ? '?' . $export_query : '')) ?>" class="btn btn-outline-success">
      <i class="ti ti-file-spreadsheet me-1" aria-hidden="true"></i>Unduh Excel
    </a>
  <?php endif; ?>
  <a href="<?= e(url('/pengeluaran/create')) ?>" class="btn"><i class="ti ti-plus me-1" aria-hidden="true"></i>Catat satu</a>
  <a href="<?= e(url('/pengeluaran/harian')) ?>" class="btn btn-primary"><i class="ti ti-table-plus me-1" aria-hidden="true"></i>Input harian</a>
</div>

<?php require __DIR__ . '/../partials/filter-pengeluaran.php'; ?>

<?php if ($total_per_jenis): ?>
  <div class="d-flex flex-wrap gap-2 mb-3" aria-label="Total per jenis untuk hasil filter">
    <span class="text-secondary small align-self-center me-1">Total hasil filter</span>
    <?php foreach ($total_per_jenis as $t): ?>
      <span class="lp-total-pill"><span class="fw-semibold"><?= e($t['kode']) ?></span><span><?= e($t['total_fmt']) ?> <?= e($t['satuan']) ?></span></span>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="card">
  <?php if ($rows): ?>
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-hover table-mobile-cards">
      <caption class="visually-hidden">Daftar pengeluaran pupuk</caption>
      <thead>
        <tr>
          <th scope="col">Tanggal &amp; shift</th>
          <th scope="col">Jenis &amp; kompartemen</th>
          <th scope="col">Kategori</th>
          <th scope="col" class="text-end">Jumlah</th>
          <th scope="col">Lokasi/blok</th>
          <th scope="col">Keperluan</th>
          <th scope="col">Petugas</th>
          <th scope="col" class="w-1"><span class="visually-hidden">Aksi</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <?php $shiftCode = $r['shift'] ?? 'DAY'; ?>
          <tr<?= baris_baru((int) $r['id']) ?>>
            <td data-label="Tanggal &amp; shift" class="text-nowrap">
              <div><?= e($r['tanggal_fmt']) ?></div>
              <span class="badge lp-badge-netral mt-1"><?= e($shiftCode === 'NIGHT' ? 'Swing Shift' : 'Day Shift') ?></span>
            </td>
            <td data-label="Jenis &amp; kompartemen">
              <div><span class="badge lp-jenis-badge" style="--jenis: <?= e($r['warna']) ?>" title="<?= e($r['jenis_nama']) ?>"><?= e($r['jenis_kode']) ?></span></div>
              <?php if (!empty($r['kompartemen_nama'])): ?>
                <div class="small text-secondary mt-1"><?= e($r['kompartemen_nama']) ?></div>
              <?php endif; ?>
            </td>
            <td data-label="Kategori">
              <span class="badge bg-secondary-lt"><?= e($r['kategori_label'] ?? $r['kategori_kode'] ?? '–') ?></span>
              <?php if (!empty($r['jumlah_truk']) && (int) $r['jumlah_truk'] > 0): ?>
                <div class="small text-secondary mt-1"><i class="ti ti-truck me-1" aria-hidden="true"></i><?= (int) $r['jumlah_truk'] ?> truk</div>
              <?php endif; ?>
            </td>
            <td data-label="Jumlah" class="num fw-semibold"><?= e($r['jumlah_fmt']) ?> <span class="text-secondary fw-normal"><?= e($r['satuan']) ?></span></td>
            <td data-label="Lokasi">
              <div><span class="text-secondary"><?= e($r['lokasi_kode']) ?></span> <?= e($r['lokasi_nama']) ?></div>
              <?php if (!empty($r['wilayah']) && $r['wilayah'] !== 'LAINNYA'): ?>
                <div class="small text-secondary"><?= e($r['wilayah']) ?></div>
              <?php endif; ?>
            </td>
            <td data-label="Keperluan" class="text-wrap" style="max-width: 20rem">
              <?= e($r['keperluan']) ?>
              <?php if ($r['keterangan'] !== null && $r['keterangan'] !== ''): ?><div class="small text-secondary"><?= e($r['keterangan']) ?></div><?php endif; ?>
            </td>
            <td data-label="Petugas">
              <div><?= e($r['petugas']) ?></div>
              <div class="small text-secondary">Dicatat <?= $r['dibuat_oleh'] !== $r['petugas'] ? e($r['dibuat_oleh']) . ', ' : '' ?><?= e($r['dibuat_pada_fmt']) ?></div>
            </td>
            <td class="td-actions text-nowrap">
              <?php if ($r['can_edit']): ?>
                <a href="<?= e(url('/pengeluaran/' . (int) $r['id'] . '/edit')) ?>" class="btn btn-sm btn-icon btn-ghost-primary" aria-label="Ubah pengeluaran <?= e($r['jenis_kode'] . ' ' . $r['tanggal_fmt']) ?>" title="Ubah"><i class="ti ti-pencil" aria-hidden="true"></i></a>
              <?php endif; ?>
              <?php if ($r['can_delete']): ?>
                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" data-bs-toggle="modal" data-bs-target="#modal-confirm-delete"
                        data-action="<?= e(url('/pengeluaran/' . (int) $r['id'] . '/delete')) ?>"
                        data-message="<?= e('Pengeluaran ' . $r['jenis_kode'] . ' ' . $r['jumlah_fmt'] . ' ' . $r['satuan'] . ' tanggal ' . $r['tanggal_fmt'] . ' akan dihapus. Stok akan kembali bertambah.') ?>"
                        aria-label="Hapus pengeluaran <?= e($r['jenis_kode'] . ' ' . $r['tanggal_fmt']) ?>" title="Hapus"><i class="ti ti-trash" aria-hidden="true"></i></button>
              <?php endif; ?>
              <?php if (!$r['can_edit'] && !$r['can_delete']): ?><span class="text-secondary small" title="Hanya bisa diubah pembuatnya pada hari yang sama"><i class="ti ti-lock" aria-hidden="true"></i><span class="visually-hidden">Terkunci</span></span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php require __DIR__ . '/../partials/pagination.php'; ?>
  <?php else: ?>
    <div class="card-body">
      <?php $empty = ['icon' => 'ti ti-receipt-off', 'title' => 'Tidak ada pengeluaran', 'text' => 'Tidak ada data yang cocok dengan filter. Ubah filter atau catat pengeluaran baru.', 'action_url' => url('/pengeluaran/create'), 'action_label' => 'Catat pengeluaran']; require __DIR__ . '/../partials/empty-state.php'; ?>
    </div>
  <?php endif; ?>
</div>
