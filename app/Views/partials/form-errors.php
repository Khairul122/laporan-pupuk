<?php
/** Ringkasan error validasi form ditampilkan sebagai message dialog box. Butuh $errors (array<string,string[]>). */
if (!empty($errors)): ?>
<div class="modal modal-blur fade lp-dialog" id="modal-form-errors" tabindex="-1"
     role="alertdialog" aria-labelledby="modal-form-errors-title"
     aria-hidden="true" data-auto-modal="true">
  <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
    <div class="modal-content">
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      <div class="modal-status bg-danger"></div>
      <div class="modal-body py-4">
        <div class="text-center mb-3">
          <div class="lp-dialog-icon bg-danger-lt mx-auto mb-3">
            <i class="ti ti-alert-circle" aria-hidden="true"></i>
          </div>
          <h3 class="mb-1" id="modal-form-errors-title">Periksa kembali isian berikut</h3>
          <div class="text-secondary small">Beberapa kolom perlu diperbaiki sebelum disimpan.</div>
        </div>
        <ul class="mb-0 ps-3 small text-start" id="form-errors">
          <?php foreach ($errors as $err_field => $err_msgs): ?>
            <li class="mb-1"><a href="#<?= e($err_field) ?>" class="text-danger text-decoration-none fw-medium" data-focus-field="<?= e($err_field) ?>"><?= e($err_msgs[0] ?? '') ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-danger w-100" data-bs-dismiss="modal">Perbaiki</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
