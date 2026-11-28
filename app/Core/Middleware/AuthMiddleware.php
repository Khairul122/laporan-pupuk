<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class AuthMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): mixed
    {
        if (!Auth::check()) {
            Session::flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
            return Response::redirect(url('/login'));
        }

        return $next($request);
    }
}
