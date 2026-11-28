<?php

declare(strict_types=1);

namespace App\Core;

class App
{
    public function run(): void
    {
        // 1. Muat .env
        Env::load(BASE_PATH . '/config/.env');

        $config = require BASE_PATH . '/config/app.php';

        // 2. Set Timezone (WIB: Asia/Jakarta)
        date_default_timezone_set($config['app']['timezone'] ?? 'Asia/Jakarta');

        // 3. Pasang Error Handler
        ErrorHandler::register();

        // 4. Header Keamanan Dasar
        if (!headers_sent()) {
            header('X-Frame-Options: DENY');
            header('X-Content-Type-Options: nosniff');
            header('Referrer-Policy: same-origin');
        }

        // 5. Inisialisasi Session
        Session::start();

        // 6. Router & Dispatch
        $router = new Router();
        $router->loadFromConfigFile(BASE_PATH . '/config/routes.php');

        $request = new Request();
        $router->dispatch($request);
    }
}
