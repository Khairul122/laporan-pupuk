<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Domain\Exception\ValidationException;
use App\Domain\Policy\UserPolicy;
use App\Repositories\UserRepository;

class UserService
{
    private UserRepository $userRepo;
    private ActivityLogService $logService;

    public function __construct(?UserRepository $userRepo = null, ?ActivityLogService $logService = null)
    {
        $this->userRepo = $userRepo ?? new UserRepository();
        $this->logService = $logService ?? new ActivityLogService();
    }

    public function getUserRows(): array
    {
        $currentId = (int) Auth::id();
        $all = $this->userRepo->all();
        $rows = [];

        foreach ($all as $u) {
            $id = (int) $u['id'];
            $rows[] = [
                'id'             => $id,
                'nama'           => (string) $u['nama'],
                'username'       => (string) $u['username'],
                'email'          => $u['email'] ?? null,
                'nip'            => $u['nip'] ?? null,
                'jabatan'        => $u['jabatan'] ?? null,
                'role'           => (string) $u['role'],
                'is_active'      => (bool) $u['is_active'],
                'last_login_fmt' => !empty($u['last_login_at']) ? tanggal_indo(substr((string) $u['last_login_at'], 0, 10), true) . ' ' . substr((string) $u['last_login_at'], 11, 5) : null,
                'is_self'        => $id === $currentId,
            ];
        }

        return $rows;
    }

    public function createUser(array $data): int
    {
        $password = $data['password'] ?? 'Admin#2026';
        $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        $data['must_change_password'] = 1; // Wajib ubah password saat login pertama

        $id = $this->userRepo->create($data);
        $this->logService->log('create', 'user', "Menambah pengguna baru: {$data['nama']} ({$data['username']})", $id, null, [
            'nama'     => $data['nama'],
            'username' => $data['username'],
            'role'     => $data['role'],
        ]);

        return $id;
    }

    public function updateUser(int $id, array $data): void
    {
        $currentId = (int) Auth::id();
        $adminCount = $this->userRepo->countActiveAdmins();

        // Validasi aturan admin terakhir (UserPolicy)
        if (!UserPolicy::canChangeRole($id, $data['role'], $adminCount, $currentId)) {
            throw new ValidationException(['role' => ['Tidak dapat menurunkan role admin terakhir. Sistem harus memiliki minimal satu admin aktif.']]);
        }

        if (empty($data['is_active']) && !UserPolicy::canDeactivate($id, $adminCount, $currentId)) {
            throw new ValidationException(['is_active' => ['Tidak dapat menonaktifkan admin terakhir yang sedang aktif.']]);
        }

        $old = $this->userRepo->findById($id);
        $this->userRepo->update($id, $data);

        $this->logService->log('update', 'user', "Memperbarui data pengguna: {$data['nama']}", $id, $old, $data);
    }

    public function toggleUser(int $id): void
    {
        $currentId = (int) Auth::id();
        $adminCount = $this->userRepo->countActiveAdmins();

        $user = $this->userRepo->findById($id);
        if (!$user) {
            throw new ValidationException(['user' => ['Pengguna tidak ditemukan.']]);
        }

        // Jika akan dinonaktifkan
        if ((int) $user['is_active'] === 1 && !UserPolicy::canDeactivate($id, $adminCount, $currentId)) {
            throw new ValidationException(['is_active' => ['Tidak dapat menonaktifkan admin terakhir yang sedang aktif.']]);
        }

        $this->userRepo->toggleStatus($id);
        $newStatus = (int) $user['is_active'] === 1 ? 'nonaktif' : 'aktif';
        $this->logService->log('update', 'user', "Mengubah status pengguna {$user['nama']} menjadi {$newStatus}", $id);
    }

    public function resetPassword(int $id, string $newPassword = 'Password#123'): void
    {
        $user = $this->userRepo->findById($id);
        if (!$user) {
            throw new ValidationException(['user' => ['Pengguna tidak ditemukan.']]);
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->userRepo->updatePassword($id, $hash, 1); // Wajib ganti password

        $this->logService->log('update', 'user', "Mereset password pengguna: {$user['nama']}", $id);
    }

    public function deleteUser(int $id): void
    {
        $currentId = (int) Auth::id();
        if ($id === $currentId) {
            throw new ValidationException(['user' => ['Anda tidak dapat menghapus akun Anda sendiri.']]);
        }

        $adminCount = $this->userRepo->countActiveAdmins();
        $user = $this->userRepo->findById($id);
        if ($user && $user['role'] === 'admin' && $adminCount <= 1) {
            throw new ValidationException(['user' => ['Tidak dapat menghapus admin terakhir.']]);
        }

        $this->userRepo->delete($id);
        $this->logService->log('delete', 'user', "Menghapus pengguna: {$user['nama']}", $id, $user, null);
    }
}
