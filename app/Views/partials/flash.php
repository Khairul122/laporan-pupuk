<?php
/** Pesan flash dari $flash (success|error|warning) ditampilkan sebagai message dialog box. */
$flash_map = [
    'error'   => ['danger',  'ti-alert-circle',   'Gagal'],
    'warning' => ['warning', 'ti-alert-triangle', 'Perhatian'],
    'success' => ['success', 'ti-circle-check',   'Berhasil'],
];
$flash_items = [];
foreach ($flash_map as $flash_key => [$flash_var, $flash_icon, $flash_title]) {
    if (!empty($flash[$flash_key])) {
        $flash_items[] = [
            'variant' => $flash_var,
            'icon'    => $flash_icon,
            'title'   => $flash_title,
            'message' => (string) $flash[$flash_key],
        ];
    }
}
if ($flash_items):
    $primary_flash = $flash_items[0];
    $is_alert = $primary_flash['variant'] !== 'success';
    $btn_cls = $primary_flash['variant'] === 'danger' ? 'danger' : ($primary_flash['variant'] === 'warning' ? 'warning' : 'primary');
?>
<div class="modal modal-blur fade lp-dialog" id="modal-flash-dialog" tabindex="-1"
     role="<?= $is_alert ? 'alertdialog' : 'dialog' ?>" aria-labelledby="modal-flash-title"
     aria-hidden="true" data-auto-modal="true">
  <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
    <div class="modal-content">
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      <div class="modal-status bg-<?= e($primary_flash['variant']) ?>"></div>
      <div class="modal-body text-center py-4">
        <div class="lp-dialog-icon bg-<?= e($primary_flash['variant']) ?>-lt mx-auto mb-3">
          <i class="ti <?= e($primary_flash['icon']) ?>" aria-hidden="true"></i>
        </div>
        <h3 class="mb-2" id="modal-flash-title"><?= e($primary_flash['title']) ?></h3>
        <?php if (count($flash_items) === 1): ?>
          <div class="text-secondary"><?= e($primary_flash['message']) ?></div>
        <?php else: ?>
          <div class="text-start small">
            <?php foreach ($flash_items as $fi): ?>
              <div class="mb-2"><strong><?= e($fi['title']) ?>:</strong> <span class="text-secondary"><?= e($fi['message']) ?></span></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-<?= e($btn_cls) ?> w-100" data-bs-dismiss="modal">Mengerti</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
