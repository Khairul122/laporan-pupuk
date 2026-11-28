<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\RateLimiter;
use App\Domain\Exception\ValidationException;
use App\Repositories\UserRepository;

class AuthService
{
    private UserRepository $userRepo;
    private ActivityLogService $logService;

    public function __construct(?UserRepository $userRepo = null, ?ActivityLogService $logService = null)
    {
        $this->userRepo = $userRepo ?? new UserRepository();
        $this->logService = $logService ?? new ActivityLogService();
    }

    public function attempt(string $username, string $password, string $ip): array
    {
        // 1. Cek Rate Limit
        $lockedUntil = RateLimiter::checkLock($username, $ip);
        if ($lockedUntil !== null) {
            throw new ValidationException(
                ['username' => ["Terlalu banyak percobaan gagal. Akun terkunci, coba lagi pukul {$lockedUntil}."]],
                "Terlalu banyak percobaan gagal. Akun terkunci, coba lagi pukul {$lockedUntil}."
            );
        }

        // 2. Ambil user
        $user = $this->userRepo->findByUsername($username);

        // Pesan seragam untuk keamanan (SPEC 4.1)
        $invalidMsg = ['username' => ['Username atau password salah.']];

        if (!$user || (int) $user['is_active'] !== 1) {
            RateLimiter::recordAttempt($username, $ip, false);
            $this->logService->log('login_gagal', 'auth', "Gagal login username: {$username}");
            throw new ValidationException($invalidMsg, 'Username atau password salah.');
        }

        if (!password_verify($password, $user['password_hash'])) {
            RateLimiter::recordAttempt($username, $ip, false);
            $this->logService->log('login_gagal', 'auth', "Gagal login username: {$username}", (int) $user['id']);
            throw new ValidationException($invalidMsg, 'Username atau password salah.');
        }

        // 3. Rehash jika diperlukan
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $this->userRepo->updatePassword((int) $user['id'], $newHash, (int) $user['must_change_password']);
        }

        // 4. Catat sukses login
        RateLimiter::recordAttempt($username, $ip, true);
        $this->userRepo->updateLastLogin((int) $user['id']);
        Auth::login($user);

        $this->logService->log('login', 'auth', "Pengguna {$user['nama']} ({$user['username']}) berhasil login.", (int) $user['id']);

        return $user;
    }

    public function logout(): void
    {
        $user = Auth::user();
        if ($user) {
            $this->logService->log('logout', 'auth', "Pengguna {$user['nama']} logout.", (int) $user['id']);
        }
        Auth::logout();
    }

    public function changePassword(int $userId, string $oldPassword, string $newPassword, string $confirmPassword): void
    {
        $user = $this->userRepo->findById($userId);
        if (!$user) {
            throw new ValidationException(['password_lama' => ['Pengguna tidak ditemukan.']]);
        }

        if (!password_verify($oldPassword, $user['password_hash'])) {
            throw new ValidationException(['password_lama' => ['Password lama tidak cocok.']]);
        }

        if ($newPassword !== $confirmPassword) {
            throw new ValidationException(['password_baru_konfirmasi' => ['Konfirmasi password baru tidak cocok.']]);
        }

        if (mb_strlen($newPassword) < 8) {
            throw new ValidationException(['password_baru' => ['Password baru minimal 8 karakter.']]);
        }

        // Wajib mengandung huruf dan angka (SPEC 4.14)
        if (!preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            throw new ValidationException(['password_baru' => ['Password baru harus mengandung kombinasi huruf dan angka.']]);
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->userRepo->updatePassword($userId, $hash, 0);

        // Update status di session
        Auth::updateUser(['must_change_password' => 0]);

        $this->logService->log('ubah_password', 'auth', "Pengguna {$user['nama']} berhasil mengubah password.", $userId);
    }
}
