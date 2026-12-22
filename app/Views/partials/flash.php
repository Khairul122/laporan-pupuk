<?php
$flash_map = [
    'error'   => ['danger',  'ti-alert-circle'],
    'warning' => ['warning', 'ti-alert-triangle'],
    'success' => ['success', 'ti-circle-check'],
];
if (str_contains((string) ($content ?? ''), 'id="modal-form-errors"')) {
    $flash['error'] = null;
}
foreach ($flash_map as $flash_key => [$flash_var, $flash_icon]): if (!empty($flash[$flash_key])): ?>
<div class="alert alert-<?= $flash_var ?> alert-dismissible" role="<?= $flash_var === 'success' ? 'status' : 'alert' ?>">
  <i class="ti <?= $flash_icon ?> me-2" aria-hidden="true"></i><div><?= e((string) $flash[$flash_key]) ?></div>
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
</div>
<?php endif; endforeach; ?>
