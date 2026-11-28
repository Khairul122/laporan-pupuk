<?php
/** Kontrak §3.10 + §3.5 v2. Form multipart: `logo` (Kiri), `logo_kanan` (Kanan), `judul_laporan_1..3`, `dermaga_default`. */
require __DIR__ . '/../partials/form-helpers.php';
$txt = function (string $name, string $label, array $o = []) use ($item, $inv, $aria, $ferr): void {
    $val = (string) old($name, $item[$name] ?? '');
    $type = $o['type'] ?? 'text';
    $req = !empty($o['required']);
    echo '<div class="' . e($o['col'] ?? 'col-12 col-md-6') . '">';
    echo '<label class="form-label" for="' . e($name) . '">' . e($label) . ($req ? ' <span class="req" aria-hidden="true">*</span>' : '') . '</label>';
    echo '<input type="' . e($type) . '" id="' . e($name) . '" name="' . e($name) . '" class="form-control' . $inv($name) . '" value="' . e($val) . '"'
        . ($req ? ' required' : '') . (isset($o['max']) ? ' maxlength="' . (int) $o['max'] . '"' : '')
        . (isset($o['bind']) ? ' data-kop-bind="' . e($o['bind']) . '"' : '')
        . (isset($o['placeholder']) ? ' placeholder="' . e($o['placeholder']) . '"' : '') . $aria($name) . '>';
    if (!empty($o['hint'])) echo '<div class="form-hint mt-1">' . e($o['hint']) . '</div>';
    echo $ferr($name) . '</div>';
};
$logo_kiri_preview = !empty($logo_url) ? $logo_url : asset('img/logo-pim.jpg');
$logo_kanan_preview = !empty($logo_kanan_url) ? $logo_kanan_url : asset('img/logo-pi.jpg');
?>
<?php require __DIR__ . '/../partials/form-errors.php'; ?>
<form method="post" action="<?= e(url('/pengaturan')) ?>" enctype="multipart/form-data" novalidate data-once>
  <?= $csrf_field ?>
  <div class="row row-cards">
    <div class="col-12 col-xl-7">
      <div class="card mb-3">
        <div class="card-header"><h2 class="card-title"><i class="ti ti-building" aria-hidden="true"></i>Kop surat &amp; Dual Logo</h2></div>
        <div class="card-body">
          <div class="row g-3">
            <?php $txt('nama_instansi', 'Nama instansi', ['required' => true, 'max' => 150, 'col' => 'col-12', 'bind' => 'nama_instansi']); ?>
            <?php $txt('sub_instansi', 'Sub instansi / unit', ['max' => 150, 'col' => 'col-12', 'bind' => 'sub_instansi']); ?>
            <?php $txt('alamat', 'Alamat', ['required' => true, 'max' => 255, 'col' => 'col-12', 'bind' => 'alamat']); ?>
            <?php $txt('telepon', 'Telepon', ['type' => 'tel', 'max' => 50, 'col' => 'col-12 col-md-4']); ?>
            <?php $txt('email', 'Email', ['type' => 'email', 'max' => 100, 'col' => 'col-12 col-md-4']); ?>
            <?php $txt('website', 'Website', ['max' => 100, 'col' => 'col-12 col-md-4']); ?>
            <div class="col-12 col-md-6">
              <label class="form-label" for="logo">Logo Kiri (PIM)</label>
              <input type="file" id="logo" name="logo" class="form-control<?= $inv('logo') ?>" accept="image/png,image/jpeg" aria-describedby="logo-hint"<?= $aria('logo') ?>>
              <div class="form-hint mt-1" id="logo-hint">PNG/JPG, maks 1 MB. Default: logo PIM.</div>
              <?= $ferr('logo') ?>
              <?php if (!empty($logo_url)): ?>
                <label class="form-check mt-2 mb-0">
                  <input type="checkbox" class="form-check-input" name="hapus_logo" value="1"<?= old('hapus_logo') ? ' checked' : '' ?>>
                  <span class="form-check-label">Kembalikan ke logo kiri default</span>
                </label>
              <?php endif; ?>
            </div>
            <div class="col-12 col-md-6">
              <label class="form-label" for="logo_kanan">Logo Kanan (Pupuk Indonesia)</label>
              <input type="file" id="logo_kanan" name="logo_kanan" class="form-control<?= $inv('logo_kanan') ?>" accept="image/png,image/jpeg" aria-describedby="logo-kanan-hint"<?= $aria('logo_kanan') ?>>
              <div class="form-hint mt-1" id="logo-kanan-hint">PNG/JPG, maks 1 MB. Default: logo Pupuk Indonesia.</div>
              <?= $ferr('logo_kanan') ?>
              <?php if (!empty($logo_kanan_url)): ?>
                <label class="form-check mt-2 mb-0">
                  <input type="checkbox" class="form-check-input" name="hapus_logo_kanan" value="1"<?= old('hapus_logo_kanan') ? ' checked' : '' ?>>
                  <span class="form-check-label">Kembalikan ke logo kanan default</span>
                </label>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-header"><h2 class="card-title"><i class="ti ti-file-certificate" aria-hidden="true"></i>Laporan Daily Stock &amp; Periode</h2></div>
        <div class="card-body">
          <div class="row g-3">
            <?php $txt('judul_laporan_1', 'Judul Laporan Baris 1', ['required' => true, 'max' => 100, 'col' => 'col-12 col-md-4', 'bind' => 'judul_laporan_1', 'placeholder' => 'DAILY STOCK']); ?>
            <?php $txt('judul_laporan_2', 'Judul Laporan Baris 2', ['required' => true, 'max' => 100, 'col' => 'col-12 col-md-4', 'bind' => 'judul_laporan_2', 'placeholder' => 'PENGELUARAN DAN PENJUALAN']); ?>
            <?php $txt('judul_laporan_3', 'Judul Laporan Baris 3', ['required' => true, 'max' => 100, 'col' => 'col-12 col-md-4', 'bind' => 'judul_laporan_3', 'placeholder' => 'PUPUK NPK - H2O2']); ?>
            <?php $txt('dermaga_default', 'Dermaga Default', ['required' => true, 'max' => 100, 'col' => 'col-12 col-md-4', 'placeholder' => 'DERMAGA TUKS II PIM']); ?>
            <?php $txt('kota_laporan', 'Kota (tempat tanda tangan)', ['required' => true, 'max' => 100, 'col' => 'col-12 col-md-4', 'placeholder' => 'mis. Lhokseumawe']); ?>
            <?php $txt('prefix_nomor', 'Prefix nomor laporan', ['required' => true, 'max' => 30, 'col' => 'col-12 col-md-4', 'hint' => 'Contoh nomor: ' . $contoh_nomor]); ?>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h2 class="card-title"><i class="ti ti-signature" aria-hidden="true"></i>Penanda tangan</h2></div>
        <div class="card-body">
          <div class="row g-4">
            <div class="col-12 col-md-6">
              <h3 class="h4 mb-2">Dibuat oleh</h3>
              <div class="row g-3">
                <?php $txt('pembuat_nama', 'Nama', ['max' => 100, 'col' => 'col-12']); ?>
                <?php $txt('pembuat_jabatan', 'Jabatan', ['max' => 100, 'col' => 'col-12']); ?>
                <?php $txt('pembuat_nip', 'NIP', ['max' => 30, 'col' => 'col-12']); ?>
              </div>
            </div>
            <div class="col-12 col-md-6">
              <h3 class="h4 mb-2">Diketahui oleh</h3>
              <div class="row g-3">
                <?php $txt('mengetahui_nama', 'Nama', ['max' => 100, 'col' => 'col-12']); ?>
                <?php $txt('mengetahui_jabatan', 'Jabatan', ['max' => 100, 'col' => 'col-12']); ?>
                <?php $txt('mengetahui_nip', 'NIP', ['max' => 30, 'col' => 'col-12']); ?>
              </div>
            </div>
          </div>
        </div>
        <div class="card-footer d-flex justify-content-end">
          <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1" aria-hidden="true"></i>Simpan pengaturan</button>
        </div>
      </div>
    </div>

    <div class="col-12 col-xl-5">
      <div class="card position-sticky" style="top: 5rem">
        <div class="card-header"><h2 class="card-title"><i class="ti ti-eye" aria-hidden="true"></i>Pratinjau Kop Daily Stock (2 Logo)</h2></div>
        <div class="card-body">
          <div class="lp-kop-preview" aria-label="Pratinjau kop laporan daily stock" style="font-family:Arial,Helvetica,sans-serif;border:1px solid #000;box-shadow:none;padding:.85rem">
            <table class="w-100"><tr>
              <td style="width:68px" class="align-middle text-center">
                <img src="<?= e($logo_kiri_preview) ?>" alt="Logo kiri" class="lp-kop-logo" data-kop-logo style="max-height:54px">
              </td>
              <td class="text-center align-middle px-2">
                <div class="fw-bold text-uppercase" style="font-size:.92rem;line-height:1.28" data-kop="judul_laporan_1"><?= e($item['judul_laporan_1'] ?? 'DAILY STOCK') ?></div>
                <div class="fw-bold text-uppercase" style="font-size:.92rem;line-height:1.28" data-kop="judul_laporan_2"><?= e($item['judul_laporan_2'] ?? 'PENGELUARAN DAN PENJUALAN') ?></div>
                <div class="fw-bold text-uppercase" style="font-size:.92rem;line-height:1.28" data-kop="judul_laporan_3"><?= e($item['judul_laporan_3'] ?? 'PUPUK NPK - H2O2') ?></div>
                <div class="fw-bold text-uppercase" style="font-size:.92rem;line-height:1.28">TAHUN <?= e(date('Y')) ?></div>
              </td>
              <td style="width:82px" class="align-middle text-center">
                <img src="<?= e($logo_kanan_preview) ?>" alt="Logo kanan" class="lp-kop-logo" data-kop-logo-kanan style="max-height:46px;width:auto">
              </td>
            </tr></table>
          </div>
          <div class="text-center fw-bold mt-2" style="color:#c00000;font-size:.82rem">SELASA, 24 NOVEMBER 2026 - DAY SHIFT</div>
          <p class="form-hint mt-3 mb-0">Pratinjau mengikuti logo &amp; judul laporan secara langsung; hasil PDF A4 Portrait bisa sedikit berbeda.</p>
        </div>
      </div>
    </div>
  </div>
</form>
