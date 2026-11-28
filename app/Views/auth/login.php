<?php
/** Kontrak §3.1: $app_name, $flash, $errors, $csrf_field, $old_username, $locked_until, $instansi{nama, logo_url}. */
$locked = !empty($locked_until);
?>
<main class="lp-auth">
  <div class="card card-md lp-auth-card">
    <div class="card-body p-4 p-sm-5">
      <div class="text-center mb-4">
        <?php if (!empty($instansi['logo_url'])): ?>
          <img src="<?= e($instansi['logo_url']) ?>" alt="Logo <?= e($instansi['nama']) ?>" class="lp-auth-logo mb-2">
        <?php else: ?>
          <span class="lp-brand-mark mx-auto mb-3" style="width:52px;height:52px" aria-hidden="true"><i class="ti ti-plant-2" style="font-size:1.65rem"></i></span>
        <?php endif; ?>
        <h1 class="h2 mb-1">Masuk</h1>
        <p class="text-secondary mb-0"><?= e($app_name) ?></p>
      </div>

      <?php require __DIR__ . '/../partials/flash.php'; ?>
      <?php require __DIR__ . '/../partials/form-errors.php'; ?>

      <?php if ($locked): ?>
        <div class="modal modal-blur fade lp-dialog" id="modal-login-locked" tabindex="-1"
             role="alertdialog" aria-labelledby="modal-login-locked-title"
             aria-hidden="true" data-auto-modal="true">
          <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
            <div class="modal-content">
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
              <div class="modal-status bg-warning"></div>
              <div class="modal-body text-center py-4">
                <div class="lp-dialog-icon bg-warning-lt mx-auto mb-3">
                  <i class="ti ti-lock" aria-hidden="true"></i>
                </div>
                <h3 class="mb-2" id="modal-login-locked-title">Akun terkunci sementara</h3>
                <div class="text-secondary">Terlalu banyak percobaan masuk. Coba lagi pukul <strong><?= e($locked_until) ?></strong>.</div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-warning w-100" data-bs-dismiss="modal">Mengerti</button>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= e(url('/login')) ?>" autocomplete="on" novalidate data-once>
        <?= $csrf_field ?>
        <div class="mb-3">
          <label class="form-label" for="username">Username</label>
          <div class="input-icon">
            <span class="input-icon-addon"><i class="ti ti-user" aria-hidden="true"></i></span>
            <input type="text" id="username" name="username" class="form-control<?= !empty($errors['username']) ? ' is-invalid' : '' ?>"
                   value="<?= e($old_username) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required
                   <?= empty($old_username) ? 'autofocus' : '' ?><?= $locked ? ' disabled' : '' ?>
                   <?= !empty($errors['username']) ? 'aria-describedby="username-error" aria-invalid="true"' : '' ?>>
          </div>
          <?php $field = 'username'; require __DIR__ . '/../partials/field-error.php'; ?>
        </div>
        <div class="mb-3">
          <label class="form-label" for="password">Password</label>
          <div class="input-group input-group-flat">
            <input type="password" id="password" name="password" class="form-control<?= !empty($errors['password']) ? ' is-invalid' : '' ?>"
                   autocomplete="current-password" required<?= !empty($old_username) ? ' autofocus' : '' ?><?= $locked ? ' disabled' : '' ?>
                   <?= !empty($errors['password']) ? 'aria-describedby="password-error" aria-invalid="true"' : '' ?>>
            <span class="input-group-text">
              <button type="button" class="btn btn-link link-secondary p-0" data-toggle-password="password" aria-label="Tampilkan password" aria-pressed="false" style="min-height:auto">
                <i class="ti ti-eye" aria-hidden="true"></i>
              </button>
            </span>
          </div>
          <?php $field = 'password'; require __DIR__ . '/../partials/field-error.php'; ?>
        </div>
        <button type="submit" class="btn btn-primary w-100 btn-lg mt-2"<?= $locked ? ' disabled' : '' ?>>
          <i class="ti ti-login-2 me-1" aria-hidden="true"></i>Masuk
        </button>
      </form>
    </div>
  </div>
</main>
