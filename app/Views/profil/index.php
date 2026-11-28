<?php
/** Kontrak §3.11 (profil). Username & role hanya tampil. */
require __DIR__ . '/../partials/form-helpers.php';
?>
<div class="row row-cards justify-content-center">
  <div class="col-12 col-lg-4">
    <div class="card lp-stat">
      <div class="card-body text-center py-4">
        <span class="avatar avatar-xl lp-avatar mb-3" aria-hidden="true"><?= e($auth_user['inisial']) ?></span>
        <h2 class="h3 m-0"><?= e($item['nama']) ?></h2>
        <div class="text-secondary">@<?= e($item['username']) ?></div>
        <div class="mt-2"><span class="badge <?= $item['role'] === 'admin' ? 'bg-primary-lt' : 'bg-azure-lt' ?>"><?= $item['role'] === 'admin' ? 'Admin' : 'Karyawan' ?></span></div>
        <a href="<?= e(url('/profil/password')) ?>" class="btn w-100 mt-4"><i class="ti ti-key me-1" aria-hidden="true"></i>Ganti password</a>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-8">
    <?php require __DIR__ . '/../partials/form-errors.php'; ?>
    <form method="post" action="<?= e(url('/profil')) ?>" class="card" novalidate data-once>
      <?= $csrf_field ?>
      <div class="card-header"><h2 class="card-title"><i class="ti ti-user-circle" aria-hidden="true"></i>Data diri</h2></div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label" for="nama">Nama lengkap <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="nama" name="nama" class="form-control<?= $inv('nama') ?>" required maxlength="100" value="<?= e(old('nama', $item['nama'])) ?>" autocomplete="name"<?= $aria('nama') ?>>
            <?= $ferr('nama') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="username-ro">Username</label>
            <input type="text" id="username-ro" class="form-control" value="<?= e($item['username']) ?>" readonly aria-readonly="true">
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control<?= $inv('email') ?>" maxlength="150" value="<?= e(old('email', $item['email'])) ?>" autocomplete="email"<?= $aria('email') ?>>
            <?= $ferr('email') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="nip">NIP</label>
            <input type="text" id="nip" name="nip" class="form-control<?= $inv('nip') ?>" maxlength="30" inputmode="numeric" value="<?= e(old('nip', $item['nip'])) ?>"<?= $aria('nip') ?>>
            <?= $ferr('nip') ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label" for="jabatan">Jabatan</label>
            <input type="text" id="jabatan" name="jabatan" class="form-control<?= $inv('jabatan') ?>" maxlength="100" value="<?= e(old('jabatan', $item['jabatan'])) ?>" autocomplete="organization-title"<?= $aria('jabatan') ?>>
            <?= $ferr('jabatan') ?>
          </div>
        </div>
      </div>
      <div class="card-footer d-flex justify-content-end">
        <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1" aria-hidden="true"></i>Simpan profil</button>
      </div>
    </form>
  </div>
</div>
