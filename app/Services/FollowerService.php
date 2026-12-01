<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;
use App\Support\Crypto;
use App\Support\Database;

final class FollowerService
{
    public const CONSENT_VERSION = '2026-10-25-v1';
    public const CONSENT_TEXT = 'Ich möchte E-Mails zu den ausgewählten Meldungsarten dieses Standes erhalten und kann mich jederzeit abmelden.';

    public function subscribe(int $standId, string $email, bool $news, bool $restock): void
    {
        $email = OperatorAccessService::normalizeEmail($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || (!$news && !$restock)) return;
        $pdo = Database::connection();
        $hash = OperatorAccessService::emailHash($email);
        $pdo->beginTransaction();
        try {
            $stand = $pdo->prepare("SELECT name, slug FROM stands WHERE id = ? AND status = 'published' LIMIT 1");
            $stand->execute([$standId]);
            $standRow = $stand->fetch();
            if (!$standRow) { $pdo->rollBack(); return; }
            $existing = $pdo->prepare("SELECT id, status FROM stand_followers WHERE stand_id = ? AND email_lookup_hash = ? LIMIT 1 FOR UPDATE");
            $existing->execute([$standId, $hash]);
            $existingRow = $existing->fetch();
            if ($existingRow && $existingRow['status'] === 'active') {
                $pdo->commit();
                return;
            }
            $pdo->prepare("INSERT INTO stand_followers (stand_id, email_encrypted, email_lookup_hash, wants_news, wants_restock, status, consent_version, consent_text) VALUES (?, ?, ?, ?, ?, 'pending', ?, ?) ON DUPLICATE KEY UPDATE email_encrypted = VALUES(email_encrypted), wants_news = VALUES(wants_news), wants_restock = VALUES(wants_restock), status = 'pending', consent_version = VALUES(consent_version), consent_text = VALUES(consent_text), consent_requested_at = NOW(), confirmed_at = NULL, unsubscribed_at = NULL")->execute([$standId, Crypto::encrypt($email), $hash, $news ? 1 : 0, $restock ? 1 : 0, self::CONSENT_VERSION, self::CONSENT_TEXT]);
            $followerId = (int) $pdo->lastInsertId();
            if ($followerId === 0) {
                $find = $pdo->prepare('SELECT id FROM stand_followers WHERE stand_id = ? AND email_lookup_hash = ?');
                $find->execute([$standId, $hash]);
                $followerId = (int) $find->fetchColumn();
            }
            $pdo->prepare("UPDATE follower_tokens SET expires_at = NOW() WHERE follower_id = ? AND purpose = 'confirm' AND used_at IS NULL")->execute([$followerId]);
            $token = bin2hex(random_bytes(32));
            $pdo->prepare("INSERT INTO follower_tokens (follower_id, purpose, token_hash, expires_at) VALUES (?, 'confirm', ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))")->execute([$followerId, hash('sha256', $token)]);
            $pdo->commit();
            (new Mailer())->sendTemplated($email,
            'Land & Stand – Abonnement bestätigen',
            'Diesem Stand folgen',
            ['Bitte bestätige, dass du E-Mail-Benachrichtigungen von „' . $standRow['name'] . '“ erhalten möchtest.', 'Der Link ist 24 Stunden gültig.'],
            'Abonnement bestätigen',
            Config::publicUrl() . '/folgen/bestaetigen/' . $token,
            ['history' => ['stand_id' => $standId, 'reason' => 'Follower-Abonnement bestätigen']]);
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function inspectConfirm(string $token): ?array
    {
        $stmt = Database::connection()->prepare("SELECT s.name AS stand_name FROM follower_tokens t JOIN stand_followers f ON f.id = t.follower_id JOIN stands s ON s.id = f.stand_id WHERE t.token_hash = ? AND t.purpose = 'confirm' AND t.used_at IS NULL AND t.expires_at > NOW() AND s.status = 'published' LIMIT 1");
        $stmt->execute([hash('sha256', $token)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function inspectUnsubscribe(string $token): ?array
    {
        $stmt = Database::connection()->prepare("SELECT s.id AS stand_id, s.name AS stand_name FROM follower_tokens t JOIN stand_followers f ON f.id = t.follower_id JOIN stands s ON s.id = f.stand_id WHERE t.token_hash = ? AND t.purpose = 'unsubscribe' AND t.used_at IS NULL AND t.expires_at > NOW() LIMIT 1");
        $stmt->execute([hash('sha256', $token)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function confirm(string $token): ?array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT t.id AS token_id, f.id AS follower_id, f.stand_id, s.slug FROM follower_tokens t JOIN stand_followers f ON f.id = t.follower_id JOIN stands s ON s.id = f.stand_id WHERE t.token_hash = ? AND t.purpose = 'confirm' AND t.used_at IS NULL AND t.expires_at > NOW() AND s.status = 'published' LIMIT 1 FOR UPDATE");
            $stmt->execute([hash('sha256', $token)]);
            $row = $stmt->fetch();
            if (!$row) { $pdo->rollBack(); return null; }
            $pdo->prepare('UPDATE follower_tokens SET used_at = NOW() WHERE id = ?')->execute([$row['token_id']]);
            $pdo->prepare("UPDATE stand_followers SET status = 'active', confirmed_at = NOW(), unsubscribed_at = NULL WHERE id = ?")->execute([$row['follower_id']]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id, metadata_json) VALUES ('follower_confirmed', 'public', 'stand', ?, JSON_OBJECT('consent_version', ?))")->execute([$row['stand_id'], self::CONSENT_VERSION]);
            $pdo->commit();
            return ['stand_id' => (int) $row['stand_id'], 'slug' => (string) $row['slug']];
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function unsubscribe(string $token): bool
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT t.id AS token_id, f.id AS follower_id FROM follower_tokens t JOIN stand_followers f ON f.id = t.follower_id WHERE t.token_hash = ? AND t.purpose = 'unsubscribe' AND t.used_at IS NULL AND t.expires_at > NOW() LIMIT 1 FOR UPDATE");
            $stmt->execute([hash('sha256', $token)]);
            $row = $stmt->fetch();
            if (!$row) { $pdo->rollBack(); return false; }
            $pdo->prepare('UPDATE follower_tokens SET used_at = NOW() WHERE id = ?')->execute([$row['token_id']]);
            $pdo->prepare("UPDATE stand_followers SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE id = ?")->execute([$row['follower_id']]);
            $pdo->prepare("UPDATE notification_queue SET status = 'cancelled' WHERE follower_id = ? AND status = 'pending'")->execute([$row['follower_id']]);
            $pdo->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public static function queue(int $standId, string $eventType, ?int $newsId = null): void
    {
        $column = $eventType === 'restock' ? 'wants_restock' : 'wants_news';
        $stmt = Database::connection()->prepare("INSERT IGNORE INTO notification_queue (follower_id, stand_id, news_id, event_type, available_at) SELECT id, stand_id, ?, ?, NOW() FROM stand_followers WHERE stand_id = ? AND status = 'active' AND {$column} = 1");
        $stmt->execute([$newsId, $eventType, $standId]);
        MailHistoryQueue::sync();
    }
}
