<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

class RateLimiter
{
    /**
     * Cek apakah percobaan login terkunci (≥5 gagal dalam 15 menit per IP atau per username).
     * Mengembalikan null bila aman, atau string waktu buka kunci (misal "14:32") bila terkunci.
     */
    public static function checkLock(string $username, string $ip): ?string
    {
        $config = require BASE_PATH . '/config/app.php';
        $maxAttempts = $config['auth']['max_attempts'] ?? 5;
        $lockMinutes = $config['auth']['lock_minutes'] ?? 15;

        $pdo = Database::getConnection();
        $since = date('Y-m-d H:i:s', time() - ($lockMinutes * 60));

        // Cek kegagalan per IP atau username
        $stmt = $pdo->prepare(
            "SELECT MAX(attempted_at) AS last_attempt, COUNT(*) AS total_fail
             FROM login_attempts
             WHERE berhasil = 0
               AND attempted_at >= ?
               AND (username = ? OR ip_address = ?)"
        );
        $stmt->execute([$since, $username, $ip]);
        $res = $stmt->fetch();

        if ($res && (int) $res['total_fail'] >= $maxAttempts) {
            $lastTime = strtotime((string) $res['last_attempt']);
            $unlockTime = $lastTime + ($lockMinutes * 60);
            if ($unlockTime > time()) {
                return date('H:i', $unlockTime);
            }
        }

        return null;
    }

    /**
     * Catat percobaan login ke tabel login_attempts.
     */
    public static function recordAttempt(string $username, string $ip, bool $berhasil): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "INSERT INTO login_attempts (username, ip_address, berhasil, attempted_at)
             VALUES (?, ?, ?, NOW())"
        );
        $stmt->execute([$username, $ip, $berhasil ? 1 : 0]);
    }
}
