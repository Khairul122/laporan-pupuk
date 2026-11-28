<?php
/** Kontrak §3.11 (password). $wajib_ganti → alert + menu disembunyikan (layout membaca $wajib_ganti). */
require __DIR__ . '/../partials/form-helpers.php';
$pw_fields = [
    'password_lama' => ['Password lama', 'current-password'],
    'password_baru' => ['Password baru', 'new-password'],
    'password_baru_konfirmasi' => ['Ulangi password baru', 'new-password'],
];
?>
<div class="row justify-content-center">
  <div class="col-12 col-md-8 col-lg-6">
    <?php if ($wajib_ganti): ?>
      <div class="card lp-notice lp-notice-info mb-3" role="status">
        <div class="card-body py-3 d-flex gap-3 align-items-start">
          <span class="lp-stat-icon bg-azure-lt flex-shrink-0"><i class="ti ti-shield-lock" aria-hidden="true"></i></span>
          <div><h2 class="h4 mb-1">Ganti password dulu</h2><div class="text-secondary">Demi keamanan, Anda wajib mengganti password sebelum memakai menu lain.</div></div>
        </div>
      </div>
    <?php endif; ?>
    <?php require __DIR__ . '/../partials/form-errors.php'; ?>
    <form method="post" action="<?= e(url('/profil/password')) ?>" class="card" novalidate data-once>
      <?= $csrf_field ?>
      <div class="card-header"><h2 class="card-title"><i class="ti ti-key" aria-hidden="true"></i>Ganti password</h2></div>
      <div class="card-body">
        <?php foreach ($pw_fields as $pw_name => [$pw_label, $pw_auto]): ?>
          <div class="mb-3">
            <label class="form-label" for="<?= $pw_name ?>"><?= $pw_label ?> <span class="req" aria-hidden="true">*</span></label>
            <div class="input-group input-group-flat">
              <input type="password" id="<?= $pw_name ?>" name="<?= $pw_name ?>" class="form-control<?= $inv($pw_name) ?>" required autocomplete="<?= $pw_auto ?>"
                     <?= $pw_name !== 'password_lama' ? 'minlength="8"' : '' ?><?= $pw_name === 'password_baru' && empty($errors[$pw_name]) ? ' aria-describedby="pw-rule"' : $aria($pw_name) ?>>
              <span class="input-group-text">
                <button type="button" class="btn btn-link link-secondary p-0" style="min-height:auto" data-toggle-password="<?= $pw_name ?>" aria-label="Tampilkan password" aria-pressed="false"><i class="ti ti-eye" aria-hidden="true"></i></button>
              </span>
            </div>
            <?php if ($pw_name === 'password_baru'): ?><div class="form-hint mt-1" id="pw-rule">Minimal 8 karakter, berisi huruf dan angka.</div><?php endif; ?>
            <?= $ferr($pw_name) ?>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="card-footer d-flex flex-wrap gap-2 justify-content-end">
        <?php if (!$wajib_ganti): ?><a href="<?= e(url('/profil')) ?>" class="btn">Batal</a><?php endif; ?>
        <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1" aria-hidden="true"></i>Simpan password</button>
      </div>
    </form>
  </div>
</div>
