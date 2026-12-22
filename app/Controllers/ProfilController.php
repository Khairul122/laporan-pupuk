<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\UserRepository;
use App\Services\ActivityLogService;
use App\Services\AuthService;

class ProfilController extends Controller
{
    private UserRepository $userRepo;
    private AuthService $authService;
    private ActivityLogService $logService;

    public function __construct()
    {
        $this->userRepo = new UserRepository();
        $this->authService = new AuthService();
        $this->logService = new ActivityLogService();
    }

    public function index(Request $request): Response
    {
        $user = $this->userRepo->findById(Auth::id());

        return $this->view('profil.index', [
            'page_title'  => 'Profil saya',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Profil', 'url' => null],
            ],
            'item'        => [
                'nama'     => $user['nama'] ?? '',
                'username' => $user['username'] ?? '',
                'email'    => $user['email'] ?? '',
                'nip'      => $user['nip'] ?? '',
                'jabatan'  => $user['jabatan'] ?? '',
                'role'     => $user['role'] ?? '',
            ],
        ]);
    }

    public function update(Request $request): Response
    {
        $userId = Auth::id();
        $user = $this->userRepo->findById($userId);

        $data = [
            'nama'    => trim((string) $request->post('nama', '')),
            'email'   => trim((string) $request->post('email', '')) ?: null,
            'nip'     => trim((string) $request->post('nip', '')) ?: null,
            'jabatan' => trim((string) $request->post('jabatan', '')) ?: null,
        ];

        Validator::validate($data, [
            'nama'  => 'required|max:100',
            'email' => 'nullable|max:100|unique:users,email,' . $userId,
            'nip'   => 'nullable|max:30',
        ]);

        $this->userRepo->updateProfile($userId, $data);
        Auth::updateUser([
            'nama'    => $data['nama'],
            'email'   => $data['email'],
            'nip'     => $data['nip'],
            'jabatan' => $data['jabatan'],
        ]);

        $this->logService->log('update', 'user', "Pengguna {$data['nama']} memperbarui profil pribadinya.", $userId, $user, $data);
        $this->flash('success', 'Profil Anda berhasil diperbarui.');

        return $this->redirect(url('/profil'));
    }

    public function passwordForm(Request $request): Response
    {
        $user = Auth::user();
        $wajibGanti = (bool) ($user['must_change_password'] ?? false);

        return $this->view('profil.password', [
            'page_title'  => 'Ganti password',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Profil', 'url' => url('/profil')],
                ['label' => 'Ubah password', 'url' => null],
            ],
            'wajib_ganti' => $wajibGanti,
        ]);
    }

    public function updatePassword(Request $request): Response
    {
        $userId = Auth::id();
        $oldPass = (string) $request->post('password_lama', '');
        $newPass = (string) $request->post('password_baru', '');
        $confirmPass = (string) $request->post('password_baru_konfirmasi', '');

        Validator::validate([
            'password_lama'            => $oldPass,
            'password_baru'            => $newPass,
            'password_baru_konfirmasi' => $confirmPass,
        ], [
            'password_lama'            => 'required',
            'password_baru'            => 'required|min:8',
            'password_baru_konfirmasi' => 'required',
        ]);

        $this->authService->changePassword($userId, $oldPass, $newPass, $confirmPass);

        $this->flash('success', 'Password Anda berhasil diperbarui.');
        return $this->redirect(url('/dashboard'));
    }
}
