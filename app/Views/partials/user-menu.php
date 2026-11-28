<?php
/** Dropdown pengguna. Butuh $auth_user, $csrf_field, $hide_menu, $dropdown_id. */
$is_admin_role = ($auth_user['role'] ?? '') === 'admin';
?>
<div class="nav-item dropdown">
  <a href="#" class="nav-link d-flex lh-1 p-0 px-2" data-bs-toggle="dropdown" aria-label="Menu pengguna <?= e($auth_user['nama']) ?>" aria-expanded="false" id="<?= e($dropdown_id) ?>">
    <span class="avatar avatar-sm lp-avatar" aria-hidden="true"><?= e($auth_user['inisial']) ?></span>
    <span class="d-none d-xl-block ps-2 text-start">
      <span class="d-block fw-semibold"><?= e($auth_user['nama']) ?></span>
      <span class="d-block mt-1 small text-secondary"><?= e($auth_user['jabatan'] ?? ($is_admin_role ? 'Administrator' : 'Karyawan')) ?></span>
    </span>
  </a>
  <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow" aria-labelledby="<?= e($dropdown_id) ?>">
    <div class="dropdown-header">
      <span class="badge lp-role-badge <?= $is_admin_role ? 'bg-primary-lt' : 'bg-azure-lt' ?>"><?= $is_admin_role ? 'Admin' : 'Karyawan' ?></span>
      <span class="ms-1 text-secondary">@<?= e($auth_user['username']) ?></span>
    </div>
    <?php if (!$hide_menu): ?>
      <a href="<?= e(url('/profil')) ?>" class="dropdown-item"><i class="ti ti-user-circle me-2" aria-hidden="true"></i>Profil saya</a>
    <?php endif; ?>
    <a href="<?= e(url('/profil/password')) ?>" class="dropdown-item"><i class="ti ti-key me-2" aria-hidden="true"></i>Ganti password</a>
    <div class="dropdown-divider"></div>
    <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#modal-confirm-delete"
            data-action="<?= e(url('/logout')) ?>" data-title="Keluar dari aplikasi?" data-button="Ya, keluar"
            data-variant="danger" data-icon="ti-logout"
            data-message="Sesi Anda akan diakhiri dan Anda perlu masuk kembali untuk melanjutkan.">
      <i class="ti ti-logout me-2" aria-hidden="true"></i>Keluar
    </button>
  </div>
</div>
