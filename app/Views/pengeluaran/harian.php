<?php
require __DIR__ . '/../partials/form-helpers.php';
$json_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
$cetak_baris = function (int|string $i, array $b) use ($grup, $opsi_kategori, $inv): void {
    $id = fn(string $f): string => "baris-{$i}-{$f}";
    $name = fn(string $f): string => "baris[{$i}][{$f}]";
    $isi = fn(string $f): string => is_scalar($b[$f] ?? null) ? (string) $b[$f] : '';
?>
  <tr data-baris>
    <td class="lp-no text-secondary"><?= is_int($i) ? $i + 1 : '' ?></td>
    <td data-label="Lokasi / tujuan"><input type="text" id="<?= $id('lokasi') ?>" name="<?= $name('lokasi') ?>" data-f="lokasi" list="daftar-lokasi" class="form-control<?= $inv($id('lokasi')) ?>" value="<?= e($isi('lokasi')) ?>" maxlength="100" autocomplete="off" aria-label="Lokasi atau tujuan" placeholder="Ketik nama lokasi"></td>
    <td data-label="Jumlah (Ton)"><input type="text" id="<?= $id('jumlah') ?>" name="<?= $name('jumlah') ?>" data-f="jumlah" data-decimal inputmode="decimal" class="form-control text-end<?= $inv($id('jumlah')) ?>" value="<?= e($isi('jumlah')) ?>" autocomplete="off" aria-label="Jumlah dalam ton" placeholder="0,00"></td>
    <td data-label="Truk"><input type="text" id="<?= $id('truk') ?>" name="<?= $name('truk') ?>" data-f="truk" inputmode="numeric" class="form-control text-end<?= $inv($id('truk')) ?>" value="<?= e($isi('truk')) ?>" autocomplete="off" aria-label="Jumlah truk" placeholder="0"></td>
    <td data-label="Asal stok">
      <select id="<?= $id('kompartemen') ?>" name="<?= $name('kompartemen') ?>" data-f="kompartemen" class="form-select<?= $inv($id('kompartemen')) ?>" aria-label="Asal stok">
        <?php foreach ($grup as $g): ?>
          <optgroup label="<?= e($g['kode']) ?>">
            <?php foreach ($g['kompartemen'] as $k): ?>
              <option value="<?= (int) $k['id'] ?>" data-jenis="<?= e($g['kode']) ?>"<?= $isi('kompartemen') === (string) $k['id'] ? ' selected' : '' ?>><?= e($g['kode'] . ' - ' . $k['nama']) ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endforeach; ?>
      </select>
    </td>
    <td data-label="Kategori">
      <select id="<?= $id('kategori') ?>" name="<?= $name('kategori') ?>" data-f="kategori" class="form-select<?= $inv($id('kategori')) ?>" aria-label="Kategori">
        <?php foreach ($opsi_kategori as $o): ?>
          <option value="<?= e($o['value']) ?>"<?= $isi('kategori') === $o['value'] ? ' selected' : '' ?>><?= e($o['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </td>
    <td class="td-actions"><button type="button" class="btn btn-icon btn-ghost-secondary" data-kosongkan aria-label="Kosongkan baris" title="Kosongkan baris"><i class="ti ti-x" aria-hidden="true"></i></button></td>
  </tr>
<?php };
$jumlah_baris = min($maks_baris, max(10, count($baris)));
?>
<?php require __DIR__ . '/../partials/form-errors.php'; ?>
<form method="post" action="<?= e(url('/pengeluaran/harian')) ?>" class="card" novalidate data-once data-harian data-maks="<?= (int) $maks_baris ?>">
  <?= $csrf_field ?>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-6 col-md-3">
        <label class="form-label" for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" class="form-control<?= $inv('tanggal') ?>" value="<?= e($tanggal) ?>" max="<?= e($tanggal_max) ?>" required<?= $tanggal_terkunci ? ' readonly aria-readonly="true"' : '' ?><?= $aria('tanggal') ?>>
        <?= $ferr('tanggal') ?>
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label" for="shift">Shift</label>
        <select id="shift" name="shift" class="form-select<?= $inv('shift') ?>"<?= $aria('shift') ?>>
          <?php foreach ($opsi_shift as $s): ?>
            <option value="<?= e($s['value']) ?>"<?= $shift === $s['value'] ? ' selected' : '' ?>><?= e($s['label']) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $ferr('shift') ?>
      </div>
      <div class="col-12 col-md-6">
        <label class="form-label" for="petugas">Petugas</label>
        <input type="text" id="petugas" name="petugas" class="form-control<?= $inv('petugas') ?>" value="<?= e($petugas) ?>" maxlength="100" required<?= $aria('petugas') ?>>
        <?= $ferr('petugas') ?>
      </div>
    </div>
    <p class="form-hint mt-3 mb-0"><i class="ti ti-clipboard me-1" aria-hidden="true"></i>Bisa salin dari Excel: blok kolom lokasi sampai jumlah, lalu tempel di kolom lokasi. Angka yang ikut tersalin adalah angka yang tampil di Excel. Muatan kapal dicatat di menu <a href="<?= e(url('/kapal')) ?>">Loading kapal</a>.</p>
  </div>
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-mobile-cards lp-harian">
      <caption class="visually-hidden">Baris pengeluaran</caption>
      <thead><tr>
        <th scope="col" class="w-1">No</th><th scope="col">Lokasi / tujuan</th><th scope="col" class="text-end">Jumlah (Ton)</th><th scope="col" class="text-end">Truk</th><th scope="col">Asal stok</th><th scope="col">Kategori</th><th scope="col" class="w-1"><span class="visually-hidden">Aksi</span></th>
      </tr></thead>
      <tbody>
        <?php for ($i = 0; $i < $jumlah_baris; $i++) { $cetak_baris($i, is_array($baris[$i] ?? null) ? $baris[$i] : []); } ?>
      </tbody>
    </table>
  </div>
  <template id="templat-baris"><?php $cetak_baris('__i__', []); ?></template>
  <datalist id="daftar-lokasi">
    <?php foreach ($lokasi as $l): ?><option value="<?= e($l['nama']) ?>"><?= e($l['wilayah'] !== 'LAINNYA' ? $l['wilayah'] : $l['jenis']) ?></option><?php endforeach; ?>
  </datalist>
  <script type="application/json" id="data-harian"><?= json_encode(['lokasi' => $lokasi, 'stok' => array_merge(...array_map(fn($g) => array_map(fn($k) => ['id' => $k['id'], 'nama' => $g['kode'] . ' ' . $k['nama'], 'sisa' => $k['sisa']], $g['kompartemen']), $grup ?: [['kode' => '', 'kompartemen' => []]]))], $json_flags) ?></script>
  <div class="card-footer d-flex flex-wrap gap-3 align-items-center lp-harian-footer">
    <button type="button" class="btn" data-tambah-baris><i class="ti ti-plus" aria-hidden="true"></i><span class="lp-teks-lebar">Tambah baris</span></button>
    <div class="me-auto small" data-ringkasan role="status" aria-live="polite">Belum ada baris terisi.</div>
    <button type="submit" class="btn btn-primary">Simpan semua</button>
  </div>
</form>
