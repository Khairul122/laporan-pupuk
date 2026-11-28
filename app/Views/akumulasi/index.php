<?php
/** Kontrak §3.4 v2 (akumulasi/index). Input saldo awal tahunan per jenis pupuk & kategori + cutoff. */
require __DIR__ . '/../partials/form-helpers.php';
$opsi_shift = $opsi_shift ?? [['value' => 'DAY', 'label' => 'Day Shift'], ['value' => 'NIGHT', 'label' => 'Night Shift']];
$v_cutoff_tgl = (string) old('cutoff_tanggal', $cutoff_tanggal ?? '');
$v_cutoff_shift = (string) old('cutoff_shift', $cutoff_shift ?? 'NIGHT');
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <p class="text-secondary m-0 me-auto">Saldo awal kumulatif tahunan sebelum transaksi sistem (untuk kolom Total Pengeluaran/Penjualan Periode pada laporan Daily Stock).</p>
  <form method="get" action="<?= e(url('/akumulasi')) ?>" class="d-flex align-items-center gap-2">
    <label class="form-label m-0 text-nowrap" for="f-tahun">Tahun:</label>
    <select id="f-tahun" name="tahun" class="form-select" style="width:auto" onchange="this.form.submit()">
      <?php foreach ($opsi_tahun as $t): ?>
        <option value="<?= (int) $t ?>"<?= (int) $tahun === (int) $t ? ' selected' : '' ?>><?= (int) $t ?></option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<?php require __DIR__ . '/../partials/form-errors.php'; ?>

<form method="post" action="<?= e(url('/akumulasi')) ?>" class="card" novalidate data-once>
  <?= $csrf_field ?>
  <input type="hidden" name="tahun" value="<?= (int) $tahun ?>">
  <div class="card-header">
    <h2 class="card-title"><i class="ti ti-calendar-stats" aria-hidden="true"></i>Akumulasi Awal Tahun <?= (int) $tahun ?></h2>
  </div>
  <div class="card-body">
    <div class="row g-3 mb-4">
      <div class="col-12 col-md-4">
        <label class="form-label" for="cutoff_tanggal">Tanggal cut-off saldo awal</label>
        <input type="date" id="cutoff_tanggal" name="cutoff_tanggal" class="form-control<?= $inv('cutoff_tanggal') ?>" value="<?= e($v_cutoff_tgl) ?>"<?= $aria('cutoff_tanggal') ?>>
        <div class="form-hint mt-1">Transaksi setelah tanggal &amp; shift cut-off ini akan dijumlahkan otomatis.</div>
        <?= $ferr('cutoff_tanggal') ?>
      </div>
      <div class="col-12 col-md-4">
        <label class="form-label" for="cutoff_shift">Shift cut-off</label>
        <select id="cutoff_shift" name="cutoff_shift" class="form-select<?= $inv('cutoff_shift') ?>"<?= $aria('cutoff_shift') ?>>
          <?php foreach ($opsi_shift as $s): ?>
            <option value="<?= e($s['value']) ?>"<?= $v_cutoff_shift === $s['value'] ? ' selected' : '' ?>><?= e($s['label']) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $ferr('cutoff_shift') ?>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table table-vcenter card-table table-hover table-mobile-cards">
        <caption class="visually-hidden">Tabel saldo akumulasi awal tahunan</caption>
        <thead>
          <tr>
            <th scope="col">Produk</th>
            <th scope="col">Kategori Pengeluaran / Penjualan</th>
            <th scope="col" style="min-width:190px">Saldo Awal (Ton)</th>
            <th scope="col" class="text-end">Transaksi Setelah Cut-off</th>
            <th scope="col" class="text-end">Total Periode <?= (int) $tahun ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <?php $fieldKey = (int) $r['jenis_pupuk_id'] . ':' . $r['kategori']; ?>
            <tr>
              <td data-label="Produk">
                <span class="badge bg-primary-lt"><?= e($r['jenis_kode']) ?></span>
                <span class="ms-1"><?= e($r['jenis_nama']) ?></span>
              </td>
              <td data-label="Kategori" class="fw-medium"><?= e($r['kategori_label']) ?></td>
              <td data-label="Saldo Awal">
                <input type="text" name="jumlah_awal[<?= e($fieldKey) ?>]" class="form-control text-end num"
                       inputmode="decimal" data-decimal autocomplete="off"
                       value="<?= e($r['jumlah_awal_fmt']) ?>"
                       aria-label="Saldo awal <?= e($r['jenis_kode'] . ' ' . $r['kategori_label']) ?>">
              </td>
              <td data-label="Setelah Cut-off" class="num text-secondary"><?= e($r['transaksi_setelah_cutoff_fmt']) ?> Ton</td>
              <td data-label="Total Periode" class="num fw-bold"><?= e($r['total_periode_fmt']) ?> Ton</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="card-footer d-flex justify-content-end">
    <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1" aria-hidden="true"></i>Simpan akumulasi awal</button>
  </div>
</form>
