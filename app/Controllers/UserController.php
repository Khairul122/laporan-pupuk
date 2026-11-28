<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\UserRepository;
use App\Services\UserService;

class UserController extends Controller
{
    private UserService $service;
    private UserRepository $repo;

    public function __construct()
    {
        $this->service = new UserService();
        $this->repo = new UserRepository();
    }

    public function index(Request $request): Response
    {
        return $this->view('users.index', [
            'page_title'  => 'Manajemen Pengguna',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Pengguna', 'url' => null],
            ],
            'rows'        => $this->service->getUserRows(),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->view('users.form', [
            'page_title'        => 'Tambah Pengguna',
            'breadcrumbs'       => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Pengguna', 'url' => url('/users')],
                ['label' => 'Tambah', 'url' => null],
            ],
            'mode'              => 'create',
            'action_url'        => url('/users'),
            'item'              => [
                'id'        => null,
                'nama'      => old('nama', ''),
                'username'  => old('username', ''),
                'email'     => old('email', ''),
                'nip'       => old('nip', ''),
                'jabatan'   => old('jabatan', ''),
                'role'      => old('role', 'karyawan'),
                'is_active' => 1,
            ],
            'opsi_role'         => [
                ['value' => 'admin', 'label' => 'Administrator'],
                ['value' => 'karyawan', 'label' => 'Karyawan'],
            ],
            'password_required' => true,
        ]);
    }

    public function store(Request $request): Response
    {
        $data = [
            'nama'      => trim((string) $request->post('nama', '')),
            'username'  => trim((string) $request->post('username', '')),
            'email'     => trim((string) $request->post('email', '')) ?: null,
            'nip'       => trim((string) $request->post('nip', '')) ?: null,
            'jabatan'   => trim((string) $request->post('jabatan', '')) ?: null,
            'role'      => (string) $request->post('role', 'karyawan'),
            'password'  => (string) $request->post('password', ''),
            'is_active' => $request->post('is_active') !== null ? 1 : 0,
        ];

        Validator::validate($data, [
            'nama'     => 'required|max:100',
            'username' => 'required|max:50|unique:users,username',
            'email'    => 'nullable|max:100|unique:users,email',
            'role'     => 'required|in:admin,karyawan',
            'password' => 'required|min:8',
        ]);

        $this->service->createUser($data);
        $this->flash('success', 'Pengguna baru berhasil ditambahkan.');
        return $this->redirect(url('/users'));
    }

    public function edit(Request $request, string $id): Response
    {
        $item = $this->repo->findById((int) $id);
        if (!$item) {
            $this->flash('error', 'Pengguna tidak ditemukan.');
            return $this->redirect(url('/users'));
        }

        return $this->view('users.form', [
            'page_title'        => 'Edit Pengguna',
            'breadcrumbs'       => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Pengguna', 'url' => url('/users')],
                ['label' => 'Edit', 'url' => null],
            ],
            'mode'              => 'edit',
            'action_url'        => url('/users/' . $id . '/update'),
            'item'              => [
                'id'        => $item['id'],
                'nama'      => old('nama', $item['nama']),
                'username'  => old('username', $item['username']),
                'email'     => old('email', $item['email'] ?? ''),
                'nip'       => old('nip', $item['nip'] ?? ''),
                'jabatan'   => old('jabatan', $item['jabatan'] ?? ''),
                'role'      => old('role', $item['role']),
                'is_active' => (bool) old('is_active', $item['is_active']),
            ],
            'opsi_role'         => [
                ['value' => 'admin', 'label' => 'Administrator'],
                ['value' => 'karyawan', 'label' => 'Karyawan'],
            ],
            'password_required' => false,
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $data = [
            'nama'      => trim((string) $request->post('nama', '')),
            'username'  => trim((string) $request->post('username', '')),
            'email'     => trim((string) $request->post('email', '')) ?: null,
            'nip'       => trim((string) $request->post('nip', '')) ?: null,
            'jabatan'   => trim((string) $request->post('jabatan', '')) ?: null,
            'role'      => (string) $request->post('role', 'karyawan'),
            'is_active' => $request->post('is_active') !== null ? 1 : 0,
        ];

        Validator::validate($data, [
            'nama'     => 'required|max:100',
            'username' => 'required|max:50|unique:users,username,' . $id,
            'email'    => 'nullable|max:100|unique:users,email,' . $id,
            'role'     => 'required|in:admin,karyawan',
        ]);

        $this->service->updateUser((int) $id, $data);
        $this->flash('success', 'Data pengguna berhasil diperbarui.');
        return $this->redirect(url('/users'));
    }

    public function toggle(Request $request, string $id): Response
    {
        $this->service->toggleUser((int) $id);
        $this->flash('success', 'Status pengguna berhasil diubah.');
        return $this->redirect(url('/users'));
    }

    public function resetPassword(Request $request, string $id): Response
    {
        $this->service->resetPassword((int) $id);
        $this->flash('success', 'Password pengguna berhasil di-reset menjadi default (Password#123). Pengguna wajib mengubah password saat login.');
        return $this->redirect(url('/users'));
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->service->deleteUser((int) $id);
        $this->flash('success', 'Pengguna berhasil dihapus.');
        return $this->redirect(url('/users'));
    }
}
