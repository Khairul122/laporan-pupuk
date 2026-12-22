<?php
$json_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$status_label = ['aman' => 'Aman', 'menipis' => 'Menipis', 'habis' => 'Habis'];
$status_badge = ['aman' => 'bg-green-lt', 'menipis' => 'bg-yellow-lt', 'habis' => 'bg-red-lt'];
$peringatan = array_values(array_filter($stok_cards, fn($c) => $c['status'] !== 'aman'));
$satuan = array_column($stok_cards, 'satuan', 'kode');
$tiles = [];
$lokasi_teratas = [];
$tren = $chart_tren;
foreach ($stok_cards as $i => $c) {
    $tren['series'][$i]['name'] = $c['kode'];
    $tren['warna'][$i] = $c['warna'];
    foreach ($chart_lokasi['series'][$i]['data'] ?? [] as $n => $nilai) {
        if ($nilai > 0) {
            $lokasi_teratas[] = ['nama' => $chart_lokasi['categories'][$n], 'nilai' => $nilai, 'satuan' => $c['satuan'] . ' ' . $c['kode']];
        }
    }
    if ($i > 1) {
        continue;
    }
    $hari = $chart_tren['series'][$i]['data'] ?? [];
    $tujuh = array_sum(array_slice($hari, -7));
    $sebelum = array_sum(array_slice($hari, -14, 7));
    $beda = $sebelum > 0 ? (int) round(($tujuh - $sebelum) / $sebelum * 100) : null;
    $tiles[] = ['label' => 'Keluar ' . $c['kode'] . ' 7 hari terakhir', 'value' => format_angka($tujuh), 'unit' => $c['satuan'], 'hint' => $beda === null ? 'Hari ini ' . $c['keluar_hari_ini_fmt'] : ($beda > 0 ? '+' : '') . $beda . '% dari 7 hari sebelumnya'];
}
usort($lokasi_teratas, fn(array $a, array $b): int => $b['nilai'] <=> $a['nilai']);
$tiles[] = ['label' => 'Truk hari ini', 'value' => (int) $ringkasan_lini1['total_truk_hari_ini'], 'hint' => 'Pindah stok lewat truk'];
$tiles[] = ['label' => 'Transaksi bulan ini', 'value' => $ringkasan['transaksi_bulan_ini'], 'hint' => $ringkasan['transaksi_hari_ini'] . ' hari ini, ' . $ringkasan['input_saya_hari_ini'] . ' dari saya'];
$satuan_tren = array_values(array_unique($satuan));
?>
<?php if ($peringatan): ?>
  <div class="card lp-notice lp-notice-warning mb-3" role="status">
    <div class="card-body py-3 d-flex gap-3 align-items-center">
      <span class="lp-stat-icon bg-yellow-lt"><i class="ti ti-alert-triangle" aria-hidden="true"></i></span>
      <ul class="mb-0 list-unstyled">
        <?php foreach ($peringatan as $p): ?>
          <li><strong><?= e($p['nama']) ?></strong> <?= $p['status'] === 'habis' ? 'sudah habis' : 'menipis' ?>. Sisa <?= e($p['sisa_fmt']) ?> <?= e($p['satuan']) ?>, minimum <?= e($p['stok_minimum_fmt']) ?> <?= e($p['satuan']) ?>.</li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
<?php endif; ?>

<div class="row row-cards mb-3">
  <?php foreach ($tiles as $stat): ?><div class="col-6 col-xl-3"><?php require __DIR__ . '/../partials/stat-card.php'; ?></div><?php endforeach; ?>
</div>

