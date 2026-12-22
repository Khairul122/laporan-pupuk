<?php
$aksi_nama = ['create' => 'Tambah', 'update' => 'Ubah', 'delete' => 'Hapus', 'login' => 'Masuk', 'login_gagal' => 'Gagal masuk', 'logout' => 'Keluar', 'cetak' => 'Cetak', 'export' => 'Unduh', 'ubah_password' => 'Ganti password'];
$aksi_badge = ['create' => 'bg-green-lt', 'update' => 'bg-blue-lt', 'delete' => 'bg-red-lt', 'login' => 'bg-teal-lt', 'login_gagal' => 'bg-orange-lt', 'logout' => 'bg-secondary-lt', 'cetak' => 'bg-purple-lt', 'export' => 'bg-purple-lt'];
?>
<form method="get" action="<?= e(url('/log-aktivitas')) ?>" class="card lp-filter mb-3" role="search" aria-label="Filter log aktivitas">
  <div class="card-body">
    <div class="row g-3 align-items-end">
      <div class="col-6 col-md-3"><label class="form-label" for="l-mulai">Dari tanggal</label><input type="date" id="l-mulai" name="mulai" class="form-control" value="<?= e($filter['mulai'] ?? '') ?>"></div>
      <div class="col-6 col-md-3"><label class="form-label" for="l-selesai">Sampai tanggal</label><input type="date" id="l-selesai" name="selesai" class="form-control" value="<?= e($filter['selesai'] ?? '') ?>"></div>
      <div class="col-6 col-md-2">
        <label class="form-label" for="l-user">Pengguna</label>
        <select id="l-user" name="user_id" class="form-select">
          <option value="">Semua</option>
          <?php foreach ($opsi_user as $o): ?><option value="<?= (int) $o['id'] ?>"<?= (int) ($filter['user_id'] ?? 0) === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['nama']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label" for="l-modul">Modul</label>
        <select id="l-modul" name="modul" class="form-select">
          <option value="">Semua</option>
          <?php foreach ($opsi_modul as $m): ?><option value="<?= e($m) ?>"<?= ($filter['modul'] ?? '') === $m ? ' selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $m))) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-fill">Terapkan</button>
        <a href="<?= e(url('/log-aktivitas')) ?>" class="btn" aria-label="Hapus filter"><i class="ti ti-x" aria-hidden="true"></i></a>
      </div>
    </div>
  </div>
</form>

<div class="card">
  <?php if ($rows): ?>
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-mobile-cards">
      <caption class="visually-hidden">Log aktivitas</caption>
      <thead><tr><th scope="col">Waktu</th><th scope="col">Pengguna</th><th scope="col">Aksi</th><th scope="col">Modul</th><th scope="col">Deskripsi</th><th scope="col">IP</th><th scope="col" class="w-1"><span class="visually-hidden">Detail</span></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $i => $l): ?>
          <tr>
            <td data-label="Waktu" class="text-nowrap small"><?= e($l['waktu_fmt']) ?></td>
            <td data-label="Pengguna"><?= e($l['user'] ?? 'Sistem') ?></td>
            <td data-label="Aksi"><span class="badge <?= $aksi_badge[$l['aksi']] ?? 'bg-secondary-lt' ?>"><?= e($aksi_nama[$l['aksi']] ?? $l['aksi']) ?></span></td>
            <td data-label="Modul"><?= e(ucfirst(str_replace('_', ' ', $l['modul']))) ?></td>
            <td data-label="Deskripsi" class="text-wrap"><?= e($l['deskripsi']) ?></td>
            <td data-label="IP" class="small text-secondary font-monospace"><?= e($l['ip'] ?? '–') ?></td>
            <td class="td-actions">
              <?php if ($l['ada_detail']): ?>
                <button class="btn btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#log-detail-<?= (int) $i ?>" aria-expanded="false" aria-controls="log-detail-<?= (int) $i ?>">Detail</button>
              <?php endif; ?>
            </td>
          </tr>
          <?php if ($l['ada_detail']): ?>
            <tr class="collapse" id="log-detail-<?= (int) $i ?>">
              <td colspan="7" class="bg-light">
                <div class="row g-3">
                  <div class="col-12 col-md-6"><div class="small fw-semibold mb-1">Data lama</div><pre class="lp-json m-0"><?= e($l['data_lama_json'] ?? '-') ?></pre></div>
                  <div class="col-12 col-md-6"><div class="small fw-semibold mb-1">Data baru</div><pre class="lp-json m-0"><?= e($l['data_baru_json'] ?? '-') ?></pre></div>
                </div>
              </td>
            </tr>
          <?php endif; ?>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php require __DIR__ . '/../partials/pagination.php'; ?>
  <?php else: ?>
    <div class="card-body"><?php $empty = ['icon' => 'ti ti-history-off', 'title' => 'Tidak ada aktivitas', 'text' => 'Tidak ada catatan yang cocok dengan filter.']; require __DIR__ . '/../partials/empty-state.php'; ?></div>
  <?php endif; ?>
</div>
