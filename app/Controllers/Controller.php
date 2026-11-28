<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\Session;
use App\Core\View;

abstract class Controller
{
    protected function view(string $viewPath, array $data = [], ?string $layout = 'app'): Response
    {
        $html = View::render($viewPath, $data, $layout);
        return Response::html($html);
    }

    protected function json(mixed $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function redirect(string $url, int $status = 302): Response
    {
        return Response::redirect($url, $status);
    }

    protected function back(): Response
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? url('/dashboard');
        return Response::redirect($referer);
    }

    protected function flash(string $key, mixed $value): void
    {
        Session::flash($key, $value);
    }
}
