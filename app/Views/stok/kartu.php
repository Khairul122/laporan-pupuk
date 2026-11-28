<?php
/** Kontrak §3.6 (kartu). Query string rute: ?jenis=&mulai=&selesai= */
?>
<form method="get" action="<?= e(url('/stok/kartu')) ?>" class="card lp-filter mb-3" aria-label="Pilih jenis dan periode kartu stok">
  <div class="card-body">
    <div class="row g-3 align-items-end">
      <div class="col-12 col-md-4">
        <label class="form-label" for="k-jenis">Jenis pupuk</label>
        <select id="k-jenis" name="jenis" class="form-select">
          <?php foreach ($opsi_jenis as $o): ?>
            <option value="<?= (int) $o['id'] ?>"<?= (int) $filter['jenis_pupuk_id'] === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['kode'] . ' — ' . $o['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-3"><label class="form-label" for="k-mulai">Dari</label><input type="date" id="k-mulai" name="mulai" class="form-control" value="<?= e($filter['mulai']) ?>"></div>
      <div class="col-6 col-md-3"><label class="form-label" for="k-selesai">Sampai</label><input type="date" id="k-selesai" name="selesai" class="form-control" value="<?= e($filter['selesai']) ?>"></div>
      <div class="col-12 col-md-2"><button type="submit" class="btn btn-primary w-100"><i class="ti ti-eye me-1" aria-hidden="true"></i>Tampilkan</button></div>
    </div>
  </div>
</form>

<div class="row row-cards mb-3">
  <div class="col-6"><?php $stat = ['label' => 'Saldo awal', 'value' => $saldo_awal_fmt . ' ' . $jenis['satuan'], 'icon' => 'ti ti-flag', 'rgb' => '91, 107, 102']; require __DIR__ . '/../partials/stat-card.php'; ?></div>
  <div class="col-6"><?php $stat = ['label' => 'Saldo akhir', 'value' => $saldo_akhir_fmt . ' ' . $jenis['satuan'], 'icon' => 'ti ti-flag-check', 'rgb' => '14, 122, 95']; require __DIR__ . '/../partials/stat-card.php'; ?></div>
</div>

<div class="card">
  <div class="card-header"><h2 class="card-title"><i class="ti ti-list-details" aria-hidden="true"></i>Kartu stok <?= e($jenis['kode'] . ' — ' . $jenis['nama']) ?></h2></div>
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-hover table-mobile-cards">
      <caption class="visually-hidden">Mutasi stok <?= e($jenis['nama']) ?></caption>
      <thead><tr><th scope="col">Tanggal</th><th scope="col">Uraian</th><th scope="col" class="text-end">Masuk</th><th scope="col" class="text-end">Keluar</th><th scope="col" class="text-end">Saldo (<?= e($jenis['satuan']) ?>)</th></tr></thead>
      <tbody>
        <tr class="bg-light"><td data-label="Tanggal">—</td><td data-label="Uraian" class="fw-semibold">Saldo awal</td><td class="num" data-label="Masuk"></td><td class="num" data-label="Keluar"></td><td data-label="Saldo" class="num fw-bold"><?= e($saldo_awal_fmt) ?></td></tr>
        <?php foreach ($mutasi as $m): ?>
          <tr>
            <td data-label="Tanggal" class="text-nowrap"><?= e($m['tanggal_fmt']) ?></td>
            <td data-label="Uraian" class="text-wrap"><?= e($m['uraian']) ?></td>
            <td data-label="Masuk" class="num text-success"><?= $m['masuk_fmt'] !== null ? '+' . e($m['masuk_fmt']) : '' ?></td>
            <td data-label="Keluar" class="num text-danger"><?= $m['keluar_fmt'] !== null ? '−' . e($m['keluar_fmt']) : '' ?></td>
            <td data-label="Saldo" class="num fw-semibold"><?= e($m['saldo_fmt']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$mutasi): ?>
          <tr><td colspan="5" class="text-center text-secondary py-4">Tidak ada mutasi pada periode ini.</td></tr>
        <?php endif; ?>
        <tr class="bg-light"><td data-label="Tanggal">—</td><td data-label="Uraian" class="fw-semibold">Saldo akhir</td><td class="num" data-label="Masuk"></td><td class="num" data-label="Keluar"></td><td data-label="Saldo" class="num fw-bold"><?= e($saldo_akhir_fmt) ?></td></tr>
      </tbody>
    </table>
  </div>
</div>
