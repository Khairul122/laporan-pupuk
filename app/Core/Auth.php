<?php

declare(strict_types=1);

namespace App\Core;

class Auth
{
    public static function user(): ?array
    {
        Session::start();
        return Session::get('user');
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user['id'] ?? null;
    }

    public static function role(): ?string
    {
        $user = self::user();
        return $user['role'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function isKaryawan(): bool
    {
        return self::role() === 'karyawan';
    }

    public static function mustChangePassword(): bool
    {
        $user = self::user();
        return !empty($user['must_change_password']);
    }

    public static function login(array $user): void
    {
        Session::start();
        Session::regenerate();

        // Inisial nama untuk avatar
        $words = preg_split('/\s+/', trim($user['nama'] ?? 'User'));
        $inisial = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $inisial .= mb_strtoupper(mb_substr($w, 0, 1));
        }

        $sessionUser = [
            'id'                   => (int) $user['id'],
            'nama'                 => (string) $user['nama'],
            'username'             => (string) $user['username'],
            'email'                => $user['email'] ?? null,
            'nip'                  => $user['nip'] ?? null,
            'jabatan'              => $user['jabatan'] ?? null,
            'role'                 => (string) $user['role'],
            'must_change_password' => (int) ($user['must_change_password'] ?? 0),
            'inisial'              => $inisial ?: 'U',
            'login_at'             => date('Y-m-d H:i:s'),
        ];

        Session::set('user', $sessionUser);
    }

    public static function logout(): void
    {
        Session::remove('user');
        Session::destroy();
    }

    public static function updateUser(array $newData): void
    {
        $currentUser = self::user();
        if ($currentUser !== null) {
            $updated = array_merge($currentUser, $newData);
            if (isset($newData['nama'])) {
                $words = preg_split('/\s+/', trim((string) $newData['nama']));
                $inisial = '';
                foreach (array_slice($words, 0, 2) as $w) {
                    $inisial .= mb_strtoupper(mb_substr($w, 0, 1));
                }
                $updated['inisial'] = $inisial ?: 'U';
            }
            Session::set('user', $updated);
        }
    }
}
