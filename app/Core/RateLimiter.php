<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

class RateLimiter
{
    public static function checkLock(string $username, string $ip): ?string
    {
        $config = require BASE_PATH . '/config/app.php';
        $maxAttempts = $config['auth']['max_attempts'] ?? 5;
        $lockMinutes = $config['auth']['lock_minutes'] ?? 15;

        $pdo = Database::getConnection();
        $since = date('Y-m-d H:i:s', time() - ($lockMinutes * 60));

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
