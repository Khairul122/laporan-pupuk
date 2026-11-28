<?php
/** Kontrak §3.2. */
$json_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$status_label = ['aman' => 'Aman', 'menipis' => 'Menipis', 'habis' => 'Habis'];
$status_badge = ['aman' => 'bg-green-lt', 'menipis' => 'bg-yellow-lt', 'habis' => 'bg-red-lt'];
$peringatan = array_values(array_filter($stok_cards, fn($c) => $c['status'] !== 'aman'));
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <p class="text-secondary m-0 me-auto">Ringkasan stok dan pengeluaran · <strong><?= e($bulan_label) ?></strong></p>
  <a href="<?= e(url('/pengeluaran/create')) ?>" class="btn btn-primary"><i class="ti ti-plus me-1" aria-hidden="true"></i>Catat pengeluaran</a>
</div>

<?php if ($peringatan): ?>
  <div class="card lp-notice lp-notice-warning mb-3" role="status">
    <div class="card-body py-3 d-flex gap-3 align-items-start">
      <span class="lp-stat-icon bg-yellow-lt flex-shrink-0"><i class="ti ti-alert-triangle" aria-hidden="true"></i></span>
      <div>
        <h2 class="h4 mb-1">Peringatan stok minimum</h2>
        <ul class="mb-0 ps-3 text-secondary">
          <?php foreach ($peringatan as $p): ?>
            <li><strong><?= e($p['nama']) ?></strong> <?= $p['status'] === 'habis' ? 'sudah habis' : 'menipis' ?> — sisa <?= e($p['sisa_fmt']) ?> <?= e($p['satuan']) ?> (minimum <?= e($p['stok_minimum_fmt']) ?> <?= e($p['satuan']) ?>)</li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </div>
<?php endif; ?>

<!-- Kartu stok per jenis -->
<div class="row row-cards mb-3">
  <?php foreach ($stok_cards as $c): ?>
    <div class="col-12 col-md-6">
      <article class="card lp-stok-card card-hover h-100 is-<?= e($c['status']) ?>" style="--jenis: <?= e($c['warna']) ?>" aria-labelledby="stok-<?= (int) $c['jenis_pupuk_id'] ?>">
        <div class="card-body lp-stok-head">
          <div class="d-flex align-items-start gap-3">
            <span class="lp-stok-chip" aria-hidden="true"><?= e($c['kode']) ?></span>
            <div class="flex-fill min-w-0">
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <h2 class="h3 m-0" id="stok-<?= (int) $c['jenis_pupuk_id'] ?>"><?= e($c['nama']) ?></h2>
                <span class="badge <?= $status_badge[$c['status']] ?>"><?= $status_label[$c['status']] ?></span>
              </div>
              <div class="text-secondary small mt-1">Sisa stok saat ini</div>
              <div class="lp-stok-sisa mt-1"><?= e($c['sisa_fmt']) ?> <span class="fs-4 fw-normal text-secondary"><?= e($c['satuan']) ?></span></div>
            </div>
          </div>
          <?php if ($c['persen_terhadap_minimum'] !== null): $pct = max(0, min(100, (int) $c['persen_terhadap_minimum'])); ?>
            <div class="mt-3">
              <div class="d-flex justify-content-between small text-secondary mb-1">
                <span>Terhadap stok minimum (<?= e($c['stok_minimum_fmt']) ?> <?= e($c['satuan']) ?>)</span>
                <span><?= (int) $c['persen_terhadap_minimum'] ?>%</span>
              </div>
              <div class="progress progress-sm" role="progressbar" aria-label="Sisa stok <?= e($c['nama']) ?> terhadap minimum" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar <?= $c['status'] === 'aman' ? '' : ($c['status'] === 'menipis' ? 'bg-yellow' : 'bg-red') ?>" style="width: <?= $pct ?>%;<?= $c['status'] === 'aman' ? ' background: ' . e($c['warna']) : '' ?>"></div>
              </div>
            </div>
          <?php else: ?>
            <div class="small text-secondary mt-3">Stok minimum tidak dipantau.</div>
          <?php endif; ?>
          <?php if (!empty($c['kompartemen'])): ?>
            <div class="d-flex flex-wrap gap-1 mt-3">
              <?php foreach ($c['kompartemen'] as $km): ?>
                <span class="badge bg-secondary-lt fw-normal">
                  <?= e($km['nama']) ?>: <strong class="ms-1"><?= e($km['sisa_fmt']) ?></strong>
                </span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
        <div class="card-footer bg-transparent">
          <dl class="row g-2 m-0 lp-mini-stat">
            <div class="col-4"><dt>Masuk bln ini</dt><dd><?= e($c['masuk_bulan_ini_fmt']) ?></dd></div>
            <div class="col-4"><dt>Keluar hari ini</dt><dd><?= e($c['keluar_hari_ini_fmt']) ?></dd></div>
            <div class="col-4"><dt>Keluar bln ini</dt><dd><?= e($c['keluar_bulan_ini_fmt']) ?></dd></div>
          </dl>
        </div>
      </article>
    </div>
  <?php endforeach; ?>
  <?php if (!$stok_cards): ?>
    <div class="col-12"><div class="card"><div class="card-body">
      <?php $empty = ['icon' => 'ti ti-packages', 'title' => 'Belum ada jenis pupuk', 'text' => 'Tambahkan jenis pupuk di Master Data agar stok tampil di sini.']; require __DIR__ . '/../partials/empty-state.php'; ?>
    </div></div></div>
  <?php endif; ?>
