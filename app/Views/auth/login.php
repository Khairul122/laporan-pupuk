<?php
$locked = !empty($locked_until);
?>
<main class="lp-auth">
  <div class="lp-auth-kotak">
    <div class="lp-auth-merek">
      <img src="<?= e(asset('img/pabrik-pim.jpg')) ?>" alt="Menara urea dan gudang pupuk di pabrik Pupuk Iskandar Muda" class="lp-auth-foto" width="1428" height="960">
      <div class="lp-auth-judul">
        <img src="<?= e(!empty($instansi['logo_url']) ? $instansi['logo_url'] : asset('img/logo-pim.jpg')) ?>" alt="Logo <?= e($instansi['nama'] ?? 'Pupuk Iskandar Muda') ?>" class="lp-auth-logo">
        <h1><?= e($app_name) ?></h1>
      </div>
      <p>Catat pengeluaran, pantau stok dan muatan kapal, lalu cetak Daily Stock</p>
    </div>
    <div class="lp-auth-isi">
      <h2 class="h1 mb-1">Masuk</h2>
      <p class="text-secondary mb-4">Gunakan akun dari admin</p>
      <?php require __DIR__ . '/../partials/flash.php'; ?>
      <?php require __DIR__ . '/../partials/form-errors.php'; ?>

      <?php if ($locked): ?>
        <div class="alert alert-warning" role="alert"><i class="ti ti-lock me-2" aria-hidden="true"></i><div>Akun terkunci sementara karena terlalu banyak percobaan masuk. Coba lagi pukul <strong><?= e($locked_until) ?></strong>.</div></div>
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
          Masuk
        </button>
      </form>
    </div>
  </div>
</main>
