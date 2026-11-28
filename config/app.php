<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'app' => [
        'name'     => Env::get('APP_NAME', 'Laporan Pupuk NPK & H2O2'),
        'env'      => Env::get('APP_ENV', 'local'),
        'debug'    => filter_var(Env::get('APP_DEBUG', 'true'), FILTER_VALIDATE_BOOLEAN),
        'url'      => rtrim(Env::get('APP_URL', 'http://localhost/laporan-pupuk'), '/'),
        'timezone' => Env::get('APP_TIMEZONE', 'Asia/Jakarta'),
    ],
    'db' => [
        'host'     => Env::get('DB_HOST', 'localhost'),
        'port'     => (int) Env::get('DB_PORT', '3306'),
        'database' => Env::get('DB_NAME', 'db_laporan_pupuk'),
        'username' => Env::get('DB_USER', 'root'),
        'password' => Env::get('DB_PASS', ''),
    ],
    'session' => [
        'name'         => Env::get('SESSION_NAME', 'LAPPUPUKSESS'),
        'idle_minutes' => (int) Env::get('SESSION_IDLE_MINUTES', '30'),
    ],
    'auth' => [
        'max_attempts' => (int) Env::get('LOGIN_MAX_ATTEMPTS', '5'),
        'lock_minutes' => (int) Env::get('LOGIN_LOCK_MINUTES', '15'),
    ],
    'upload' => [
        'max_size'      => 1024 * 1024, // 1 MB
        'allowed_mimes' => ['image/png', 'image/jpeg'],
        'path'          => BASE_PATH . '/public/uploads/logo',
    ],
    'mpdf' => [
        'temp_dir' => BASE_PATH . '/storage/tmp/mpdf',
    ],
];
