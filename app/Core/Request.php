<?php

declare(strict_types=1);

namespace App\Core;

class Request
{
    private string $method;
    private string $path;
    private array $query;
    private array $post;
    private array $files;
    private array $server;

    public function __construct()
    {
        $this->server = $_SERVER;
        $this->query = $_GET;
        $this->post = $_POST;
        $this->files = $_FILES;

        // Tentukan method (mendukung _method spoofing untuk PUT/PATCH/DELETE)
        $method = strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'POST' && isset($this->post['_method'])) {
            $method = strtoupper((string) $this->post['_method']);
        }
        $this->method = $method;

        // Normalisasi path URI
        $uri = parse_url($this->server['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $uri = rawurldecode($uri ?: '/');

        // Deteksi sub-direktori (mis. /laporan-pupuk atau /laporan-pupuk/public)
        $scriptDir = str_replace('\\', '/', dirname($this->server['SCRIPT_NAME'] ?? ''));
        if ($scriptDir !== '/' && $scriptDir !== '.' && $scriptDir !== '') {
            if (str_starts_with($uri, $scriptDir)) {
                $uri = substr($uri, strlen($scriptDir));
            } elseif (str_ends_with($scriptDir, '/public')) {
                $baseAppDir = substr($scriptDir, 0, -7);
                if ($baseAppDir !== '' && str_starts_with($uri, $baseAppDir)) {
                    $uri = substr($uri, strlen($baseAppDir));
                }
            }
        }
        // Hapus prefix /public bila masih ada
        if (str_starts_with($uri, '/public')) {
            $uri = substr($uri, 7);
        }

        $this->path = '/' . trim($uri ?: '', '/');
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->query;
        }
        return $this->query[$key] ?? $default;
    }

    public function input(?string $key = null, mixed $default = null): mixed
    {
        $data = array_merge($this->query, $this->post);
        if ($key === null) {
            return $data;
        }
        return $data[$key] ?? $default;
    }

    public function post(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->post;
        }
        return $this->post[$key] ?? $default;
    }

    public function file(string $key): ?array
    {
        if (isset($this->files[$key]) && is_array($this->files[$key]) && $this->files[$key]['error'] !== UPLOAD_ERR_NO_FILE) {
            return $this->files[$key];
        }
        return null;
    }

    public function ip(): string
    {
        return (string) ($this->server['HTTP_X_FORWARDED_FOR'] ?? $this->server['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    public function userAgent(): string
    {
        return (string) ($this->server['HTTP_USER_AGENT'] ?? '');
    }

    public function isAjax(): bool
    {
        return strtolower($this->server['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest' ||
               str_contains($this->server['HTTP_ACCEPT'] ?? '', 'application/json');
    }
}
