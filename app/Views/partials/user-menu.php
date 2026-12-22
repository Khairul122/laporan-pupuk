<?php
$is_admin_role = ($auth_user['role'] ?? '') === 'admin';
?>
<div class="dropdown">
  <button type="button" class="lp-pill lp-user" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu pengguna <?= e($auth_user['nama']) ?>">
    <span class="avatar lp-avatar" aria-hidden="true"><?= e($auth_user['inisial']) ?></span>
    <span class="d-none d-xl-block">
      <strong><?= e($auth_user['nama']) ?></strong>
      <small><?= e($auth_user['jabatan'] ?? ($is_admin_role ? 'Admin' : 'Karyawan')) ?></small>
    </span>
    <i class="ti ti-chevron-down d-none d-xl-block" aria-hidden="true"></i>
  </button>
  <div class="dropdown-menu dropdown-menu-end">
    <div class="dropdown-header d-flex align-items-center gap-2">
      <span class="badge <?= $is_admin_role ? 'bg-primary-lt' : 'bg-secondary-lt' ?>"><?= $is_admin_role ? 'Admin' : 'Karyawan' ?></span>
      <span class="text-secondary">@<?= e($auth_user['username']) ?></span>
    </div>
    <?php if (!$hide_menu): ?>
      <a href="<?= e(url('/profil')) ?>" class="dropdown-item"><i class="ti ti-user-circle me-2" aria-hidden="true"></i>Profil saya</a>
    <?php endif; ?>
    <a href="<?= e(url('/profil/password')) ?>" class="dropdown-item"><i class="ti ti-key me-2" aria-hidden="true"></i>Ganti password</a>
    <button type="button" class="dropdown-item d-lg-none" data-ganti-tema><i class="ti ti-moon me-2" aria-hidden="true"></i>Ganti mode terang/gelap</button>
    <div class="dropdown-divider"></div>
    <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#modal-confirm-delete" <?php require __DIR__ . '/atribut-keluar.php'; ?>>
      <i class="ti ti-logout me-2" aria-hidden="true"></i>Keluar
    </button>
  </div>
</div>
