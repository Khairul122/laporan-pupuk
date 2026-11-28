<?php
/** Kontrak §3.8 (form). */
require __DIR__ . '/../partials/form-helpers.php';
$v_role = (string) old('role', $item['role']);
$v_active = (string) old('is_active', $item['is_active'] ? '1' : '0');
?>
<div class="row justify-content-center">
  <div class="col-12 col-lg-9 col-xl-8">
    <?php require __DIR__ . '/../partials/form-errors.php'; ?>
    <form method="post" action="<?= e($action_url) ?>" class="card" novalidate data-once>
      <?= $csrf_field ?>
      <div class="card-header"><h2 class="card-title"><i class="ti ti-user-<?= $mode === 'edit' ? 'edit' : 'plus' ?>" aria-hidden="true"></i><?= $mode === 'edit' ? 'Ubah pengguna' : 'Tambah pengguna' ?></h2></div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-12 col-md-6">
            <label class="form-label" for="nama">Nama lengkap <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="nama" name="nama" class="form-control<?= $inv('nama') ?>" required maxlength="100" value="<?= e(old('nama', $item['nama'])) ?>" autocomplete="off"<?= $aria('nama') ?>>
            <?= $ferr('nama') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="username">Username <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="username" name="username" class="form-control<?= $inv('username') ?>" required maxlength="50" value="<?= e(old('username', $item['username'])) ?>" autocapitalize="none" spellcheck="false" autocomplete="off"<?= $aria('username') ?>>
            <?= $ferr('username') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="email">Email <span class="text-secondary fw-normal">(opsional)</span></label>
            <input type="email" id="email" name="email" class="form-control<?= $inv('email') ?>" maxlength="150" value="<?= e(old('email', $item['email'])) ?>" autocomplete="off"<?= $aria('email') ?>>
            <?= $ferr('email') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="nip">NIP <span class="text-secondary fw-normal">(opsional)</span></label>
            <input type="text" id="nip" name="nip" class="form-control<?= $inv('nip') ?>" maxlength="30" inputmode="numeric" value="<?= e(old('nip', $item['nip'])) ?>"<?= $aria('nip') ?>>
            <?= $ferr('nip') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="jabatan">Jabatan <span class="text-secondary fw-normal">(opsional)</span></label>
            <input type="text" id="jabatan" name="jabatan" class="form-control<?= $inv('jabatan') ?>" maxlength="100" value="<?= e(old('jabatan', $item['jabatan'])) ?>"<?= $aria('jabatan') ?>>
            <?= $ferr('jabatan') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="role">Peran <span class="req" aria-hidden="true">*</span></label>
            <select id="role" name="role" class="form-select<?= $inv('role') ?>" required<?= $aria('role') ?>>
              <?php foreach ($opsi_role as $o): ?>
                <option value="<?= e($o['value']) ?>"<?= $v_role === $o['value'] ? ' selected' : '' ?>><?= e($o['label']) ?></option>
              <?php endforeach; ?>
            </select>
            <?= $ferr('role') ?>
          </div>

          <?php if ($password_required): ?>
          <div class="col-12"><hr class="my-1"><p class="text-secondary small mb-0">Password awal — pengguna wajib menggantinya saat login pertama. Minimal 8 karakter, berisi huruf dan angka.</p></div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="password">Password <span class="req" aria-hidden="true">*</span></label>
            <input type="password" id="password" name="password" class="form-control<?= $inv('password') ?>" required minlength="8" autocomplete="new-password"<?= $aria('password') ?>>
            <?= $ferr('password') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="password_konfirmasi">Ulangi password <span class="req" aria-hidden="true">*</span></label>
            <input type="password" id="password_konfirmasi" name="password_konfirmasi" class="form-control<?= $inv('password_konfirmasi') ?>" required minlength="8" autocomplete="new-password"<?= $aria('password_konfirmasi') ?>>
            <?= $ferr('password_konfirmasi') ?>
          </div>
          <?php endif; ?>

          <div class="col-12">
            <input type="hidden" name="is_active" value="0">
            <label class="form-check form-switch form-switch-lg mb-0">
              <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"<?= $v_active === '1' ? ' checked' : '' ?>>
              <span class="form-check-label">Akun aktif — boleh login</span>
            </label>
            <?= $ferr('is_active') ?>
          </div>
        </div>
      </div>
      <div class="card-footer d-flex flex-wrap gap-2 justify-content-end">
        <a href="<?= e(url('/users')) ?>" class="btn">Batal</a>
        <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1" aria-hidden="true"></i>Simpan</button>
      </div>
    </form>
  </div>
</div>