<div class="row row-cards mb-3">
  <div class="col-12 col-xl-8 order-2 order-xl-1">
    <section class="card h-100" aria-label="Pengeluaran per hari">
          <div class="card-header justify-content-between">
            <h2 class="card-title">Pengeluaran per hari</h2>
            <div class="lp-segmen" role="radiogroup" aria-label="Rentang hari" data-rentang="chart-tren">
              <?php foreach ([7, 14, 30] as $n): ?>
                <input type="radio" name="rentang" id="rentang-<?= $n ?>" value="<?= $n ?>"<?= $n === 14 ? ' checked' : '' ?>><label for="rentang-<?= $n ?>"><?= $n ?> hari</label>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="card-body">
              <div class="lp-chart" id="chart-tren" data-chart="tumpuk" data-hari="14" data-source="chart-tren-data"<?= count($satuan_tren) === 1 ? ' data-unit="' . e($satuan_tren[0]) . '"' : '' ?> role="img" aria-label="Grafik batang pengeluaran harian per jenis pupuk"><span class="sk sk-grafik"></span></div>
            <script type="application/json" id="chart-tren-data"><?= json_encode($tren, $json_flags) ?></script>
          </div>
        </section>
  </div>
  <div class="col-12 col-xl-4 order-1 order-xl-2">
    <section class="card h-100" aria-label="Sisa stok">
      <?php if ($stok_cards): ?>
      <div class="card-header justify-content-between">
        <h2 class="card-title">Sisa stok</h2>
        <?php if (count($stok_cards) > 1): ?>
          <select class="form-select lp-pilih" aria-label="Pilih jenis pupuk" data-pilih-panel>
            <?php foreach ($stok_cards as $c): ?><option value="stok-<?= (int) $c['jenis_pupuk_id'] ?>"><?= e($c['kode']) ?></option><?php endforeach; ?>
          </select>
        <?php endif; ?>
      </div>
      <div class="card-body">
        <?php foreach ($stok_cards as $i => $c): ?>
          <div id="stok-<?= (int) $c['jenis_pupuk_id'] ?>" data-panel<?= $i === 0 ? '' : ' hidden' ?>>
            <div class="lp-saldo"><?= e($c['sisa_fmt']) ?> <small><?= e($c['satuan']) ?></small></div>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2 small text-secondary">
              <span class="badge <?= $status_badge[$c['status']] ?>"><?= $status_label[$c['status']] ?></span>
              <span><?= $c['persen_terhadap_minimum'] !== null ? 'Batas minimum ' . e($c['stok_minimum_fmt'] . ' ' . $c['satuan']) : 'Stok minimum tidak dipantau' ?></span>
            </div>
            <div class="row g-2 my-3">
              <div class="col"><a href="<?= e(url('/pengeluaran/harian')) ?>" class="btn btn-primary w-100"><i class="ti ti-table-plus me-1" aria-hidden="true"></i>Input harian</a></div>
              <div class="col"><a href="<?= e(url('/laporan')) ?>" class="btn w-100">Cetak laporan</a></div>
            </div>
            <div class="lp-kotak">
              <?php if (!empty($c['kompartemen'])): ?>
                <div class="d-flex justify-content-between small mb-2">
                  <span class="fw-semibold text-body">Kompartemen</span>
                  <span class="text-secondary"><?= count($c['kompartemen']) ?> tempat</span>
                </div>
                <div class="lp-dompet mb-3">
                  <?php foreach ($c['kompartemen'] as $km): ?>
                    <div><div class="nama"><?= e($km['nama']) ?></div><div class="nilai"><?= e($km['sisa_fmt']) ?></div><div class="lp-isi" aria-hidden="true"><span style="width: <?= (float) $c['sisa'] > 0 ? round(max(0, (float) $km['sisa']) / (float) $c['sisa'] * 100, 1) : 0 ?>%"></span></div></div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <dl class="d-flex justify-content-between flex-wrap gap-2 m-0 small">
                <div><dt class="fw-normal text-secondary">Masuk bulan ini</dt><dd class="m-0 fw-semibold text-body"><?= e($c['masuk_bulan_ini_fmt']) ?></dd></div>
                <div><dt class="fw-normal text-secondary">Keluar bulan ini</dt><dd class="m-0 fw-semibold text-body"><?= e($c['keluar_bulan_ini_fmt']) ?></dd></div>
              </dl>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
        <div class="card-body"><?php $empty = ['icon' => 'ti ti-packages', 'title' => 'Belum ada jenis pupuk', 'text' => 'Tambahkan jenis pupuk di Master Data agar stok tampil di sini.']; require __DIR__ . '/../partials/empty-state.php'; ?></div>
      <?php endif; ?>
    </section>
  </div>
</div>

