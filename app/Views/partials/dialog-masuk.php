<div class="modal modal-blur fade lp-dialog" id="modal-masuk" tabindex="-1"
     role="dialog" aria-labelledby="modal-masuk-judul" aria-describedby="modal-masuk-isi"
     aria-hidden="true" data-auto-modal="true">
  <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
    <div class="modal-content">
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      <div class="modal-body text-center py-4">
        <div class="lp-dialog-icon bg-success-lt mx-auto mb-3"><i class="ti ti-circle-check" aria-hidden="true"></i></div>
        <h3 class="mb-2" id="modal-masuk-judul">Berhasil masuk</h3>
        <div class="text-secondary" id="modal-masuk-isi">Anda masuk sebagai <?= e($auth_user['nama']) ?>.</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary w-100" data-bs-dismiss="modal" data-fokus-awal>Lanjutkan</button>
      </div>
    </div>
  </div>
</div>
