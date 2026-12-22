<?php
$status_label = ['aman' => 'Aman', 'menipis' => 'Menipis', 'habis' => 'Habis'];
$status_badge = ['aman' => 'bg-green-lt', 'menipis' => 'bg-yellow-lt', 'habis' => 'bg-red-lt'];
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <p class="text-secondary m-0 me-auto">Sisa stok adalah total masuk dikurangi total keluar, dirinci per kompartemen atau tangki</p>
  <?php if ($is_admin): ?>
    <a href="<?= e(url('/stok/kartu')) ?>" class="btn">Kartu stok</a>
    <a href="<?= e(url('/stok-masuk/create')) ?>" class="btn btn-primary"><i class="ti ti-package-import me-1" aria-hidden="true"></i>Tambah stok masuk</a>
  <?php endif; ?>
</div>

<?php if ($stok_rows): ?>
<div class="row row-cards">
  <?php foreach ($stok_rows as $s): ?>
    <div class="col-12 col-lg-6">
      <section class="card h-100<?= $s['is_active'] ? '' : ' opacity-75' ?>" aria-labelledby="stok-<?= (int) $s['jenis_pupuk_id'] ?>">
        <div class="card-header justify-content-between">
          <h2 class="card-title" id="stok-<?= (int) $s['jenis_pupuk_id'] ?>"><span class="lp-dot" style="--jenis: <?= e($s['warna']) ?>" aria-hidden="true"></span><?= e($s['nama']) ?></h2>
          <span>
            <?php if (!$s['is_active']): ?><span class="badge bg-secondary-lt">Nonaktif</span><?php endif; ?>
            <span class="badge <?= $status_badge[$s['status']] ?>"><i class="ti ti-<?= $s['status'] === 'aman' ? 'circle-check' : 'alert-triangle' ?> me-1" aria-hidden="true"></i><?= $status_label[$s['status']] ?></span>
          </span>
        </div>
        <div class="card-body">
          <div class="text-secondary small">Sisa <?= e($s['kode']) ?></div>
          <div class="lp-saldo mb-3"><?= e($s['sisa_fmt']) ?> <small><?= e($s['satuan']) ?></small></div>
          <?php if (!empty($s['kompartemen'])): ?>
            <div class="lp-kotak mb-3">
              <div class="fw-semibold small text-body mb-2">Kompartemen</div>
              <div class="lp-dompet">
                <?php foreach ($s['kompartemen'] as $k): ?>
                  <div><div class="nama"><?= e($k['nama']) ?></div><div class="nilai"><?= e($k['sisa_fmt']) ?></div><div class="lp-isi" aria-hidden="true"><span style="width: <?= (float) $s['sisa'] > 0 ? round(max(0, (float) $k['sisa']) / (float) $s['sisa'] * 100, 1) : 0 ?>%"></span></div></div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
          <dl class="row g-2 m-0">
            <?php foreach (['Total masuk' => 'total_masuk_fmt', 'Total keluar' => 'total_keluar_fmt', 'Stok minimum' => 'stok_minimum_fmt'] as $label => $kunci): ?>
              <div class="col-4"><dt class="small fw-normal text-secondary"><?= $label ?></dt><dd class="m-0 fw-semibold text-body"><?= e($s[$kunci]) ?></dd></div>
            <?php endforeach; ?>
          </dl>
        </div>
        <?php if ($is_admin): ?>
          <div class="card-footer"><a class="btn w-100" href="<?= e(url('/stok/kartu?jenis=' . (int) $s['jenis_pupuk_id'])) ?>">Lihat kartu stok <?= e($s['kode']) ?></a></div>
        <?php endif; ?>
      </section>
    </div>
  <?php endforeach; ?>
</div>
<?php else: ?>
  <div class="card"><div class="card-body"><?php $empty = ['icon' => 'ti ti-packages', 'title' => 'Belum ada jenis pupuk']; require __DIR__ . '/../partials/empty-state.php'; ?></div></div>
<?php endif; ?>