<div class="row row-cards mb-3">
  <div class="col-12 col-xl-4 d-flex flex-column gap-3">
    <section class="card" aria-label="Kapal sedang dimuat">
      <div class="card-header justify-content-between">
        <h2 class="card-title">Kapal sedang dimuat</h2>
        <a href="<?= e(url('/kapal')) ?>" class="btn btn-sm">Semua<span class="visually-hidden"> kapal</span></a>
      </div>
      <?php if ($kapal_aktif): ?>
        <ul class="lp-kapal-daftar">
          <?php foreach ($kapal_aktif as $ka): ?>
            <li>
              <a href="<?= e(url('/kapal/' . (int) $ka['id'])) ?>">
                <span class="nama"><?= e($ka['nama_kapal']) ?></span>
                <span class="persen"><?= (int) $ka['persen'] ?>%</span>
                <small><?= e($ka['gudang_tujuan']) ?></small>
                <small class="sisa">Sisa <?= e($ka['balance_fmt']) ?> dari <?= e($ka['party_fmt']) ?> Ton</small>
                <span class="lp-isi" aria-hidden="true"><span style="width: <?= max(0, min(100, (float) $ka['persen'])) ?>%"></span></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <div class="card-body pt-0 text-secondary">Tidak ada kapal yang sedang dimuat.</div>
      <?php endif; ?>
    </section>
    <section class="card flex-fill" aria-label="Keperluan">
      <div class="card-header justify-content-between">
        <h2 class="card-title">Keperluan bulan ini</h2>
        <?php if (count($chart_keperluan_per_jenis) > 1): ?>
          <select class="form-select lp-pilih" aria-label="Pilih jenis pupuk untuk keperluan" data-pilih-panel>
            <?php foreach ($chart_keperluan_per_jenis as $i => $kj): ?><option value="kep-panel-<?= (int) $i ?>"><?= e($kj['kode']) ?></option><?php endforeach; ?>
          </select>
        <?php endif; ?>
      </div>
      <div class="card-body">
        <?php foreach ($chart_keperluan_per_jenis as $i => $kj): ?>
          <div id="kep-panel-<?= (int) $i ?>" data-panel<?= $i === 0 ? '' : ' hidden' ?>>
            <?php if ($kj['labels']): ?>
              <?php $batang = array_slice(array_map(fn($n, $v) => ['nama' => $n, 'nilai' => $v, 'satuan' => $kj['satuan']], $kj['labels'], $kj['series']), 0, 6); require __DIR__ . '/../partials/daftar-batang.php'; ?>
            <?php else: ?><p class="text-secondary m-0">Belum ada pemakaian <?= e($kj['kode']) ?> bulan ini</p><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </div>
  <div class="col-12 col-xl-8">
    <section class="card h-100" aria-label="Pengeluaran terbaru">
      <?php if ($pengeluaran_terbaru): ?>
      <div class="lp-alat">
        <h2 class="card-title me-auto">Pengeluaran terbaru</h2>
        <?php $kode_terbaru = array_unique(array_column($pengeluaran_terbaru, 'jenis_kode')); ?>
        <?php if (count($kode_terbaru) > 1): ?>
          <div class="lp-segmen" role="radiogroup" aria-label="Saring jenis pupuk">
            <input type="radio" name="saring" id="saring-semua" value="" data-saring="#tabel-terbaru" checked><label for="saring-semua">Semua</label>
            <?php foreach ($kode_terbaru as $k): ?><input type="radio" name="saring" id="saring-<?= e($k) ?>" value="<?= e($k) ?>" data-saring="#tabel-terbaru"><label for="saring-<?= e($k) ?>"><?= e($k) ?></label><?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php $alat_target = '#tabel-terbaru'; $alat_label = 'Cari lokasi atau petugas'; require __DIR__ . '/../partials/cari-tabel.php'; ?>
        <a href="<?= e(url('/pengeluaran')) ?>" class="btn">Lihat semua</a>
      </div>
      <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover table-mobile-cards" id="tabel-terbaru">
          <caption class="visually-hidden">Pengeluaran terbaru</caption>
          <thead><tr><th scope="col">Lokasi</th><th scope="col">Jenis</th><th scope="col" class="text-end">Jumlah</th><th scope="col">Tanggal</th><th scope="col">Petugas</th><th scope="col" class="w-1"><span class="visually-hidden">Aksi</span></th></tr></thead>
          <tbody>
            <?php foreach ($pengeluaran_terbaru as $r): ?>
              <tr data-jenis="<?= e($r['jenis_kode']) ?>">
                <td data-label="Lokasi"><span class="fw-semibold text-body"><?= e($r['lokasi_nama']) ?></span></td>
                <td data-label="Jenis" class="text-nowrap"><span class="lp-dot" style="--jenis: <?= e($r['warna']) ?>" aria-hidden="true"></span><?= e($r['jenis_kode']) ?></td>
                <td data-label="Jumlah" class="num fw-semibold"><?= e($r['jumlah_fmt']) ?> <span class="text-secondary fw-normal"><?= e($r['satuan']) ?></span></td>
                <td data-label="Tanggal" class="text-nowrap"><?= e($r['tanggal_fmt']) ?></td>
                <td data-label="Petugas"><?= e($r['petugas']) ?></td>
                <td class="td-actions"><?php if ($r['can_edit']): ?><a href="<?= e(url('/pengeluaran/' . $r['id'] . '/edit')) ?>" class="btn btn-sm btn-icon btn-ghost-primary" aria-label="Ubah pengeluaran <?= e($r['lokasi_nama']) ?>" title="Ubah"><i class="ti ti-pencil" aria-hidden="true"></i></a><?php endif; ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
        <div class="card-header"><h2 class="card-title">Pengeluaran terbaru</h2></div>
        <div class="card-body"><?php $empty = ['icon' => 'ti ti-receipt-off', 'title' => 'Belum ada pengeluaran', 'text' => 'Pengeluaran yang dicatat akan muncul di sini.', 'action_url' => url('/pengeluaran/harian'), 'action_label' => 'Input harian']; require __DIR__ . '/../partials/empty-state.php'; ?></div>
      <?php endif; ?>
    </section>
  </div>
</div>

<div class="row row-cards">
  <div class="col-12">
    <section class="card h-100" aria-label="Lokasi terbanyak">
      <div class="card-header"><h2 class="card-title">Lokasi terbanyak bulan ini</h2></div>
      <div class="card-body">
        <?php if ($lokasi_teratas): ?>
          <?php $batang = array_slice($lokasi_teratas, 0, 6); require __DIR__ . '/../partials/daftar-batang.php'; ?>
        <?php else: ?><p class="text-secondary m-0">Belum ada pengeluaran bulan ini</p><?php endif; ?>
      </div>
    </section>
  </div>
</div>
