<?php

declare(strict_types=1);

namespace App\Core;

use App\Domain\Exception\AksesDitolakException;
use App\Domain\Exception\DomainException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\StokTidakCukupException;
use App\Domain\Exception\ValidationException;
use Throwable;

class ErrorHandler
{
    public static function register(): void
    {
        error_reporting(E_ALL);

        set_error_handler(function (int $level, string $message, string $file = '', int $line = 0): bool {
            if (!(error_reporting() & $level)) {
                return false;
            }
            throw new \ErrorException($message, 0, $level, $file, $line);
        });

        set_exception_handler([self::class, 'handleException']);
    }

    public static function handleException(Throwable $e): void
    {
        self::resolveException($e)->send();
    }

    public static function resolveException(Throwable $e, ?Request $request = null): Response
    {
        $request = $request ?? new Request();

        // 1. ValidationException -> redirect back dengan error dan input lama
        if ($e instanceof ValidationException) {
            $errors = $e->getErrors();
            $flashMsg = $e->getMessage();
            if ($flashMsg === '' || $flashMsg === 'Data yang dikirimkan tidak valid.') {
                $firstField = reset($errors);
                if (is_array($firstField) && !empty($firstField[0])) {
                    $flashMsg = (string) $firstField[0];
                }
            }
            if ($request->isAjax()) {
                return Response::json(['error' => $flashMsg, 'errors' => $errors], 422);
            }
            Session::flash('errors', $errors);
            Session::flash('old', $request->post());
            if ($flashMsg !== '') {
                Session::flash('error', $flashMsg);
            }
            $referer = $_SERVER['HTTP_REFERER'] ?? url('/dashboard');
            return Response::redirect($referer);
        }

        // 2. StokTidakCukupException -> redirect back dengan error pada field jumlah dan input lama
        if ($e instanceof StokTidakCukupException) {
            $errors = ['jumlah' => [$e->getMessage()]];
            if ($request->isAjax()) {
                return Response::json(['error' => $e->getMessage(), 'errors' => $errors], 422);
            }
            Session::flash('errors', $errors);
            Session::flash('old', $request->post());
            Session::flash('error', $e->getMessage());
            $referer = $_SERVER['HTTP_REFERER'] ?? url('/pengeluaran/create');
            return Response::redirect($referer);
        }

        // 3. AksesDitolakException -> 403
        if ($e instanceof AksesDitolakException) {
            return self::buildErrorResponse(403, 'Akses Ditolak', $e->getMessage() ?: 'Anda tidak memiliki izin untuk mengakses halaman ini.', $request);
        }

        // 4. NotFoundException -> 404
        if ($e instanceof NotFoundException) {
            return self::buildErrorResponse(404, 'Halaman Tidak Ditemukan', $e->getMessage() ?: 'Halaman atau data yang Anda cari tidak ditemukan.', $request);
        }

        // 5. DomainException lainnya -> redirect back dengan flash error dan input lama
        if ($e instanceof DomainException) {
            if ($request->isAjax()) {
                return Response::json(['error' => $e->getMessage()], 422);
            }
            Session::flash('old', $request->post());
            if ($e->getMessage() !== '') {
                Session::flash('error', $e->getMessage());
            }
            $referer = $_SERVER['HTTP_REFERER'] ?? url('/dashboard');
            return Response::redirect($referer);
        }

        // 6. CSRF Invalid -> 419
        if ($e->getCode() === 419) {
            Session::flash('warning', 'Sesi form Anda telah kedaluwarsa. Silakan coba lagi.');
            $referer = $_SERVER['HTTP_REFERER'] ?? url('/login');
            return Response::redirect($referer);
        }

        // 7. Exception lain -> 500 + Log
        Logger::error(sprintf(
            "Exception [%s]: %s in %s:%d\nStack trace:\n%s",
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        ));

        $config = require BASE_PATH . '/config/app.php';
        $debug = $config['app']['debug'] ?? false;

        $detail = $debug
            ? sprintf("%s: %s in %s:%d", get_class($e), $e->getMessage(), $e->getFile(), $e->getLine())
            : 'Terjadi kesalahan sistem internal. Silakan hubungi administrator.';

        return self::buildErrorResponse(500, 'Kesalahan Server', $detail, $request);
    }

    public static function renderError(int $statusCode, string $title, string $message): void
    {
        self::buildErrorResponse($statusCode, $title, $message)->send();
    }

    public static function buildErrorResponse(int $statusCode, string $title, string $message, ?Request $request = null): Response
    {
        $request = $request ?? new Request();

        if ($request->isAjax()) {
            return Response::json(['error' => $title, 'message' => $message], $statusCode);
        }

        $viewFile = BASE_PATH . "/app/Views/errors/{$statusCode}.php";
        if (file_exists($viewFile)) {
            $html = View::render("errors.{$statusCode}", [
                'statusCode' => $statusCode,
                'title'      => $title,
                'message'    => $message,
                'page_title' => "$statusCode - $title",
            ], null);
            return Response::html($html, $statusCode);
        }

        // Fallback jika view errors belum selesai dibuat UI
        $fallback = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$statusCode} - {$title}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; background: #f8fafc; color: #1e293b; }
        .box { max-width: 480px; padding: 2.5rem; background: #fff; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); text-align: center; }
        h1 { font-size: 3rem; margin: 0 0 1rem; color: #dc2626; font-weight: 800; }
        h2 { font-size: 1.25rem; margin: 0 0 1rem; }
        p { color: #64748b; margin-bottom: 2rem; line-height: 1.5; }
        a { display: inline-block; background: #206bc4; color: #fff; padding: 0.6rem 1.4rem; border-radius: 6px; text-decoration: none; font-weight: 500; }
    </style>
</head>
<body>
    <div class="box">
        <h1>{$statusCode}</h1>
        <h2>{$title}</h2>
        <p>{$message}</p>
        <a href="javascript:history.back()">Kembali</a>
    </div>
</body>
</html>
HTML;
        Response::html($fallback, $statusCode)->send();
    }
}
