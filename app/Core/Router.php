<?php

declare(strict_types=1);

namespace App\Core;

use App\Domain\Exception\NotFoundException;

class Router
{
    private array $routes = [];
    private array $namedRoutes = [];

    public function get(string $path, array|callable $handler, array $middleware = []): self
    {
        return $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array|callable $handler, array $middleware = []): self
    {
        return $this->addRoute('POST', $path, $handler, $middleware);
    }

    public function addRoute(string $method, string $path, array|callable $handler, array $middleware = []): self
    {
        $this->routes[] = [
            'method'     => strtoupper($method),
            'path'       => '/' . trim($path, '/'),
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
        return $this;
    }

    public function loadFromConfigFile(string $file): void
    {
        if (file_exists($file)) {
            $routes = require $file;
            if (is_array($routes)) {
                foreach ($routes as $r) {
                    $this->addRoute($r[0], $r[1], $r[2], $r[3] ?? []);
                }
            }
        }
    }

    public function dispatch(Request $request): void
    {
        $reqMethod = $request->method();
        $reqPath = $request->path();

        $matchedRoute = null;
        $matchedParams = [];

        foreach ($this->routes as $route) {
            if ($route['method'] !== $reqMethod) {
                continue;
            }

            $pattern = $this->compilePattern($route['path']);
            if (preg_match($pattern, $reqPath, $matches)) {
                $matchedRoute = $route;
                foreach ($matches as $k => $v) {
                    if (is_string($k)) {
                        $matchedParams[$k] = $v;
                    }
                }
                break;
            }
        }

        if ($matchedRoute === null) {
            // Periksa jika method not allowed
            foreach ($this->routes as $route) {
                $pattern = $this->compilePattern($route['path']);
                if (preg_match($pattern, $reqPath)) {
                    http_response_code(405);
                    ErrorHandler::renderError(405, 'Metode Tidak Diizinkan', 'Metode HTTP ' . $reqMethod . ' tidak didukung untuk rute ini.');
                    return;
                }
            }
            throw new NotFoundException("Rute [$reqPath] tidak ditemukan.");
        }

        // Jalankan pipeline middleware
        $middlewareList = $matchedRoute['middleware'];
        $handler = $matchedRoute['handler'];

        $pipeline = function (Request $req) use ($handler, $matchedParams) {
            if (is_callable($handler)) {
                $res = call_user_func($handler, $req, ...$matchedParams);
            } elseif (is_array($handler)) {
                [$controllerClass, $method] = $handler;
                $controller = new $controllerClass();
                $res = $controller->$method($req, ...$matchedParams);
            } else {
                throw new \RuntimeException('Handler rute tidak valid.');
            }

            if ($res instanceof Response) {
                $res->send();
            } elseif (is_string($res)) {
                Response::html($res)->send();
            }
        };

        // Rangkai middleware dari belakang
        $runner = $pipeline;
        for ($i = count($middlewareList) - 1; $i >= 0; $i--) {
            $mwName = $middlewareList[$i];
            $mwClass = $this->resolveMiddleware($mwName);
            $next = $runner;
            $runner = function (Request $req) use ($mwClass, $next) {
                $instance = new $mwClass();
                return $instance->handle($req, $next);
            };
        }

        $res = $runner($request);
        if ($res instanceof Response) {
            $res->send();
        } elseif (is_string($res)) {
            Response::html($res)->send();
        }
    }

    private function compilePattern(string $path): string
    {
        // Ubah {id:\d+} atau {token:[a-f0-9]{64}} atau {name} menjadi regex named groups
        $pattern = preg_replace_callback('/\{([a-zA-Z0-9_]+)(?::([^\}]+))?\}/', function ($matches) {
            $name = $matches[1];
            $reg = $matches[2] ?? '[^/]+';
            return "(?P<{$name}>{$reg})";
        }, $path);

        return '#^' . $pattern . '$#';
    }

    private function resolveMiddleware(string $name): string
    {
        $map = [
            'auth'            => \App\Core\Middleware\AuthMiddleware::class,
            'guest'           => \App\Core\Middleware\GuestMiddleware::class,
            'admin'           => \App\Core\Middleware\RoleMiddleware::class,
            'csrf'            => \App\Core\Middleware\CsrfMiddleware::class,
            'password_change' => \App\Core\Middleware\PasswordChangeMiddleware::class,
        ];

        return $map[$name] ?? $name;
    }
}
