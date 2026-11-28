<?php
/**
 * Modal dialog konfirmasi (satu untuk seluruh halaman: hapus, reset, nonaktifkan, logout).
 * Pemicu: <button data-bs-toggle="modal" data-bs-target="#modal-confirm-delete"
 *          data-action="URL POST" data-message="…" [data-title] [data-button] [data-variant] [data-icon]>
 * app.js mengisi action form & gaya dialog saat modal dibuka. Form membawa CSRF.
 */
?>
<div class="modal modal-blur fade lp-dialog" id="modal-confirm-delete" tabindex="-1"
     role="alertdialog" aria-labelledby="modal-confirm-delete-title" aria-hidden="true">
  <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
    <form class="modal-content" method="post" action="#">
      <?= $csrf_field ?>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      <div class="modal-status bg-danger" data-confirm-status></div>
      <div class="modal-body text-center py-4">
        <div class="lp-dialog-icon bg-danger-lt mx-auto mb-3" data-confirm-icon-wrap>
          <i class="ti ti-alert-triangle" data-confirm-icon aria-hidden="true"></i>
        </div>
        <h3 class="mb-2" id="modal-confirm-delete-title" data-confirm-title>Hapus data?</h3>
        <div class="text-secondary" data-confirm-message>Data ini akan dihapus permanen.</div>
      </div>
      <div class="modal-footer">
        <div class="w-100">
          <div class="row g-2">
            <div class="col"><button type="button" class="btn w-100" data-bs-dismiss="modal">Batal</button></div>
            <div class="col"><button type="submit" class="btn btn-danger w-100" data-confirm-button>Ya, hapus</button></div>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>
