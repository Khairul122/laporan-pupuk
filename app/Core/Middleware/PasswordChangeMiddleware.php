<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class PasswordChangeMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): mixed
    {
        if (Auth::check() && Auth::mustChangePassword()) {
            $path = $request->path();
            if ($path !== '/profil/password' && $path !== '/logout') {
                Session::flash('warning', 'Anda wajib mengubah password terlebih dahulu sebelum melanjutkan.');
                return Response::redirect(url('/profil/password'));
            }
        }

        return $next($request);
    }
}
