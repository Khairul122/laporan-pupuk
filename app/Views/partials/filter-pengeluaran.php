<?php
/** Filter daftar pengeluaran (GET). Butuh $filter, $opsi_jenis, $opsi_lokasi. */
$f_active = array_filter($filter, fn($v) => $v !== null && $v !== '');
$f_shift = (string) ($filter['shift'] ?? '');
$f_kategori = (string) ($filter['kategori'] ?? '');
$kategori_opsi = [
    'PINDAH_STOK_TRUK' => 'Pindah Stok (Truk)',
    'MITRA_BISNIS'     => 'Mitra Bisnis',
    'PINDAH_STOK_KAPAL'=> 'Pindah Stok (Kapal)',
    'PROMOSI'          => 'Promosi',
];
?>
<form method="get" action="<?= e(url('/pengeluaran')) ?>" class="card lp-filter mb-3" role="search" aria-label="Filter pengeluaran">
  <div class="card-body">
    <div class="row g-3 align-items-end">
      <div class="col-6 col-md-3 col-xl-2">
        <label class="form-label" for="f-mulai">Dari tanggal</label>
        <input type="date" id="f-mulai" name="mulai" class="form-control" value="<?= e($filter['mulai'] ?? '') ?>">
      </div>
      <div class="col-6 col-md-3 col-xl-2">
        <label class="form-label" for="f-selesai">Sampai tanggal</label>
        <input type="date" id="f-selesai" name="selesai" class="form-control" value="<?= e($filter['selesai'] ?? '') ?>">
      </div>
      <div class="col-6 col-md-3 col-xl-1">
        <label class="form-label" for="f-shift">Shift</label>
        <select id="f-shift" name="shift" class="form-select">
          <option value="">Semua</option>
          <option value="DAY"<?= $f_shift === 'DAY' ? ' selected' : '' ?>>Day</option>
          <option value="NIGHT"<?= $f_shift === 'NIGHT' ? ' selected' : '' ?>>Night</option>
        </select>
      </div>
      <div class="col-6 col-md-3 col-xl-2">
        <label class="form-label" for="f-jenis">Jenis pupuk</label>
        <select id="f-jenis" name="jenis_pupuk_id" class="form-select">
          <option value="">Semua jenis</option>
          <?php foreach ($opsi_jenis as $o): ?>
            <option value="<?= (int) $o['id'] ?>"<?= (int) ($filter['jenis_pupuk_id'] ?? 0) === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['kode'] . ' — ' . $o['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
        <label class="form-label" for="f-kategori">Kategori</label>
        <select id="f-kategori" name="kategori" class="form-select">
          <option value="">Semua kategori</option>
          <?php foreach ($kategori_opsi as $kv => $kl): ?>
            <option value="<?= e($kv) ?>"<?= $f_kategori === $kv ? ' selected' : '' ?>><?= e($kl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-4 col-xl-1">
        <label class="form-label" for="f-lokasi">Lokasi</label>
        <select id="f-lokasi" name="lokasi_id" class="form-select">
          <option value="">Semua</option>
          <?php foreach ($opsi_lokasi as $o): ?>
            <option value="<?= (int) $o['id'] ?>"<?= (int) ($filter['lokasi_id'] ?? 0) === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['kode'] . ' — ' . $o['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-4 col-xl-2 d-flex gap-2">
        <div class="flex-fill">
          <label class="form-label" for="f-q">Cari</label>
          <input type="search" id="f-q" name="q" class="form-control" value="<?= e($filter['q'] ?? '') ?>" placeholder="Keperluan, petugas…">
        </div>
        <button type="submit" class="btn btn-primary align-self-end" aria-label="Terapkan filter"><i class="ti ti-filter" aria-hidden="true"></i></button>
        <?php if ($f_active): ?>
          <a href="<?= e(url('/pengeluaran')) ?>" class="btn align-self-end" aria-label="Hapus semua filter"><i class="ti ti-x" aria-hidden="true"></i></a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</form>
