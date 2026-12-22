<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\UserRepository;

class AuthMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): mixed
    {
        if (!Auth::check()) {
            Session::flash('warning', 'Silakan masuk untuk membuka halaman ini');
            return Response::redirect(url('/login'));
        }

        $user = (new UserRepository())->findById((int) Auth::id());
        if ($user === null || (int) $user['is_active'] !== 1) {
            Auth::logout();
            Session::flash('warning', 'Akun Anda sudah tidak aktif. Silakan hubungi administrator.');
            return Response::redirect(url('/login'));
        }
        Auth::updateUser([
            'nama'                 => (string) $user['nama'],
            'role'                 => (string) $user['role'],
            'must_change_password' => (int) $user['must_change_password'],
        ]);

        return $next($request);
    }
}
