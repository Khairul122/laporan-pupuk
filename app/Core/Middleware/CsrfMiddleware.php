<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Csrf;
use App\Core\Request;

class CsrfMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): mixed
    {
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $token = $request->post('_csrf_token');
            if (!Csrf::verify($token ? (string) $token : null)) {
                throw new \RuntimeException('Token CSRF tidak valid atau sesi telah kedaluwarsa.', 419);
            }
        }

        return $next($request);
    }
}
