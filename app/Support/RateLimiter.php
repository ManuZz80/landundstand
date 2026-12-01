<?php

declare(strict_types=1);

namespace App\Support;

use PDO;

final class RateLimiter
{
    public static function allow(string $action, int $maxAttempts, int $windowSeconds): bool
    {
        $identity = hash('sha256', ClientIdentity::ip() . '|' . Crypto::applicationKey());
        return self::allowHash($action, $identity, $maxAttempts, $windowSeconds);
    }

    public static function allowIdentity(string $action, string $identityValue, int $maxAttempts, int $windowSeconds): bool
    {
        $identity = hash_hmac('sha256', mb_strtolower(trim($identityValue)), Crypto::applicationKey());
        return self::allowHash($action, $identity, $maxAttempts, $windowSeconds);
    }

    private static function allowHash(string $action, string $identity, int $maxAttempts, int $windowSeconds): bool
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT attempts, UNIX_TIMESTAMP(window_started_at) AS window_ts FROM rate_limits WHERE action_key = ? AND identity_hash = ? FOR UPDATE');
            $stmt->execute([$action, $identity]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $nowTs = time();
            if (!$row || $nowTs - (int) $row['window_ts'] >= $windowSeconds) {
                $write = $pdo->prepare('INSERT INTO rate_limits (action_key, identity_hash, window_started_at, attempts) VALUES (?, ?, NOW(), 1) ON DUPLICATE KEY UPDATE window_started_at = NOW(), attempts = 1');
                $write->execute([$action, $identity]);
                $pdo->commit();
                return true;
            }
            if ((int) $row['attempts'] >= $maxAttempts) {
                $pdo->commit();
                return false;
            }
            $write = $pdo->prepare('UPDATE rate_limits SET attempts = attempts + 1 WHERE action_key = ? AND identity_hash = ?');
            $write->execute([$action, $identity]);
            $pdo->commit();
            return true;
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }
}

