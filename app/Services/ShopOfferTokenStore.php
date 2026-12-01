<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class ShopOfferTokenStore
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function issue(string $campaign, int $ttl, int $now): string
    {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $tokenHash = hash('sha256', $token);
        $expires = $now + $ttl;

        if ($this->hasDedicatedTable()) {
            $this->pdo->prepare('DELETE FROM shop_offer_tokens WHERE expires_at_epoch < ?')->execute([$now - 86400]);
            $insert = $this->pdo->prepare('INSERT INTO shop_offer_tokens (token_hash, campaign, expires_at_epoch) VALUES (?, ?, ?)');
            $insert->execute([$tokenHash, $campaign, $expires]);
            return $token;
        }

        $actionKey = $this->fallbackActionKey($campaign);
        $this->pdo->prepare("DELETE FROM rate_limits WHERE action_key = ? AND window_started_at < DATE_SUB(NOW(), INTERVAL 1 DAY)")->execute([$actionKey]);
        $insert = $this->pdo->prepare('INSERT INTO rate_limits (action_key, identity_hash, window_started_at, attempts) VALUES (?, ?, FROM_UNIXTIME(?), 0)');
        $insert->execute([$actionKey, $tokenHash, $expires]);
        return $token;
    }

    public function consume(string $campaign, string $token, int $now): ?int
    {
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            return null;
        }

        return $this->hasDedicatedTable()
            ? $this->consumeDedicated($campaign, $token, $now)
            : $this->consumeFallback($campaign, $token, $now);
    }

    private function hasDedicatedTable(): bool
    {
        $query = $this->pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'shop_offer_tokens'");
        return (int) $query->fetchColumn() === 1;
    }

    private function consumeDedicated(string $campaign, string $token, int $now): ?int
    {
        $tokenHash = hash('sha256', $token);
        $this->pdo->beginTransaction();
        try {
            $select = $this->pdo->prepare('SELECT expires_at_epoch, consumed_at FROM shop_offer_tokens WHERE token_hash = ? AND campaign = ? FOR UPDATE');
            $select->execute([$tokenHash, $campaign]);
            $row = $select->fetch(PDO::FETCH_ASSOC);
            if (!$row || $row['consumed_at'] !== null || (int) $row['expires_at_epoch'] < $now) {
                $this->pdo->commit();
                return null;
            }

            $update = $this->pdo->prepare('UPDATE shop_offer_tokens SET consumed_at = NOW() WHERE token_hash = ? AND consumed_at IS NULL');
            $update->execute([$tokenHash]);
            if ($update->rowCount() !== 1) {
                $this->pdo->rollBack();
                return null;
            }
            $this->pdo->commit();
            return (int) $row['expires_at_epoch'];
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    private function consumeFallback(string $campaign, string $token, int $now): ?int
    {
        $actionKey = $this->fallbackActionKey($campaign);
        $tokenHash = hash('sha256', $token);
        $this->pdo->beginTransaction();
        try {
            $select = $this->pdo->prepare('SELECT UNIX_TIMESTAMP(window_started_at) AS expires_at_epoch, attempts FROM rate_limits WHERE action_key = ? AND identity_hash = ? FOR UPDATE');
            $select->execute([$actionKey, $tokenHash]);
            $row = $select->fetch(PDO::FETCH_ASSOC);
            if (!$row || (int) $row['attempts'] !== 0 || (int) $row['expires_at_epoch'] < $now) {
                $this->pdo->commit();
                return null;
            }

            $update = $this->pdo->prepare('UPDATE rate_limits SET attempts = 1 WHERE action_key = ? AND identity_hash = ? AND attempts = 0');
            $update->execute([$actionKey, $tokenHash]);
            if ($update->rowCount() !== 1) {
                $this->pdo->rollBack();
                return null;
            }
            $this->pdo->commit();
            return (int) $row['expires_at_epoch'];
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    private function fallbackActionKey(string $campaign): string
    {
        return 'shop_offer_' . $campaign;
    }
}
