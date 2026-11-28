<?php
/**
 * Kontrak §3.9 + §3.7 v2 (laporan/index). Karyawan hanya boleh laporan harian,
 * admin: harian, bulanan, tahunan. Harian mendukung pilihan Shift + opsional Tanda Tangan.
 */
$is_admin = ($auth_user['role'] ?? '') === 'admin';
$jenis_opsi = [
    'harian'  => ['label' => 'Harian', 'desc' => 'Daily Stock per shift', 'icon' => 'ti ti-calendar-event'],
    'bulanan' => ['label' => 'Bulanan', 'desc' => 'Satu bulan', 'icon' => 'ti ti-calendar-month'],
    'tahunan' => ['label' => 'Tahunan', 'desc' => 'Rekap 12 bulan', 'icon' => 'ti ti-calendar-stats'],
];
$opsi_shift = $opsi_shift ?? [['value' => 'DAY', 'label' => 'Day Shift'], ['value' => 'NIGHT', 'label' => 'Night Shift']];
$def_shift = (string) ($default['shift'] ?? 'DAY');
?>
<?php if (!$pengaturan_lengkap): ?>
  <div class="card lp-notice lp-notice-warning mb-3" role="status">
    <div class="card-body py-3 d-flex flex-wrap gap-3 align-items-center">
      <span class="lp-stat-icon bg-yellow-lt flex-shrink-0"><i class="ti ti-alert-triangle" aria-hidden="true"></i></span>
      <div class="flex-fill">
        <h2 class="h4 mb-1">Lengkapi kop &amp; penanda tangan</h2>
        <div class="text-secondary">Data instansi atau penanda tangan masih kosong. Laporan tetap bisa dicetak, tetapi bagian tersebut tampil kosong.</div>
      </div>
      <?php if ($is_admin): ?><a href="<?= e(url('/pengaturan')) ?>" class="btn btn-warning btn-sm">Buka pengaturan</a><?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<div class="row row-cards">
  <div class="col-12 col-xl-5">
    <form method="get" action="<?= e(url('/laporan/pdf')) ?>" target="_blank" class="card">
      <div class="card-header"><h2 class="card-title"><i class="ti ti-file-text" aria-hidden="true"></i>Cetak laporan</h2></div>
      <div class="card-body">
        <fieldset>
          <legend class="form-label">Jenis laporan</legend>
          <div class="row g-2">
            <?php foreach ($jenis_opsi as $val => $o): $allowed = $is_admin || $val === 'harian'; ?>
              <div class="col-12 col-sm-4 col-xl-12 col-xxl-4 lp-choice">
                <input type="radio" name="jenis" id="jenis-<?= $val ?>" value="<?= $val ?>" data-periode<?= $val === 'harian' ? ' checked' : '' ?><?= $allowed ? '' : ' disabled' ?>>
                <label for="jenis-<?= $val ?>">
                  <i class="<?= $o['icon'] ?>" aria-hidden="true"></i>
                  <span><span class="d-block fw-semibold"><?= $o['label'] ?></span><span class="d-block small text-secondary"><?= $allowed ? $o['desc'] : 'Khusus admin' ?></span></span>
                </label>
              </div>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <div class="mt-3" data-periode-field="harian">
          <div class="row g-3">
            <div class="col-12 col-sm-6">
              <label class="form-label" for="p-tanggal">Tanggal</label>
              <input type="date" id="p-tanggal" name="tanggal" class="form-control" value="<?= e($default['tanggal']) ?>" max="<?= e($default['tanggal']) ?>" required>
            </div>
            <div class="col-12 col-sm-6">
              <label class="form-label" for="p-shift">Shift</label>
              <select id="p-shift" name="shift" class="form-select">
                <?php foreach ($opsi_shift as $s): ?>
                  <option value="<?= e($s['value']) ?>"<?= $def_shift === $s['value'] ? ' selected' : '' ?>><?= e($s['label']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <label class="form-check mt-3 mb-0">
            <input type="checkbox" class="form-check-input" name="sertakan_ttd" value="1">
            <span class="form-check-label">Sertakan blok tanda tangan &amp; nomor surat di bawah Daily Stock</span>
          </label>
        </div>

        <?php if ($is_admin): ?>
        <div class="mt-3" data-periode-field="bulanan" hidden>
          <label class="form-label" for="p-bulan">Bulan</label>
          <input type="month" id="p-bulan" name="bulan" class="form-control" value="<?= e($default['bulan']) ?>" required disabled>
        </div>
        <div class="mt-3" data-periode-field="tahunan" hidden>
          <label class="form-label" for="p-tahun">Tahun</label>
          <select id="p-tahun" name="tahun" class="form-select" disabled>
            <?php foreach ($opsi_tahun as $th): ?>
              <option value="<?= (int) $th ?>"<?= (int) $th === (int) $default['tahun'] ? ' selected' : '' ?>><?= (int) $th ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
        <p class="form-hint mt-3 mb-0"><i class="ti ti-info-circle me-1" aria-hidden="true"></i>Laporan Harian mencetak format <strong>Daily Stock</strong> 1 halaman A4 Portrait sesuai contoh.</p>
      </div>
      <div class="card-footer d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-danger flex-fill"><i class="ti ti-file-type-pdf me-1" aria-hidden="true"></i>Cetak PDF</button>
        <?php if ($is_admin): ?>
          <button type="button" class="btn btn-success flex-fill" data-export-url="<?= e(url('/laporan/export')) ?>"><i class="ti ti-file-spreadsheet me-1" aria-hidden="true"></i>Unduh Excel</button>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <div class="col-12 col-xl-7">
    <div class="card h-100">
      <div class="card-header"><h2 class="card-title"><i class="ti ti-history" aria-hidden="true"></i>Riwayat cetak terakhir</h2></div>
      <?php if ($riwayat): ?>
      <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover table-mobile-cards">
          <caption class="visually-hidden">Sepuluh laporan terakhir yang dicetak</caption>
          <thead><tr><th scope="col">Nomor</th><th scope="col">Periode</th><th scope="col" class="text-end">Cetak</th><th scope="col">Terakhir</th><th scope="col" class="w-1"><span class="visually-hidden">Aksi</span></th></tr></thead>
          <tbody>
            <?php foreach ($riwayat as $h): ?>
              <tr>
                <td data-label="Nomor"><span class="fw-semibold font-monospace small"><?= e($h['nomor_laporan']) ?></span><div class="small text-secondary text-capitalize"><?= e($h['jenis']) ?></div></td>
                <td data-label="Periode"><?= e($h['periode_label']) ?></td>
                <td data-label="Cetak" class="num"><?= (int) $h['jumlah_cetak'] ?>×</td>
                <td data-label="Terakhir" class="small text-secondary"><?= e($h['last_printed_fmt']) ?><br><?= e($h['dicetak_oleh']) ?></td>
                <td class="td-actions"><a href="<?= e($h['pdf_url']) ?>" target="_blank" rel="noopener" class="btn btn-sm" aria-label="Buka PDF <?= e($h['nomor_laporan']) ?>"><i class="ti ti-external-link me-1" aria-hidden="true"></i>PDF</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
        <div class="card-body"><?php $empty = ['icon' => 'ti ti-file-off', 'title' => 'Belum ada laporan dicetak', 'text' => 'Laporan yang dicetak akan tercatat di sini.']; require __DIR__ . '/../partials/empty-state.php'; ?></div>
      <?php endif; ?>
    </div>
  </div>
</div>