</div>

<!-- Ringkasan Lini I & Status Loading Kapal Aktif (v2) -->
<?php if (!empty($ringkasan_lini1) || isset($kapal_aktif)): ?>
<div class="row row-cards mb-3">
  <?php if (!empty($ringkasan_lini1)): ?>
  <div class="col-12 col-lg-5">
    <div class="card h-100">
      <div class="card-header">
        <h2 class="card-title"><i class="ti ti-truck-loading" aria-hidden="true"></i>Pengeluaran Lini I · <?= e($ringkasan_lini1['tanggal_fmt'] ?? 'Hari ini') ?></h2>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-4">
            <div class="small text-secondary">NPK Hari Ini</div>
            <div class="fw-bold fs-3 num"><?= e($ringkasan_lini1['npk_hari_ini_fmt'] ?? '0,00') ?> <span class="fs-6 fw-normal text-secondary">Ton</span></div>
          </div>
          <div class="col-4">
            <div class="small text-secondary">H2O2 Hari Ini</div>
            <div class="fw-bold fs-3 num"><?= e($ringkasan_lini1['h2o2_hari_ini_fmt'] ?? '0,00') ?> <span class="fs-6 fw-normal text-secondary">Ton</span></div>
          </div>
          <div class="col-4">
            <div class="small text-secondary">Total Truk</div>
            <div class="fw-bold fs-3 num"><?= (int) ($ringkasan_lini1['total_truk_hari_ini'] ?? 0) ?> <span class="fs-6 fw-normal text-secondary">Truk</span></div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>
  <div class="col-12 <?= !empty($ringkasan_lini1) ? 'col-lg-7' : '' ?>">
    <div class="card h-100">
      <div class="card-header">
        <h2 class="card-title"><i class="ti ti-ship" aria-hidden="true"></i>Loading Kapal Aktif</h2>
        <a href="<?= e(url('/kapal')) ?>" class="btn btn-sm ms-auto">Semua kapal</a>
      </div>
      <div class="card-body">
        <?php if (!empty($kapal_aktif)): ?>
          <div class="d-flex flex-column gap-3">
            <?php foreach ($kapal_aktif as $ka): ?>
              <div>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                  <div>
                    <a href="<?= e(url('/kapal/' . (int) $ka['id'])) ?>" class="fw-semibold text-reset"><?= e($ka['nama_kapal']) ?></a>
                    <span class="small text-secondary ms-1">· <?= e($ka['gudang_tujuan']) ?></span>
                  </div>
                  <div class="small num">
                    <strong><?= e($ka['kumulatif_fmt']) ?></strong> / <?= e($ka['party_fmt']) ?> Ton
                    <span class="text-secondary ms-1">(Sisa <?= e($ka['balance_fmt']) ?>)</span>
                  </div>
                </div>
                <div class="progress progress-sm">
                  <div class="progress-bar bg-primary" style="width: <?= (int) $ka['persen'] ?>%" role="progressbar" aria-valuenow="<?= (int) $ka['persen'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="text-secondary small">Tidak ada pengapalan berstatus CONTINUED saat ini.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Kartu ringkasan -->
