<div class="modal fade" id="modal-cari" tabindex="-1" aria-label="Cari menu atau data" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form class="modal-body" method="get" action="<?= e(url('/pengeluaran')) ?>" role="search" data-cari-cepat>
        <div class="input-icon">
          <span class="input-icon-addon"><i class="ti ti-search" aria-hidden="true"></i></span>
          <input type="search" name="q" class="form-control" placeholder="Cari menu, keperluan, atau petugas" aria-label="Cari" autocomplete="off">
        </div>
        <div class="lp-cari-hasil">
          <?php foreach ([...array_values($menu_utama), ...$menu_kelola] as $m): ?>
            <a href="<?= e($m['url']) ?>" data-hasil><i class="<?= e($m['icon']) ?>" aria-hidden="true"></i><?= e($m['label']) ?></a>
          <?php endforeach; ?>
          <a href="<?= e(url('/pengeluaran')) ?>" data-cari-data hidden><i class="ti ti-arrow-up-right" aria-hidden="true"></i><span>Cari di data pengeluaran</span></a>
        </div>
      </form>
    </div>
  </div>
</div>
