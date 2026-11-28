<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Domain\Exception\AksesDitolakException;

class RoleMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): mixed
    {
        if (!Auth::check()) {
            throw new AksesDitolakException('Silakan login terlebih dahulu.');
        }

        if (!Auth::isAdmin()) {
            throw new AksesDitolakException('Halaman ini khusus untuk administrator.');
        }

        return $next($request);
    }
}
