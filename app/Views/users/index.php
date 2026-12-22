<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <p class="text-secondary m-0 me-auto">Akun yang bisa masuk ke aplikasi. Reset password memaksa pengguna menggantinya saat login.</p>
  <a href="<?= e(url('/users/create')) ?>" class="btn btn-primary">Tambah pengguna</a>
</div>
<div class="card">
  <?php if ($rows): ?>
  <div class="lp-alat"><?php $alat_target = '#tabel-pengguna'; $alat_label = 'Cari nama atau jabatan'; require __DIR__ . '/../partials/cari-tabel.php'; ?></div>
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-hover table-mobile-cards" id="tabel-pengguna">
      <caption class="visually-hidden">Daftar pengguna</caption>
      <thead><tr><th scope="col">Pengguna</th><th scope="col">Jabatan / NIP</th><th scope="col">Peran</th><th scope="col">Status</th><th scope="col">Login terakhir</th><th scope="col" class="w-1"><span class="visually-hidden">Aksi</span></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $u): ?>
          <tr class="<?= $u['is_active'] ? '' : 'opacity-75' ?>">
            <td data-label="Pengguna">
              <div class="d-flex align-items-center gap-2 text-start">
                <span class="avatar avatar-sm lp-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($u['nama'], 0, 1))) ?></span>
                <div>
                  <div class="fw-semibold"><?= e($u['nama']) ?><?php if ($u['is_self']): ?> <span class="badge bg-blue-lt ms-1">Anda</span><?php endif; ?></div>
                  <div class="small text-secondary">@<?= e($u['username']) ?><?= $u['email'] ? ', ' . e($u['email']) : '' ?></div>
                </div>
              </div>
            </td>
            <td data-label="Jabatan"><?= e($u['jabatan'] ?? '–') ?><?php if ($u['nip']): ?><div class="small text-secondary">NIP <?= e($u['nip']) ?></div><?php endif; ?></td>
            <td data-label="Peran"><span class="badge <?= $u['role'] === 'admin' ? 'bg-primary-lt' : 'bg-azure-lt' ?>"><?= $u['role'] === 'admin' ? 'Admin' : 'Karyawan' ?></span></td>
            <td data-label="Status"><?= $u['is_active'] ? '<span class="badge bg-green-lt">Aktif</span>' : '<span class="badge bg-secondary-lt">Nonaktif</span>' ?></td>
            <td data-label="Login terakhir" class="small text-secondary"><?= e($u['last_login_fmt'] ?? 'Belum pernah') ?></td>
            <td class="td-actions text-nowrap">
              <a href="<?= e(url('/users/' . (int) $u['id'] . '/edit')) ?>" class="btn btn-sm btn-icon btn-ghost-primary" aria-label="Ubah <?= e($u['nama']) ?>" title="Ubah"><i class="ti ti-pencil" aria-hidden="true"></i></a>
              <?php if (!$u['is_self']): ?>
                <button type="button" class="btn btn-sm btn-icon btn-ghost-warning" data-bs-toggle="modal" data-bs-target="#modal-confirm-delete"
                        data-action="<?= e(url('/users/' . (int) $u['id'] . '/reset-password')) ?>" data-title="Reset password?" data-button="Ya, reset"
                        data-variant="warning" data-icon="ti-key"
                        data-message="<?= e('Password ' . $u['nama'] . ' akan direset dan ia wajib menggantinya saat login berikutnya.') ?>"
                        aria-label="Reset password <?= e($u['nama']) ?>" title="Reset password"><i class="ti ti-key" aria-hidden="true"></i></button>
                <button type="button" class="btn btn-sm btn-icon btn-ghost-<?= $u['is_active'] ? 'danger' : 'success' ?>" data-bs-toggle="modal" data-bs-target="#modal-confirm-delete"
                        data-action="<?= e(url('/users/' . (int) $u['id'] . '/toggle')) ?>"
                        data-title="<?= $u['is_active'] ? 'Nonaktifkan pengguna?' : 'Aktifkan pengguna?' ?>"
                        data-button="<?= $u['is_active'] ? 'Ya, nonaktifkan' : 'Ya, aktifkan' ?>"
                        data-variant="<?= $u['is_active'] ? 'danger' : 'success' ?>"
                        data-icon="ti-<?= $u['is_active'] ? 'user-off' : 'user-check' ?>"
                        data-message="<?= e($u['is_active'] ? $u['nama'] . ' tidak akan bisa masuk sampai diaktifkan kembali.' : $u['nama'] . ' akan diaktifkan kembali dan dapat masuk ke aplikasi.') ?>"
                        aria-label="<?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?> <?= e($u['nama']) ?>" title="<?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
                  <i class="ti ti-<?= $u['is_active'] ? 'user-off' : 'user-check' ?>" aria-hidden="true"></i>
                </button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div class="card-body"><?php $empty = ['icon' => 'ti ti-users', 'title' => 'Belum ada pengguna']; require __DIR__ . '/../partials/empty-state.php'; ?></div>
  <?php endif; ?>
</div>
