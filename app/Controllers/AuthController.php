<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Repositories\PengaturanRepository;
use App\Services\AuthService;

class AuthController extends Controller
{
    private AuthService $authService;
    private PengaturanRepository $pengaturanRepo;

    public function __construct()
    {
        $this->authService = new AuthService();
        $this->pengaturanRepo = new PengaturanRepository();
    }

    public function showLogin(Request $request): Response
    {
        $lockedUntil = RateLimiter::checkLock('', $request->ip());
        $pengaturan = $this->pengaturanRepo->get();

        $instansi = [
            'nama'     => $pengaturan['nama_instansi'] ?? 'Laporan Pupuk',
            'logo_url' => !empty($pengaturan['logo_path']) ? url('/' . $pengaturan['logo_path']) : null,
        ];

        return $this->view('auth.login', [
            'page_title'   => 'Login - Masuk ke Sistem',
            'old_username' => (string) old('username', ''),
            'locked_until' => $lockedUntil,
            'instansi'     => $instansi,
        ], 'auth');
    }

    public function login(Request $request): Response
    {
        $username = trim((string) $request->post('username', ''));
        $password = (string) $request->post('password', '');

        Validator::validate([
            'username' => $username,
            'password' => $password,
        ], [
            'username' => 'required',
            'password' => 'required',
        ]);

        $user = $this->authService->attempt($username, $password, $request->ip());

        if ((int) $user['must_change_password'] === 1) {
            $this->flash('warning', 'Anda wajib mengubah password bawaan sebelum dapat menggunakan sistem.');
            return $this->redirect(url('/profil/password'));
        }

        $this->flash('success', "Selamat datang, {$user['nama']}!");
        return $this->redirect(url('/dashboard'));
    }

    public function logout(Request $request): Response
    {
        $this->authService->logout();
        $this->flash('success', 'Anda telah berhasil logout.');
        return $this->redirect(url('/login'));
    }
}