<div class="row row-cards mb-3">
  <div class="col-6 col-lg-3"><?php $stat = ['label' => 'Transaksi hari ini', 'value' => $ringkasan['transaksi_hari_ini'], 'icon' => 'ti ti-receipt', 'rgb' => '14, 122, 95']; require __DIR__ . '/../partials/stat-card.php'; ?></div>
  <div class="col-6 col-lg-3"><?php $stat = ['label' => 'Transaksi bulan ini', 'value' => $ringkasan['transaksi_bulan_ini'], 'icon' => 'ti ti-calendar-stats', 'rgb' => '32, 107, 196']; require __DIR__ . '/../partials/stat-card.php'; ?></div>
  <div class="col-6 col-lg-3"><?php $stat = ['label' => 'Lokasi/blok aktif', 'value' => $ringkasan['lokasi_aktif'], 'icon' => 'ti ti-map-pin', 'rgb' => '174, 62, 201']; require __DIR__ . '/../partials/stat-card.php'; ?></div>
  <div class="col-6 col-lg-3"><?php $stat = ['label' => 'Input saya hari ini', 'value' => $ringkasan['input_saya_hari_ini'], 'icon' => 'ti ti-user-check', 'rgb' => '230, 119, 0']; require __DIR__ . '/../partials/stat-card.php'; ?></div>
</div>

<!-- Grafik -->
<div class="row row-cards mb-3">
  <div class="col-12">
    <div class="card">
      <div class="card-header">
        <h2 class="card-title"><i class="ti ti-chart-area-line" aria-hidden="true"></i>Tren pengeluaran 30 hari terakhir</h2>
      </div>
      <div class="card-body">
        <div class="lp-chart" data-chart="area" data-source="chart-tren-data" role="img" aria-label="Grafik area tren pengeluaran harian per jenis pupuk selama 30 hari terakhir"></div>
        <script type="application/json" id="chart-tren-data"><?= json_encode($chart_tren, $json_flags) ?></script>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-7">
    <div class="card h-100">
      <div class="card-header"><h2 class="card-title"><i class="ti ti-chart-bar" aria-hidden="true"></i>Pengeluaran per lokasi · <?= e($bulan_label) ?></h2></div>
      <div class="card-body">
        <div class="lp-chart-sm" data-chart="bar" data-source="chart-lokasi-data" role="img" aria-label="Grafik batang pengeluaran per lokasi bulan ini"></div>
        <script type="application/json" id="chart-lokasi-data"><?= json_encode($chart_lokasi, $json_flags) ?></script>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-5">
    <div class="card h-100">
      <div class="card-header"><h2 class="card-title"><i class="ti ti-chart-donut-3" aria-hidden="true"></i>Pemakaian per keperluan · <?= e($bulan_label) ?></h2></div>
      <div class="card-body">
        <?php
        // Satu donat per jenis pupuk agar kg dan liter tidak dijumlahkan (temuan QA).
        // Kontrak baru: $chart_keperluan_per_jenis (lihat docs/UI-NOTES.md). Tanpa data itu → pemberitahuan.
        $kep_jenis = isset($chart_keperluan_per_jenis) && is_array($chart_keperluan_per_jenis) ? array_values($chart_keperluan_per_jenis) : null;
        ?>
        <?php if ($kep_jenis): ?>
          <?php if (count($kep_jenis) > 1): ?>
            <div class="btn-group w-100 mb-3" role="group" aria-label="Pilih jenis pupuk untuk grafik keperluan" data-chart-tabs>
              <?php foreach ($kep_jenis as $i => $kj): ?>
                <input type="radio" class="btn-check" name="kep-jenis" id="kep-jenis-<?= (int) $i ?>" value="kep-panel-<?= (int) $i ?>"<?= $i === 0 ? ' checked' : '' ?>>
                <label class="btn" for="kep-jenis-<?= (int) $i ?>"><span class="lp-dot" style="--jenis: <?= e($kj['warna']) ?>" aria-hidden="true"></span><?= e($kj['kode']) ?></label>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <?php foreach ($kep_jenis as $i => $kj): ?>
            <div id="kep-panel-<?= (int) $i ?>" data-chart-panel<?= $i === 0 ? '' : ' hidden' ?>>
              <div class="lp-chart-sm" data-chart="donut" data-source="chart-keperluan-<?= (int) $i ?>" data-unit="<?= e($kj['satuan']) ?>"
                   data-empty="Belum ada pemakaian <?= e($kj['kode']) ?> bulan ini." role="img"
                   aria-label="Grafik donat pemakaian <?= e($kj['nama']) ?> per keperluan bulan ini, total <?= e($kj['total_fmt'] . ' ' . $kj['satuan']) ?>"></div>
              <script type="application/json" id="chart-keperluan-<?= (int) $i ?>"><?= json_encode(['labels' => $kj['labels'], 'series' => $kj['series'], 'color' => $kj['warna']], $json_flags) ?></script>
              <p class="text-center text-secondary small mt-2 mb-0">Total <?= e($kj['nama']) ?>: <strong class="text-body"><?= e($kj['total_fmt']) ?> <?= e($kj['satuan']) ?></strong></p>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <?php $empty = ['icon' => 'ti ti-chart-donut-3', 'title' => 'Grafik per jenis belum tersedia', 'text' => 'Pemakaian NPK (kg) dan H2O2 (liter) tidak digabung karena satuannya berbeda. Grafik tampil setelah data per jenis tersedia.']; require __DIR__ . '/../partials/empty-state.php'; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Pengeluaran terbaru -->
