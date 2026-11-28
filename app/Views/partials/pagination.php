<?php
/** Paginasi dari $pagination {page, per_page, total, last_page, base_url}. base_url sudah membawa query filter. */
$pg = $pagination ?? null;
if ($pg && (int) $pg['total'] > 0):
    $pg_page = (int) $pg['page'];
    $pg_last = max(1, (int) $pg['last_page']);
    $pg_from = ($pg_page - 1) * (int) $pg['per_page'] + 1;
    $pg_to = min((int) $pg['total'], $pg_page * (int) $pg['per_page']);
    $pg_sep = str_contains($pg['base_url'], '?') ? '&' : '?';
    $pg_url = fn(int $p) => $pg['base_url'] . $pg_sep . 'page=' . $p;
    $pg_start = max(1, $pg_page - 2);
    $pg_end = min($pg_last, $pg_page + 2);
?>
<div class="card-footer d-flex flex-column flex-sm-row align-items-center gap-2">
  <p class="m-0 text-secondary small">Menampilkan <strong><?= e($pg_from) ?>–<?= e($pg_to) ?></strong> dari <strong><?= e($pg['total']) ?></strong> data</p>
  <?php if ($pg_last > 1): ?>
  <nav class="ms-sm-auto" aria-label="Halaman">
    <ul class="pagination m-0">
      <li class="page-item<?= $pg_page <= 1 ? ' disabled' : '' ?>">
        <a class="page-link" href="<?= $pg_page <= 1 ? '#' : e($pg_url($pg_page - 1)) ?>" aria-label="Sebelumnya"<?= $pg_page <= 1 ? ' tabindex="-1" aria-disabled="true"' : '' ?>><i class="ti ti-chevron-left" aria-hidden="true"></i></a>
      </li>
      <?php if ($pg_start > 1): ?>
        <li class="page-item"><a class="page-link" href="<?= e($pg_url(1)) ?>">1</a></li>
        <?php if ($pg_start > 2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
      <?php endif; ?>
      <?php for ($p = $pg_start; $p <= $pg_end; $p++): ?>
        <li class="page-item<?= $p === $pg_page ? ' active' : '' ?>">
          <a class="page-link" href="<?= e($pg_url($p)) ?>"<?= $p === $pg_page ? ' aria-current="page"' : '' ?>><?= $p ?></a>
        </li>
      <?php endfor; ?>
      <?php if ($pg_end < $pg_last): ?>
        <?php if ($pg_end < $pg_last - 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
        <li class="page-item"><a class="page-link" href="<?= e($pg_url($pg_last)) ?>"><?= $pg_last ?></a></li>
      <?php endif; ?>
      <li class="page-item<?= $pg_page >= $pg_last ? ' disabled' : '' ?>">
        <a class="page-link" href="<?= $pg_page >= $pg_last ? '#' : e($pg_url($pg_page + 1)) ?>" aria-label="Berikutnya"<?= $pg_page >= $pg_last ? ' tabindex="-1" aria-disabled="true"' : '' ?>><i class="ti ti-chevron-right" aria-hidden="true"></i></a>
      </li>
    </ul>
  </nav>
  <?php endif; ?>
</div>
<?php endif; ?>