<div class="card">
  <div class="card-header">
    <h2 class="card-title"><i class="ti ti-clock" aria-hidden="true"></i>Pengeluaran terbaru</h2>
    <div class="card-actions"><a href="<?= e(url('/pengeluaran')) ?>" class="btn btn-sm">Lihat semua <i class="ti ti-arrow-right ms-1" aria-hidden="true"></i></a></div>
  </div>
  <?php if ($pengeluaran_terbaru): ?>
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-hover table-mobile-cards">
      <thead><tr><th>Tanggal</th><th>Jenis</th><th class="text-end">Jumlah</th><th>Lokasi</th><th>Keperluan</th><th>Petugas</th></tr></thead>
      <tbody>
        <?php foreach ($pengeluaran_terbaru as $r): ?>
          <tr>
            <td data-label="Tanggal"><?= e($r['tanggal_fmt']) ?></td>
            <td data-label="Jenis"><span class="badge lp-jenis-badge" style="--jenis: <?= e($r['warna']) ?>"><?= e($r['jenis_kode']) ?></span></td>
            <td data-label="Jumlah" class="num fw-semibold"><?= e($r['jumlah_fmt']) ?> <span class="text-secondary fw-normal"><?= e($r['satuan']) ?></span></td>
            <td data-label="Lokasi"><?= e($r['lokasi_nama']) ?></td>
            <td data-label="Keperluan" class="text-wrap"><?= e($r['keperluan']) ?></td>
            <td data-label="Petugas"><?= e($r['petugas']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div class="card-body"><?php $empty = ['icon' => 'ti ti-receipt-off', 'title' => 'Belum ada pengeluaran', 'text' => 'Pengeluaran yang dicatat akan muncul di sini.', 'action_url' => url('/pengeluaran/create'), 'action_label' => 'Catat pengeluaran']; require __DIR__ . '/../partials/empty-state.php'; ?></div>
  <?php endif; ?>
</div>
